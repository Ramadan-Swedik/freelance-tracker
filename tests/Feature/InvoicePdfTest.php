<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Support\InvoicePdfFilename;
use App\Support\Money;
use App\Support\PdfText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_download_invoice_pdf(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create([
            'title' => 'Corporate Website Redesign',
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'amount' => '1250.500',
            'due_date' => '2026-12-22',
        ]);

        $response = $this->actingAs($user)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString("Corporate Website Redesign - INV-{$invoice->id}.pdf", $disposition);
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_pdf_view_renders_invoice_details_currency_glyphs_and_parties(): void
    {
        $freelancer = User::factory()->create([
            'name' => 'Omar Elkaleh',
            'email' => 'omar@example.com',
        ]);
        $client = Client::factory()->for($freelancer)->create([
            'name' => 'Al-Madar Digital',
            'company' => 'Al-Madar Group',
            'email' => 'billing@almadar.ly',
            'phone' => '+218 91 210 4410',
        ]);
        $project = Project::factory()->active()->for($client)->create([
            'title' => 'Corporate Website Redesign',
            'description' => 'Bilingual marketing website and service portal.',
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'amount' => '1250.500',
            'due_date' => '2026-12-22',
        ]);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => PdfText::shape($client->company, 40),
            'projectTitle' => PdfText::shape($project->title, 55),
            'projectDescription' => PdfText::shape($project->description, 65),
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringContainsString("INV-{$invoice->id}", $html);
        $this->assertStringContainsString('Pending', $html);
        $this->assertStringContainsString('2026-12-22', $html);
        $this->assertStringContainsString('1,250.500', $html);
        $this->assertStringContainsString("\u{062F}", $html);
        $this->assertStringContainsString("\u{0644}", $html);
        $this->assertStringContainsString('Omar Elkaleh', $html);
        $this->assertStringContainsString('omar@example.com', $html);
        $this->assertStringContainsString('Al-Madar Digital', $html);
        $this->assertStringContainsString('Al-Madar Group', $html);
        $this->assertStringContainsString('billing@almadar.ly', $html);
        $this->assertStringContainsString('+218 91 210 4410', $html);
        $this->assertStringContainsString('Corporate Website Redesign', $html);
        $this->assertStringContainsString('Bilingual marketing website and service portal.', $html);
        $this->assertStringContainsString('<td class="label">Total</td>', $html);
        $this->assertStringNotContainsString('Total Due', $html);
    }

    public function test_pdf_handles_nullable_client_fields_and_paid_invoice_uses_total_label(): void
    {
        $freelancer = User::factory()->create([
            'name' => 'Sara Benali',
            'email' => 'sara@example.com',
        ]);
        $client = Client::factory()->for($freelancer)->create([
            'name' => 'Solo Client',
            'company' => null,
            'email' => null,
            'phone' => null,
        ]);
        $project = Project::factory()->completed()->for($client)->create([
            'title' => 'Landing Page Sprint',
            'description' => null,
        ]);
        $invoice = Invoice::factory()->paid()->for($project)->create([
            'amount' => '450.000',
            'due_date' => '2026-12-28',
        ]);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => null,
            'projectTitle' => PdfText::shape($project->title, 55),
            'projectDescription' => null,
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringContainsString('Solo Client', $html);
        $this->assertStringContainsString('Landing Page Sprint', $html);
        $this->assertStringContainsString('450.000', $html);
        $this->assertStringContainsString('Paid', $html);
        $this->assertStringContainsString('<td class="label">Total</td>', $html);
        $this->assertStringNotContainsString('Total Due', $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_arabic_invoice_shapes_text_and_sets_utf8_disposition_with_ascii_fallback(): void
    {
        $freelancer = User::factory()->create([
            'name' => 'عمر الكالح',
            'email' => 'omar@example.com',
        ]);
        $client = Client::factory()->for($freelancer)->create([
            'name' => 'شركة المدار الرقمية',
            'company' => 'مجموعة المدار للتقنية',
            'email' => 'billing@almadar.ly',
            'phone' => '+218 91 210 4410',
        ]);
        $project = Project::factory()->active()->for($client)->create([
            'title' => 'تصميم موقع إلكتروني',
            'description' => "تصميم وتطوير موقع تعريفي متكامل\nتسليم المرحلة الأولى 2026",
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'amount' => '2500.000',
            'due_date' => '2026-12-30',
        ]);

        $shapedFreelancerName = PdfText::shape($freelancer->name, 40);
        $shapedClientName = PdfText::shape($client->name, 40);
        $shapedClientCompany = PdfText::shape($client->company, 40);
        $shapedProjectTitle = PdfText::shape($project->title, 55);
        $shapedProjectDescription = PdfText::shape($project->description, 65);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => $shapedFreelancerName,
            'clientName' => $shapedClientName,
            'clientCompany' => $shapedClientCompany,
            'projectTitle' => $shapedProjectTitle,
            'projectDescription' => $shapedProjectDescription,
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertNotNull($shapedClientName);
        $this->assertNotNull($shapedProjectTitle);
        $this->assertNotNull($shapedProjectDescription);
        $this->assertStringContainsString($shapedClientName, $html);
        $this->assertStringContainsString($shapedProjectTitle, $html);
        $this->assertStringContainsString($shapedProjectDescription, $html);
        $this->assertStringNotContainsString($project->title, $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString("filename=INV-{$invoice->id}.pdf", $disposition);
        $this->assertStringContainsString(
            "filename*=utf-8''".rawurlencode("تصميم موقع إلكتروني - INV-{$invoice->id}.pdf"),
            $disposition
        );
    }

    public function test_project_title_with_slash_is_sanitized_in_download_filename(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create([
            'title' => 'Web / Mobile Redesign',
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create();

        $response = $this->actingAs($user)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString("Web Mobile Redesign - INV-{$invoice->id}.pdf", $disposition);
        $this->assertStringNotContainsString('/', $disposition);
    }

    public function test_long_unbroken_client_name_and_project_title_render_safely_and_cap_filename(): void
    {
        $freelancer = User::factory()->create();
        $longClientName = str_repeat('ClientName', 16);
        $longProjectTitle = str_repeat('ProjectTitle', 14);

        $client = Client::factory()->for($freelancer)->create([
            'name' => $longClientName,
            'company' => str_repeat('CompanyWord', 15),
        ]);
        $project = Project::factory()->for($client)->create([
            'title' => $longProjectTitle,
            'description' => str_repeat('DescriptionToken', 12),
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'amount' => '99999.999',
        ]);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => PdfText::shape($client->company, 40),
            'projectTitle' => PdfText::shape($project->title, 55),
            'projectDescription' => PdfText::shape($project->description, 65),
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringContainsString('table-layout: fixed;', $html);
        $this->assertStringContainsString('width: 72%;', $html);
        $this->assertStringContainsString('width: 28%;', $html);
        $this->assertStringContainsString('overflow-wrap: break-word;', $html);
        $this->assertStringContainsString('word-break: break-word;', $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        $expectedTitle = substr($longProjectTitle, 0, InvoicePdfFilename::MAX_TITLE_BYTES);
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString("{$expectedTitle} - INV-{$invoice->id}.pdf", $disposition);
    }

    public function test_invoice_purpose_is_rendered_in_pdf_and_included_in_filename(): void
    {
        $freelancer = User::factory()->create();
        $client = Client::factory()->for($freelancer)->create();
        $project = Project::factory()->for($client)->create([
            'title' => 'Corporate Website Redesign',
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'purpose' => 'First payment',
            'amount' => '1250.500',
        ]);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => null,
            'projectTitle' => PdfText::shape($project->title, 55),
            'projectDescription' => null,
            'invoicePurpose' => PdfText::shape($invoice->purpose, 55),
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringContainsString('invoice-purpose', $html);
        $this->assertStringContainsString('First payment', $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString("Corporate Website Redesign - First payment - INV-{$invoice->id}.pdf", $disposition);
    }

    public function test_null_purpose_is_omitted_from_pdf_markup_and_filename(): void
    {
        $freelancer = User::factory()->create();
        $client = Client::factory()->for($freelancer)->create();
        $project = Project::factory()->for($client)->create([
            'title' => 'Corporate Website Redesign',
        ]);
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'purpose' => null,
        ]);

        $html = view('invoices.pdf', [
            'invoice' => $invoice,
            'invoiceNumber' => "INV-{$invoice->id}",
            'project' => $project,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => null,
            'projectTitle' => PdfText::shape($project->title, 55),
            'projectDescription' => null,
            'invoicePurpose' => null,
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringNotContainsString('<p class="invoice-purpose', $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString("Corporate Website Redesign - INV-{$invoice->id}.pdf", $disposition);
    }

    public function test_arabic_purpose_and_slash_purpose_are_handled_safely_in_pdf_and_filename(): void
    {
        $freelancer = User::factory()->create();
        $client = Client::factory()->for($freelancer)->create();
        $arabicProject = Project::factory()->for($client)->create([
            'title' => 'تصميم موقع إلكتروني',
        ]);
        $arabicInvoice = Invoice::factory()->pending()->for($arabicProject)->create([
            'purpose' => 'الدفعة الأولى',
        ]);

        $shapedPurpose = PdfText::shape($arabicInvoice->purpose, 55);
        $html = view('invoices.pdf', [
            'invoice' => $arabicInvoice,
            'invoiceNumber' => "INV-{$arabicInvoice->id}",
            'project' => $arabicProject,
            'client' => $client,
            'freelancer' => $freelancer,
            'freelancerName' => PdfText::shape($freelancer->name, 40),
            'clientName' => PdfText::shape($client->name, 40),
            'clientCompany' => null,
            'projectTitle' => PdfText::shape($arabicProject->title, 55),
            'projectDescription' => null,
            'invoicePurpose' => $shapedPurpose,
            'formattedAmount' => Money::formatForPdf($arabicInvoice->amount),
        ])->render();

        $this->assertNotNull($shapedPurpose);
        $this->assertStringContainsString($shapedPurpose, $html);
        $this->assertStringNotContainsString('الدفعة الأولى', $html);

        $arabicResponse = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $arabicInvoice));

        $arabicResponse->assertOk();
        $arabicDisposition = (string) $arabicResponse->headers->get('Content-Disposition');
        $this->assertStringContainsString("filename=INV-{$arabicInvoice->id}.pdf", $arabicDisposition);
        $this->assertStringContainsString(
            "filename*=utf-8''".rawurlencode("تصميم موقع إلكتروني - الدفعة الأولى - INV-{$arabicInvoice->id}.pdf"),
            $arabicDisposition
        );

        $slashProject = Project::factory()->for($client)->create([
            'title' => 'Corporate Website Redesign',
        ]);
        $slashInvoice = Invoice::factory()->pending()->for($slashProject)->create([
            'purpose' => 'Q1/Q2 Milestone',
        ]);

        $slashResponse = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $slashInvoice));

        $slashResponse->assertOk();
        $slashDisposition = (string) $slashResponse->headers->get('Content-Disposition');
        $this->assertStringContainsString("Corporate Website Redesign - Q1 Q2 Milestone - INV-{$slashInvoice->id}.pdf", $slashDisposition);
        $this->assertStringNotContainsString('/', $slashDisposition);
    }

    public function test_downloading_pdf_does_not_modify_the_database(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->overdue()->for($project)->create([
            'amount' => '800.250',
            'due_date' => '2026-12-10',
        ]);

        $this->travel(5)->minutes();

        $invoiceBefore = $invoice->fresh()->toArray();
        $countsBefore = [
            'clients' => Client::query()->count(),
            'projects' => Project::query()->count(),
            'invoices' => Invoice::query()->count(),
        ];

        $this->actingAs($user)
            ->get(route('invoices.pdf', $invoice))
            ->assertOk();

        $invoiceAfter = $invoice->fresh()->toArray();
        $countsAfter = [
            'clients' => Client::query()->count(),
            'projects' => Project::query()->count(),
            'invoices' => Invoice::query()->count(),
        ];

        $this->assertSame($invoiceBefore, $invoiceAfter);
        $this->assertSame($countsBefore, $countsAfter);
    }

    public function test_other_freelancer_receives_403_when_requesting_invoice_pdf(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($owner)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->for($project)->create();

        $this->actingAs($otherUser)
            ->get(route('invoices.pdf', $invoice))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_when_requesting_invoice_pdf(): void
    {
        $invoice = Invoice::factory()->create();

        $this->get(route('invoices.pdf', $invoice))
            ->assertRedirect(route('login'));
    }

    public function test_missing_invoice_id_returns_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/invoices/999999/pdf')
            ->assertNotFound();
    }
}
