<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_two_demo_freelancers_with_complete_isolated_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::query()->count());

        $omar = User::query()->where('email', 'omar@example.com')->firstOrFail();
        $sara = User::query()->where('email', 'sara@example.com')->firstOrFail();

        foreach ([$omar, $sara] as $freelancer) {
            $this->assertNotNull($freelancer->email_verified_at);
            $this->assertTrue(Hash::check('password', $freelancer->password));

            $clients = Client::query()->forUser($freelancer)->get();
            $this->assertGreaterThanOrEqual(5, $clients->count());
            $this->assertTrue($clients->contains(fn (Client $client): bool => $client->email === null));

            $projects = Project::query()->forUser($freelancer)->with('client')->get();
            $this->assertTrue($projects->contains('status', 'active'));
            $this->assertTrue($projects->contains('status', 'completed'));

            foreach ($projects as $project) {
                $this->assertNotNull($project->client);
                $this->assertSame($freelancer->id, $project->client->user_id);
            }

            $invoices = Invoice::query()->forUser($freelancer)->with('project.client')->get();

            foreach (['draft', 'pending', 'paid', 'overdue'] as $status) {
                $this->assertTrue(
                    $invoices->contains('status', $status),
                    "Expected {$freelancer->email} to have at least one {$status} invoice."
                );
            }

            foreach ($invoices as $invoice) {
                $this->assertNotNull($invoice->project);
                $this->assertNotNull($invoice->project->client);
                $this->assertSame($freelancer->id, $invoice->project->client->user_id);
            }
        }

        $this->assertSame(12, Client::query()->forUser($omar)->count());
        $this->assertSame(5, Client::query()->forUser($sara)->count());
        $this->assertTrue(
            Client::query()->forUser($omar)->get()
                ->contains(fn (Client $client): bool => str_contains((string) $client->email, '_'))
        );

        $this->assertSame(
            Project::query()->count(),
            Project::query()->forUser($omar)->count() + Project::query()->forUser($sara)->count()
        );
        $this->assertSame(
            Invoice::query()->count(),
            Invoice::query()->forUser($omar)->count() + Invoice::query()->forUser($sara)->count()
        );
    }

    public function test_database_seeder_includes_edge_cases_for_overdue_and_draft_purge_jobs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(
            Invoice::query()
                ->where('status', 'pending')
                ->whereDate('due_date', '<', now()->toDateString())
                ->exists()
        );

        $this->assertTrue(
            Invoice::query()
                ->where('status', 'pending')
                ->whereDate('due_date', '>=', now()->toDateString())
                ->exists()
        );

        $this->assertTrue(
            Invoice::query()
                ->where('status', 'draft')
                ->where('created_at', '<', now()->subDays(30))
                ->exists()
        );

        $this->assertTrue(
            Invoice::query()
                ->where('status', 'draft')
                ->where('created_at', '>', now()->subDays(30))
                ->exists()
        );
    }
}
