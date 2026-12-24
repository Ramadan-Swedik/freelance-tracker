<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_new_freelancer_with_no_data_sees_zero_clients_and_zero_overdue_sum(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('totalClients', 0)
                ->where('overdueSum', '0.000')
            );
    }

    public function test_dashboard_counts_only_own_clients_and_sums_only_own_overdue_invoices(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstClient = Client::factory()->for($user)->create();
        $secondClient = Client::factory()->for($user)->create();

        $firstProject = Project::factory()->for($firstClient)->create();
        $secondProject = Project::factory()->for($secondClient)->create();

        Invoice::factory()->overdue()->for($firstProject)->create(['amount' => '1250.500']);
        Invoice::factory()->overdue()->for($secondProject)->create(['amount' => '99.250']);
        Invoice::factory()->draft()->for($firstProject)->create(['amount' => '500.000']);
        Invoice::factory()->pending()->for($firstProject)->create(['amount' => '750.000']);
        Invoice::factory()->paid()->for($secondProject)->create(['amount' => '1000.000']);

        $otherClients = Client::factory()->count(3)->for($otherUser)->create();
        $otherProject = Project::factory()->for($otherClients[0])->create();
        Invoice::factory()->overdue()->for($otherProject)->create(['amount' => '4000.000']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('totalClients', 2)
                ->where('overdueSum', '1349.750')
            );
    }

    public function test_dashboard_executes_only_two_aggregate_queries(): void
    {
        $user = User::factory()->create();
        $clients = Client::factory()->count(3)->for($user)->create();
        $project = Project::factory()->for($clients[0])->create();
        Invoice::factory()->count(4)->overdue()->for($project)->create(['amount' => '100.000']);

        $this->actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('totalClients', 3)
                ->where('overdueSum', '400.000')
            );

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(2, $queries);
        $this->assertStringContainsString('count(', strtolower($queries[0]['query']));
        $this->assertStringContainsString('sum(', strtolower($queries[1]['query']));
    }
}
