<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Requests\UpdateInvoiceStatusRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Support\InvoicePdfFilename;
use App\Support\LikePattern;
use App\Support\Money;
use App\Support\PdfText;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

class InvoiceController extends Controller
{
    /**
     * Display a paginated list of the authenticated freelancer's invoices.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Invoice::class);

        /** @var User $user */
        $user = $request->user();
        $search = $this->textFilter($request, 'search');

        $projectIdParam = $request->query('project_id');
        $projectId = is_numeric($projectIdParam) && (int) $projectIdParam > 0 ? (int) $projectIdParam : null;

        $statusParam = $this->textFilter($request, 'status');
        $status = in_array($statusParam, ['draft', 'pending', 'paid', 'overdue'], true) ? $statusParam : null;

        $baseQuery = Invoice::query()->forUser($user);

        if ($projectId !== null) {
            $baseQuery->where('invoices.project_id', $projectId);
        }

        if ($search !== '') {
            $invoiceIdSearch = preg_match('/^(?:inv-?)?(\d+)$/i', $search, $matches) === 1
                ? (int) $matches[1]
                : null;

            $baseQuery->where(
                /** @param Builder<Invoice> $searchQuery */
                function (Builder $searchQuery) use ($search, $invoiceIdSearch): void {
                    $searchQuery
                        ->whereHas(
                            'project',
                            /** @param Builder<Project> $projectQuery */
                            function (Builder $projectQuery) use ($search): void {
                                LikePattern::whereContains($projectQuery, 'title', $search);
                            }
                        )
                        ->orWhereHas(
                            'project.client',
                            /** @param Builder<Client> $clientQuery */
                            function (Builder $clientQuery) use ($search): void {
                                LikePattern::whereContains($clientQuery, 'name', $search);
                            }
                        );

                    if ($invoiceIdSearch !== null) {
                        $searchQuery->orWhere('invoices.id', $invoiceIdSearch);
                    }
                }
            );
        }

        $countsByStatus = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $draftCount = isset($countsByStatus['draft']) ? (int) $countsByStatus['draft'] : 0;
        $pendingCount = isset($countsByStatus['pending']) ? (int) $countsByStatus['pending'] : 0;
        $paidCount = isset($countsByStatus['paid']) ? (int) $countsByStatus['paid'] : 0;
        $overdueCount = isset($countsByStatus['overdue']) ? (int) $countsByStatus['overdue'] : 0;

        $invoicesQuery = (clone $baseQuery)
            ->with(['project:id,client_id,title', 'project.client:id,name']);

        if ($status !== null) {
            $invoicesQuery->where('invoices.status', $status);
        }

        $invoices = $invoicesQuery
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('invoices/index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => $search,
                'project_id' => $projectId,
                'status' => $status,
            ],
            'statusCounts' => [
                'all' => $draftCount + $pendingCount + $paidCount + $overdueCount,
                'draft' => $draftCount,
                'pending' => $pendingCount,
                'paid' => $paidCount,
                'overdue' => $overdueCount,
            ],
            'projects' => $this->projectOptionsFor($user),
        ]);
    }

    /**
     * Show the form for creating a new invoice.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Invoice::class);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('invoices/create', [
            'projects' => $this->projectOptionsFor($user),
        ]);
    }

    /**
     * Store a newly created invoice for the authenticated freelancer.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        Invoice::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice added.')]);

        return to_route('invoices.index');
    }

    /**
     * Show the form for editing the specified invoice.
     */
    public function edit(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('update', $invoice);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('invoices/edit', [
            'invoice' => $invoice,
            'projects' => $this->projectOptionsFor($user),
        ]);
    }

    /**
     * Update the specified invoice.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice updated.')]);

        return to_route('invoices.index');
    }

    /**
     * Update only the status of the specified invoice.
     */
    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice status updated.')]);

        return back();
    }

    /**
     * Download the specified invoice as a PDF document.
     */
    public function pdf(Request $request, Invoice $invoice): HttpResponse
    {
        Gate::authorize('view', $invoice);

        $invoice->load('project.client');

        /** @var User $freelancer */
        $freelancer = $request->user();
        $project = $invoice->project;
        $client = $project?->client;
        $invoiceNumber = "INV-{$invoice->id}";

        $clientCompany = $client !== null && $client->company !== null && $client->company !== '' && $client->company !== $client->name
            ? PdfText::shape($client->company, 40)
            : null;

        $invoicePurpose = $invoice->purpose !== null && $invoice->purpose !== ''
            ? PdfText::shape($invoice->purpose, 55)
            : null;

        $output = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => $invoiceNumber,
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client?->name, 40),
            'clientCompany' => $clientCompany,
            'projectTitle' => PdfText::shape($project?->title, 55),
            'projectDescription' => PdfText::shape($project?->description, 65),
            'invoicePurpose' => $invoicePurpose,
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->setPaper('a4')->output();

        $utf8Filename = InvoicePdfFilename::utf8($project?->title, $invoice->id, $invoice->purpose);
        $asciiFallback = InvoicePdfFilename::asciiFallback($project?->title, $invoice->id, $invoice->purpose);

        return new HttpResponse($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $utf8Filename,
                $asciiFallback
            ),
            'Content-Length' => (string) strlen($output),
        ]);
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete', $invoice);

        $invoice->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice deleted.')]);

        return to_route('invoices.index');
    }

    /**
     * Get the freelancer's projects ordered by title for select pickers and filters.
     *
     * @return Collection<int, Project>
     */
    private function projectOptionsFor(User $user): Collection
    {
        return Project::query()
            ->forUser($user)
            ->with('client:id,name')
            ->orderBy('title')
            ->get(['id', 'client_id', 'title']);
    }
}
