<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_query_scopes_return_only_records_owned_by_the_given_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->for($userA)->create();
        $clientB = Client::factory()->for($userB)->create();

        $activeProjectA = Project::factory()->active()->for($clientA)->create();
        $completedProjectA = Project::factory()->completed()->for($clientA)->create();
        $activeProjectB = Project::factory()->active()->for($clientB)->create();
        $completedProjectB = Project::factory()->completed()->for($clientB)->create();

        $draftInvoiceA = Invoice::factory()->draft()->for($activeProjectA)->create();
        $pendingInvoiceA = Invoice::factory()->pending()->for($activeProjectA)->create();
        $paidInvoiceA = Invoice::factory()->paid()->for($completedProjectA)->create();
        $overdueInvoiceA = Invoice::factory()->overdue()->for($completedProjectA)->create();

        $draftInvoiceB = Invoice::factory()->draft()->for($activeProjectB)->create();
        $pendingInvoiceB = Invoice::factory()->pending()->for($activeProjectB)->create();
        $paidInvoiceB = Invoice::factory()->paid()->for($completedProjectB)->create();
        $overdueInvoiceB = Invoice::factory()->overdue()->for($completedProjectB)->create();

        $this->assertEqualsCanonicalizing(
            [$clientA->id],
            Client::query()->forUser($userA)->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$clientB->id],
            Client::query()->forUser($userB)->pluck('id')->all()
        );

        $this->assertEqualsCanonicalizing(
            [$activeProjectA->id, $completedProjectA->id],
            Project::query()->forUser($userA)->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$activeProjectB->id, $completedProjectB->id],
            Project::query()->forUser($userB)->pluck('id')->all()
        );

        $this->assertEqualsCanonicalizing(
            [$draftInvoiceA->id, $pendingInvoiceA->id, $paidInvoiceA->id, $overdueInvoiceA->id],
            Invoice::query()->forUser($userA)->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$draftInvoiceB->id, $pendingInvoiceB->id, $paidInvoiceB->id, $overdueInvoiceB->id],
            Invoice::query()->forUser($userB)->pluck('id')->all()
        );
    }

    public function test_policies_allow_owners_and_deny_other_users_across_all_models(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->for($userA)->create();
        $projectA = Project::factory()->active()->for($clientA)->create();
        $invoiceA = Invoice::factory()->pending()->for($projectA)->create();

        $clientB = Client::factory()->for($userB)->create();
        $projectB = Project::factory()->completed()->for($clientB)->create();
        $invoiceB = Invoice::factory()->overdue()->for($projectB)->create();

        foreach ([Client::class, Project::class, Invoice::class] as $modelClass) {
            $this->assertTrue($userA->can('viewAny', $modelClass));
            $this->assertTrue($userA->can('create', $modelClass));
            $this->assertTrue($userB->can('viewAny', $modelClass));
            $this->assertTrue($userB->can('create', $modelClass));
        }

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($userA->can($ability, $clientA));
            $this->assertTrue($userA->can($ability, $projectA));
            $this->assertTrue($userA->can($ability, $invoiceA));

            $this->assertFalse($userA->can($ability, $clientB));
            $this->assertFalse($userA->can($ability, $projectB));
            $this->assertFalse($userA->can($ability, $invoiceB));

            $this->assertTrue($userB->can($ability, $clientB));
            $this->assertTrue($userB->can($ability, $projectB));
            $this->assertTrue($userB->can($ability, $invoiceB));

            $this->assertFalse($userB->can($ability, $clientA));
            $this->assertFalse($userB->can($ability, $projectA));
            $this->assertFalse($userB->can($ability, $invoiceA));
        }
    }

    public function test_http_routes_return_403_for_other_freelancers_and_200_for_owners(): void
    {
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/_test/clients/{client}', fn (Client $client) => response()->json(['id' => $client->id]))
                ->middleware('can:view,client');
            Route::put('/_test/clients/{client}', fn (Client $client) => response()->json(['id' => $client->id]))
                ->middleware('can:update,client');
            Route::delete('/_test/clients/{client}', fn (Client $client) => response()->json(['id' => $client->id]))
                ->middleware('can:delete,client');

            Route::get('/_test/projects/{project}', fn (Project $project) => response()->json(['id' => $project->id]))
                ->middleware('can:view,project');
            Route::put('/_test/projects/{project}', fn (Project $project) => response()->json(['id' => $project->id]))
                ->middleware('can:update,project');
            Route::delete('/_test/projects/{project}', fn (Project $project) => response()->json(['id' => $project->id]))
                ->middleware('can:delete,project');

            Route::get('/_test/invoices/{invoice}', fn (Invoice $invoice) => response()->json(['id' => $invoice->id]))
                ->middleware('can:view,invoice');
            Route::put('/_test/invoices/{invoice}', fn (Invoice $invoice) => response()->json(['id' => $invoice->id]))
                ->middleware('can:update,invoice');
            Route::delete('/_test/invoices/{invoice}', fn (Invoice $invoice) => response()->json(['id' => $invoice->id]))
                ->middleware('can:delete,invoice');
        });

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->for($userA)->create();
        $projectA = Project::factory()->active()->for($clientA)->create();
        $invoiceA = Invoice::factory()->draft()->for($projectA)->create();

        $this->actingAs($userA);

        $this->get("/_test/clients/{$clientA->id}")->assertOk();
        $this->put("/_test/clients/{$clientA->id}")->assertOk();
        $this->delete("/_test/clients/{$clientA->id}")->assertOk();

        $this->get("/_test/projects/{$projectA->id}")->assertOk();
        $this->put("/_test/projects/{$projectA->id}")->assertOk();
        $this->delete("/_test/projects/{$projectA->id}")->assertOk();

        $this->get("/_test/invoices/{$invoiceA->id}")->assertOk();
        $this->put("/_test/invoices/{$invoiceA->id}")->assertOk();
        $this->delete("/_test/invoices/{$invoiceA->id}")->assertOk();

        $this->actingAs($userB);

        $this->get("/_test/clients/{$clientA->id}")->assertForbidden();
        $this->put("/_test/clients/{$clientA->id}")->assertForbidden();
        $this->delete("/_test/clients/{$clientA->id}")->assertForbidden();

        $this->get("/_test/projects/{$projectA->id}")->assertForbidden();
        $this->put("/_test/projects/{$projectA->id}")->assertForbidden();
        $this->delete("/_test/projects/{$projectA->id}")->assertForbidden();

        $this->get("/_test/invoices/{$invoiceA->id}")->assertForbidden();
        $this->put("/_test/invoices/{$invoiceA->id}")->assertForbidden();
        $this->delete("/_test/invoices/{$invoiceA->id}")->assertForbidden();
    }
}
