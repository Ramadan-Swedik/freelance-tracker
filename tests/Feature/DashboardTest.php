<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_a_user_who_never_verified_their_email_can_use_the_dashboard_and_settings(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('appearance.edit'))->assertOk();
    }

    public function test_new_freelancer_with_no_data_sees_empty_dashboard_metrics(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('totalClients', 0)
                ->where('overdueSum', '0.000')
                ->where('activeProjects', 0)
                ->where('invoicesByStatus', [
                    'draft' => ['count' => 0, 'sum' => '0.000'],
                    'pending' => ['count' => 0, 'sum' => '0.000'],
                    'paid' => ['count' => 0, 'sum' => '0.000'],
                    'overdue' => ['count' => 0, 'sum' => '0.000'],
                ])
                ->where('dueSoon', [])
            );
    }

    public function test_dashboard_aggregates_counts_and_sums_across_all_statuses_for_owner_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstClient = Client::factory()->for($user)->create();
        $secondClient = Client::factory()->for($user)->create();

        $activeProjectOne = Project::factory()->active()->for($firstClient)->create();
        $activeProjectTwo = Project::factory()->active()->for($secondClient)->create();
        $completedProject = Project::factory()->completed()->for($firstClient)->create();

        Invoice::factory()->overdue()->for($activeProjectOne)->create(['amount' => '1250.500']);
        Invoice::factory()->overdue()->for($activeProjectTwo)->create(['amount' => '99.250']);
        Invoice::factory()->draft()->for($activeProjectOne)->create(['amount' => '500.000']);
        Invoice::factory()->pending()->for($activeProjectOne)->create(['amount' => '750.125']);
        Invoice::factory()->pending()->for($completedProject)->create(['amount' => '249.875']);
        Invoice::factory()->paid()->for($activeProjectTwo)->create(['amount' => '1000.000']);

        $otherClients = Client::factory()->count(3)->for($otherUser)->create();
        $otherProject = Project::factory()->active()->for($otherClients[0])->create();
        Invoice::factory()->overdue()->for($otherProject)->create(['amount' => '4000.000']);
        Invoice::factory()->pending()->for($otherProject)->create(['amount' => '3000.000']);
        Invoice::factory()->draft()->for($otherProject)->create(['amount' => '2000.000']);
        Invoice::factory()->paid()->for($otherProject)->create(['amount' => '1500.000']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('totalClients', 2)
                ->where('activeProjects', 2)
                ->where('overdueSum', '1349.750')
                ->where('invoicesByStatus', [
                    'draft' => ['count' => 1, 'sum' => '500.000'],
                    'pending' => ['count' => 2, 'sum' => '1000.000'],
                    'paid' => ['count' => 1, 'sum' => '1000.000'],
                    'overdue' => ['count' => 2, 'sum' => '1349.750'],
                ])
            );
    }

    public function test_due_soon_filters_orders_limits_and_shapes_pending_upcoming_invoices(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $project = Project::factory()->active()->for($client)->create(['title' => 'Website Redesign']);

        $otherClient = Client::factory()->for($otherUser)->create(['name' => 'Other Client']);
        $otherProject = Project::factory()->active()->for($otherClient)->create(['title' => 'Other Project']);

        // Excluded: past-due pending, non-pending upcoming, and another freelancer's pending
        Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-24', 'amount' => '100.000']);
        Invoice::factory()->draft()->for($project)->create(['due_date' => '2026-12-25', 'amount' => '200.000']);
        Invoice::factory()->paid()->for($project)->create(['due_date' => '2026-12-26', 'amount' => '300.000']);
        Invoice::factory()->overdue()->for($project)->create(['due_date' => '2026-12-26', 'amount' => '400.000']);
        Invoice::factory()->pending()->for($otherProject)->create(['due_date' => '2026-12-25', 'amount' => '500.000']);

        // Included candidates (6 total; 5 earliest by due_date ASC, then id ASC should be returned)
        $sixthDue = Invoice::factory()->pending()->for($project)->create(['due_date' => '2027-01-05', 'amount' => '600.000']);
        $fourthDue = Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-28', 'amount' => '450.000']);
        $firstDueToday = Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-25', 'amount' => '150.500']);
        $secondDueToday = Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-25', 'amount' => '250.000']);
        $fifthDue = Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-30', 'amount' => '550.000']);
        $thirdDue = Invoice::factory()->pending()->for($project)->create(['due_date' => '2026-12-26', 'amount' => '350.000']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->has('dueSoon', 5)
                ->where('dueSoon.0.id', $firstDueToday->id)
                ->where('dueSoon.0.project_id', $project->id)
                ->where('dueSoon.0.amount', '150.500')
                ->where('dueSoon.0.due_date', '2026-12-25')
                ->where('dueSoon.0.status', 'pending')
                ->has('dueSoon.0.created_at')
                ->has('dueSoon.0.updated_at')
                ->where('dueSoon.0.project.id', $project->id)
                ->where('dueSoon.0.project.title', 'Website Redesign')
                ->where('dueSoon.0.project.client.id', $client->id)
                ->where('dueSoon.0.project.client.name', 'Al-Madar Digital')
                ->where('dueSoon.1.id', $secondDueToday->id)
                ->where('dueSoon.2.id', $thirdDue->id)
                ->where('dueSoon.3.id', $fourthDue->id)
                ->where('dueSoon.4.id', $fifthDue->id)
            );

        $this->assertNotSame($fifthDue->id, $sixthDue->id);
    }

    public function test_dashboard_executes_fixed_number_of_queries_regardless_of_record_count(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));

        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->active()->for($client)->create();
        Invoice::factory()->pending()->for($project)->create([
            'amount' => '100.000',
            'due_date' => '2026-12-27',
        ]);

        $this->actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('dashboard'))->assertOk();

        $smallDatasetQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Add many more clients, projects, and invoices across all statuses
        $moreClients = Client::factory()->count(5)->for($user)->create();

        foreach ($moreClients as $extraClient) {
            $extraProject = Project::factory()->active()->for($extraClient)->create();
            Invoice::factory()->pending()->for($extraProject)->create([
                'amount' => '250.000',
                'due_date' => '2026-12-28',
            ]);
            Invoice::factory()->overdue()->for($extraProject)->create([
                'amount' => '300.000',
                'due_date' => '2026-12-20',
            ]);
            Invoice::factory()->paid()->for($extraProject)->create([
                'amount' => '400.000',
                'due_date' => '2026-12-15',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('dashboard'))->assertOk();

        $largeDatasetQueryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(6, $smallDatasetQueryCount);
        $this->assertSame(6, $largeDatasetQueryCount);
    }
}
