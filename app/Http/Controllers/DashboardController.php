<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the freelancer's dashboard metrics.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $totalClients = Client::query()
            ->forUser($user)
            ->count();

        $activeProjects = Project::query()
            ->forUser($user)
            ->where('status', 'active')
            ->count();

        $invoicesByStatus = [
            'draft' => ['count' => 0, 'sum' => '0.000'],
            'pending' => ['count' => 0, 'sum' => '0.000'],
            'paid' => ['count' => 0, 'sum' => '0.000'],
            'overdue' => ['count' => 0, 'sum' => '0.000'],
        ];

        $statusAggregates = Invoice::query()
            ->forUser($user)
            ->selectRaw('status, COUNT(*) as invoice_count, COALESCE(SUM(amount), 0) as invoice_sum')
            ->groupBy('status')
            ->get();

        foreach ($statusAggregates as $row) {
            $status = $row->status;

            if (! array_key_exists($status, $invoicesByStatus)) {
                continue;
            }

            /** @var int|numeric-string $invoiceCount */
            $invoiceCount = $row->getAttribute('invoice_count');
            /** @var float|int|numeric-string $invoiceSum */
            $invoiceSum = $row->getAttribute('invoice_sum');

            $invoicesByStatus[$status] = [
                'count' => (int) $invoiceCount,
                'sum' => number_format((float) $invoiceSum, 3, '.', ''),
            ];
        }

        $overdueSum = $invoicesByStatus['overdue']['sum'];

        $dueSoon = Invoice::query()
            ->forUser($user)
            ->where('status', 'pending')
            ->whereDate('due_date', '>=', now()->toDateString())
            ->with(['project:id,client_id,title', 'project.client:id,name'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return Inertia::render('dashboard', [
            'totalClients' => $totalClients,
            'overdueSum' => $overdueSum,
            'activeProjects' => $activeProjects,
            'invoicesByStatus' => $invoicesByStatus,
            'dueSoon' => $dueSoon,
        ]);
    }
}
