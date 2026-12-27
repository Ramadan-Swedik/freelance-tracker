<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_on_all_invoice_routes(): void
    {
        $invoice = Invoice::factory()->create();

        $this->get(route('invoices.index'))->assertRedirect(route('login'));
        $this->get(route('invoices.create'))->assertRedirect(route('login'));
        $this->post(route('invoices.store'), ['amount' => '100.000'])->assertRedirect(route('login'));
        $this->get(route('invoices.edit', $invoice))->assertRedirect(route('login'));
        $this->put(route('invoices.update', $invoice), ['amount' => '200.000'])->assertRedirect(route('login'));
        $this->patch(route('invoices.status', $invoice), ['status' => 'paid'])->assertRedirect(route('login'));
        $this->delete(route('invoices.destroy', $invoice))->assertRedirect(route('login'));
    }

    public function test_index_returns_only_authenticated_users_invoices_with_projects_and_status_counts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $alphaProject = Project::factory()->for($client)->create(['title' => 'Alpha Portal']);
        $betaProject = Project::factory()->for($client)->create(['title' => 'Beta Store']);

        $draftInvoice = Invoice::factory()->draft()->for($alphaProject)->create([
            'amount' => '500.000',
            'due_date' => '2026-12-20',
        ]);
        $paidInvoice = Invoice::factory()->paid()->for($betaProject)->create([
            'amount' => '1250.500',
            'due_date' => '2026-12-22',
        ]);

        $otherClient = Client::factory()->for($otherUser)->create(['name' => 'Other Client']);
        $otherProject = Project::factory()->for($otherClient)->create(['title' => 'Other Project']);
        Invoice::factory()->overdue()->for($otherProject)->create(['amount' => '9999.000']);

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->where('filters.search', '')
                ->where('filters.project_id', null)
                ->where('filters.status', null)
                ->where('statusCounts.all', 2)
                ->where('statusCounts.draft', 1)
                ->where('statusCounts.pending', 0)
                ->where('statusCounts.paid', 1)
                ->where('statusCounts.overdue', 0)
                ->has('projects', 2)
                ->where('projects.0.id', $alphaProject->id)
                ->where('projects.0.client.name', 'Al-Madar Digital')
                ->where('projects.1.id', $betaProject->id)
                ->has('invoices.data', 2)
                ->where('invoices.data.0.id', $paidInvoice->id)
                ->where('invoices.data.0.amount', '1250.500')
                ->where('invoices.data.0.due_date', '2026-12-22')
                ->where('invoices.data.0.project.title', 'Beta Store')
                ->where('invoices.data.0.project.client.name', 'Al-Madar Digital')
                ->where('invoices.data.1.id', $draftInvoice->id)
            );
    }

    public function test_index_filters_by_search_project_and_status_without_leaking_other_users_invoices(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstClient = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $secondClient = Client::factory()->for($user)->create(['name' => 'Noor_Studio']);

        $firstProject = Project::factory()->for($firstClient)->create(['title' => 'Website Redesign']);
        $secondProject = Project::factory()->for($secondClient)->create(['title' => 'Brand Guide']);

        $pendingInvoice = Invoice::factory()->pending()->for($firstProject)->create();
        $paidInvoice = Invoice::factory()->paid()->for($firstProject)->create();
        $underscoreClientInvoice = Invoice::factory()->overdue()->for($secondProject)->create();

        $otherClient = Client::factory()->for($otherUser)->create(['name' => 'Noor_Studio']);
        $otherProject = Project::factory()->for($otherClient)->create(['title' => 'Website Redesign']);
        Invoice::factory()->pending()->for($otherProject)->create();

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'Website']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->where('filters.search', 'Website')
                ->where('statusCounts.all', 2)
                ->where('statusCounts.pending', 1)
                ->where('statusCounts.paid', 1)
                ->has('invoices.data', 2)
            );

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'Noor_Studio']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->where('filters.search', 'Noor_Studio')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $underscoreClientInvoice->id)
            );

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'INV-'.$paidInvoice->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $paidInvoice->id)
            );

        $this->actingAs($user)
            ->get(route('invoices.index', ['project_id' => $firstProject->id, 'status' => 'pending']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->where('filters.project_id', $firstProject->id)
                ->where('filters.status', 'pending')
                ->where('statusCounts.all', 2)
                ->where('statusCounts.pending', 1)
                ->where('statusCounts.paid', 1)
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $pendingInvoice->id)
            );
    }

    public function test_create_and_store_validate_amount_due_date_status_and_project_ownership(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownClient = Client::factory()->for($user)->create(['name' => 'Own Client']);
        $ownProject = Project::factory()->for($ownClient)->create(['title' => 'Own Project']);

        $foreignClient = Client::factory()->for($otherUser)->create();
        $foreignProject = Project::factory()->for($foreignClient)->create();

        $this->actingAs($user)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/create')
                ->has('projects', 1)
                ->where('projects.0.id', $ownProject->id)
                ->where('projects.0.title', 'Own Project')
                ->where('projects.0.client.name', 'Own Client')
            );

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => $ownProject->id,
                'amount' => '1250.500',
                'due_date' => '2026-12-22',
                'status' => 'pending',
            ])
            ->assertRedirect(route('invoices.index'));

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => $ownProject->id,
                'amount' => '0',
                'due_date' => '2026-12-31',
                'status' => 'draft',
            ])
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'project_id' => $ownProject->id,
            'amount' => '1250.500',
            'due_date' => '2026-12-22',
            'status' => 'pending',
        ]);

        foreach (['-10', '10.1234', '1,250.500'] as $invalidAmount) {
            $this->actingAs($user)
                ->post(route('invoices.store'), [
                    'project_id' => $ownProject->id,
                    'amount' => $invalidAmount,
                    'due_date' => '2026-12-22',
                    'status' => 'draft',
                ])
                ->assertSessionHasErrors([
                    'amount' => 'Enter the amount as a number without commas, like 1250.500.',
                ]);
        }

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => '',
                'amount' => '100.000',
                'due_date' => '',
                'status' => 'unknown',
            ])
            ->assertSessionHasErrors([
                'project_id' => 'Choose a project.',
                'due_date',
                'status',
            ]);

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => $foreignProject->id,
                'amount' => '500.000',
                'due_date' => '2026-12-22',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors([
                'project_id' => 'Choose a project.',
            ]);

        $this->assertDatabaseMissing('invoices', [
            'project_id' => $foreignProject->id,
        ]);
    }

    public function test_edit_and_update_work_and_enforce_project_and_invoice_ownership(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create();
        $firstProject = Project::factory()->for($client)->create(['title' => 'First Project']);
        $secondProject = Project::factory()->for($client)->create(['title' => 'Second Project']);

        $foreignClient = Client::factory()->for($otherUser)->create();
        $foreignProject = Project::factory()->for($foreignClient)->create();

        $invoice = Invoice::factory()->overdue()->for($firstProject)->create([
            'amount' => '450.250',
            'due_date' => '2026-12-10',
        ]);

        $this->actingAs($user)
            ->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/edit')
                ->where('invoice.id', $invoice->id)
                ->where('invoice.amount', '450.250')
                ->where('invoice.due_date', '2026-12-10')
                ->has('projects', 2)
            );

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $secondProject->id,
                'amount' => '999.125',
                'due_date' => '2026-12-25',
                'status' => 'overdue',
            ])
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'project_id' => $secondProject->id,
            'amount' => '999.125',
            'due_date' => '2026-12-25',
            'status' => 'overdue',
        ]);

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $foreignProject->id,
                'amount' => '999.125',
                'due_date' => '2026-12-25',
                'status' => 'paid',
            ])
            ->assertSessionHasErrors([
                'project_id' => 'Choose a project.',
            ]);

        $this->actingAs($otherUser)
            ->get(route('invoices.edit', $invoice))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $foreignProject->id,
                'amount' => '1.000',
                'due_date' => '2026-12-25',
                'status' => 'paid',
            ])
            ->assertForbidden();
    }

    public function test_status_change_updates_status_rejects_invalid_status_and_blocks_other_freelancers(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->draft()->for($project)->create();

        $this->actingAs($user)
            ->from(route('invoices.index', ['status' => 'draft']))
            ->patch(route('invoices.status', $invoice), ['status' => 'pending'])
            ->assertRedirect(route('invoices.index', ['status' => 'draft']));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->from(route('invoices.index'))
            ->patch(route('invoices.status', $invoice), ['status' => 'paid'])
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->patch(route('invoices.status', $invoice), ['status' => 'cancelled'])
            ->assertSessionHasErrors(['status']);

        $this->actingAs($otherUser)
            ->patch(route('invoices.status', $invoice), ['status' => 'draft'])
            ->assertForbidden();
    }

    public function test_destroy_deletes_invoice_and_blocks_other_freelancers(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->for($project)->create();

        $this->actingAs($otherUser)
            ->delete(route('invoices.destroy', $invoice))
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);

        $this->actingAs($user)
            ->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_store_and_update_reject_malformed_due_dates(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->pending()->for($project)->create([
            'amount' => '300.000',
            'due_date' => '2026-12-22',
        ]);

        foreach (['22020-02-07', '12/22/2026', '2026-12-22 15:00'] as $malformedDate) {
            $this->actingAs($user)
                ->post(route('invoices.store'), [
                    'project_id' => $project->id,
                    'amount' => '150.000',
                    'due_date' => $malformedDate,
                    'status' => 'draft',
                ])
                ->assertSessionHasErrors([
                    'due_date' => 'Enter a valid due date.',
                ]);

            $this->actingAs($user)
                ->put(route('invoices.update', $invoice), [
                    'project_id' => $project->id,
                    'amount' => '350.000',
                    'due_date' => $malformedDate,
                    'status' => 'pending',
                ])
                ->assertSessionHasErrors([
                    'due_date' => 'Enter a valid due date.',
                ]);
        }

        $this->assertSame(1, Invoice::query()->count());
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'amount' => '300.000',
            'due_date' => '2026-12-22',
        ]);
    }

    public function test_search_escapes_sql_like_wildcards_literally(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $plainProject = Project::factory()->for($client)->create(['title' => 'Corporate Website Redesign']);
        Invoice::factory()->pending()->for($plainProject)->create();

        // No invoice project or client contains literal % or _ yet
        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 0)
            );

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 0)
            );

        $percentProject = Project::factory()->for($client)->create(['title' => '50% Deposit']);
        $percentInvoice = Invoice::factory()->pending()->for($percentProject)->create();

        $underscoreProject = Project::factory()->for($client)->create(['title' => 'phase_1']);
        $underscoreInvoice = Invoice::factory()->pending()->for($underscoreProject)->create();

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $percentInvoice->id)
            );

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $underscoreInvoice->id)
            );

        // Normal substring search still works
        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'Redesign']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.project.title', 'Corporate Website Redesign')
            );
    }

    public function test_purpose_is_validated_normalized_persisted_and_exposed_in_inertia_props(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();

        // Store with trimmed purpose
        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => $project->id,
                'purpose' => '  First payment  ',
                'amount' => '1250.500',
                'due_date' => '2026-12-22',
                'status' => 'pending',
            ])
            ->assertRedirect(route('invoices.index'));

        $invoice = Invoice::query()->firstOrFail();
        $this->assertSame('First payment', $invoice->purpose);

        // Exposed in index and edit Inertia props
        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->where('invoices.data.0.purpose', 'First payment')
            );

        $this->actingAs($user)
            ->get(route('invoices.edit', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/edit')
                ->where('invoice.purpose', 'First payment')
            );

        // Omitting purpose on update preserves the existing value
        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $project->id,
                'amount' => '1300.000',
                'due_date' => '2026-12-25',
                'status' => 'pending',
            ])
            ->assertRedirect(route('invoices.index'));

        $this->assertSame('First payment', $invoice->fresh()?->purpose);

        // Sending whitespace-only purpose normalizes to null
        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $project->id,
                'purpose' => '   ',
                'amount' => '1300.000',
                'due_date' => '2026-12-25',
                'status' => 'pending',
            ])
            ->assertRedirect(route('invoices.index'));

        $this->assertNull($invoice->fresh()?->purpose);

        // Exceeding 255 characters fails validation on both store and update
        $tooLong = str_repeat('a', 256);

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'project_id' => $project->id,
                'purpose' => $tooLong,
                'amount' => '500.000',
                'due_date' => '2026-12-22',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors(['purpose']);

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'project_id' => $project->id,
                'purpose' => $tooLong,
                'amount' => '500.000',
                'due_date' => '2026-12-22',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors(['purpose']);
    }
}
