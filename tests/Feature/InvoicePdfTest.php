<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_download_invoice_pdf(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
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
        $this->assertStringContainsString("INV-{$invoice->id}.pdf", $disposition);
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
    }

    public function test_pdf_handles_nullable_client_fields_and_null_project_description(): void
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
            'formattedAmount' => Money::formatForPdf($invoice->amount),
        ])->render();

        $this->assertStringContainsString('Solo Client', $html);
        $this->assertStringContainsString('Landing Page Sprint', $html);
        $this->assertStringContainsString('450.000', $html);

        $response = $this->actingAs($freelancer)
            ->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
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
