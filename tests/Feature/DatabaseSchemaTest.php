<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_client_cascades_to_its_projects_and_invoices(): void
    {
        $client = Client::factory()->create();
        $projects = Project::factory()->count(2)->for($client)->create();
        $firstInvoice = Invoice::factory()->for($projects[0])->create();
        $secondInvoice = Invoice::factory()->for($projects[1])->create();

        $client->delete();

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $this->assertDatabaseMissing('projects', ['id' => $projects[0]->id]);
        $this->assertDatabaseMissing('projects', ['id' => $projects[1]->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $firstInvoice->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $secondInvoice->id]);
    }

    public function test_deleting_a_user_cascades_to_their_clients_projects_and_invoices(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->for($project)->create();

        $user->delete();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_model_relationships_work_in_both_directions(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoices = Invoice::factory()->count(2)->for($project)->create();

        $this->assertTrue($user->clients->contains($client));
        $this->assertTrue($client->user->is($user));

        $this->assertTrue($client->projects->contains($project));
        $this->assertTrue($project->client->is($client));

        $this->assertCount(2, $project->invoices);
        $this->assertTrue($invoices[0]->project->is($project));

        $this->assertCount(2, $client->invoices);
        $this->assertSame(
            2,
            Client::query()->withCount('invoices')->findOrFail($client->id)->invoices_count
        );
    }

    public function test_invoice_casts_serialize_amount_to_three_decimals_and_due_date_to_y_m_d(): void
    {
        $invoice = Invoice::factory()->create([
            'amount' => 1250.5,
            'due_date' => '2026-12-22',
            'status' => 'pending',
        ]);

        $serialized = $invoice->fresh()->toArray();

        $this->assertSame('1250.500', $serialized['amount']);
        $this->assertSame('2026-12-22', $serialized['due_date']);
        $this->assertSame('pending', $serialized['status']);
    }

    public function test_client_email_is_unique_per_user_and_allows_multiple_nulls(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstClient = Client::factory()->for($firstUser)->create([
            'email' => 'contact@example.com',
        ]);
        $otherUsersClient = Client::factory()->for($secondUser)->create([
            'email' => 'contact@example.com',
        ]);

        $this->assertNotSame($firstClient->id, $otherUsersClient->id);

        $nullEmailFirst = Client::factory()->for($firstUser)->create(['email' => null]);
        $nullEmailSecond = Client::factory()->for($firstUser)->create(['email' => null]);

        $this->assertNotSame($nullEmailFirst->id, $nullEmailSecond->id);

        $this->expectException(QueryException::class);

        Client::factory()->for($firstUser)->create([
            'email' => 'contact@example.com',
        ]);
    }
}
