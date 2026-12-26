<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_on_client_routes(): void
    {
        $client = Client::factory()->create();

        $this->get(route('clients.index'))->assertRedirect(route('login'));
        $this->get(route('clients.create'))->assertRedirect(route('login'));
        $this->post(route('clients.store'), ['name' => 'Acme'])->assertRedirect(route('login'));
        $this->get(route('clients.edit', $client))->assertRedirect(route('login'));
        $this->put(route('clients.update', $client), ['name' => 'Updated'])->assertRedirect(route('login'));
        $this->delete(route('clients.destroy', $client))->assertRedirect(route('login'));
    }

    public function test_index_returns_only_authenticated_users_clients_with_counts_and_without_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $projects = Project::factory()->count(2)->for($client)->create();
        Invoice::factory()->count(2)->for($projects[0])->create();
        Invoice::factory()->count(1)->for($projects[1])->create();

        Client::factory()->for($otherUser)->create(['name' => 'Other Freelancer Client']);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('filters.search', '')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $client->id)
                ->where('clients.data.0.name', 'Al-Madar Digital')
                ->where('clients.data.0.projects_count', 2)
                ->where('clients.data.0.invoices_count', 3)
                ->missing('clients.data.0.user_id')
            );
    }

    public function test_index_filters_by_name_email_and_phone_without_leaking_other_users_clients(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $byName = Client::factory()->for($user)->create([
            'name' => 'Noor Studios',
            'email' => 'hello@noor.ly',
            'phone' => '0911111111',
        ]);
        $byEmail = Client::factory()->for($user)->create([
            'name' => 'Atlas Group',
            'email' => 'billing@atlas-tech.ly',
            'phone' => '0922222222',
        ]);
        $byPhone = Client::factory()->for($user)->create([
            'name' => 'Cedar Labs',
            'email' => 'info@cedar.ly',
            'phone' => '0945556789',
        ]);

        Client::factory()->for($otherUser)->create([
            'name' => 'Noor Studios',
            'email' => 'billing@atlas-tech.ly',
            'phone' => '0945556789',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => 'Noor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('filters.search', 'Noor')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $byName->id)
            );

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => 'atlas-tech.ly']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('filters.search', 'atlas-tech.ly')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $byEmail->id)
            );

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => '5556789']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('filters.search', '5556789')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $byPhone->id)
            );
    }

    public function test_index_search_matches_client_email_containing_an_underscore(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $matchingClient = Client::factory()->for($user)->create([
            'name' => 'Underscore Client',
            'email' => 'under_score@example.com',
        ]);
        Client::factory()->for($user)->create([
            'name' => 'Other Client',
            'email' => 'regular@example.com',
        ]);
        Client::factory()->for($otherUser)->create([
            'name' => 'Another Freelancer Client',
            'email' => 'under_score@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => 'under_score@example.com']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('filters.search', 'under_score@example.com')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $matchingClient->id)
            );
    }

    public function test_create_and_store_work_with_full_and_nullable_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('clients.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/create')
            );

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Libya Cloud',
                'email' => 'team@libyacloud.ly',
                'phone' => '0912345678',
                'company' => 'Libya Cloud LLC',
            ])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'name' => 'Libya Cloud',
            'email' => 'team@libyacloud.ly',
            'phone' => '0912345678',
            'company' => 'Libya Cloud LLC',
        ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Solo Client',
                'email' => '',
                'phone' => '',
                'company' => '',
            ])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'name' => 'Solo Client',
            'email' => null,
            'phone' => null,
            'company' => null,
        ]);
    }

    public function test_store_validation_handles_missing_name_invalid_email_and_per_user_unique_email(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Client::factory()->for($user)->create(['email' => 'taken@example.com']);
        Client::factory()->for($user)->create(['email' => null]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => '',
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors(['name', 'email']);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Duplicate Email Client',
                'email' => 'taken@example.com',
            ])
            ->assertSessionHasErrors([
                'email' => 'You already have a client with this email.',
            ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Second Null Email Client',
                'email' => '',
            ])
            ->assertRedirect(route('clients.index'));

        $this->actingAs($otherUser)
            ->post(route('clients.store'), [
                'name' => 'Same Email Different Freelancer',
                'email' => 'taken@example.com',
            ])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'user_id' => $otherUser->id,
            'email' => 'taken@example.com',
        ]);
    }

    public function test_edit_and_update_work_and_enforce_per_user_unique_email(): void
    {
        $user = User::factory()->create();

        $client = Client::factory()->for($user)->create([
            'name' => 'Old Name',
            'email' => 'keep@example.com',
            'phone' => '0910000000',
            'company' => 'Old Co',
        ]);
        Client::factory()->for($user)->create([
            'email' => 'other@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('clients.edit', $client))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/edit')
                ->where('client.id', $client->id)
                ->where('client.name', 'Old Name')
                ->missing('client.user_id')
            );

        $this->actingAs($user)
            ->put(route('clients.update', $client), [
                'name' => 'New Name',
                'email' => 'keep@example.com',
                'phone' => '0920000000',
                'company' => 'New Co',
            ])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'New Name',
            'email' => 'keep@example.com',
            'phone' => '0920000000',
            'company' => 'New Co',
        ]);

        $this->actingAs($user)
            ->put(route('clients.update', $client), [
                'name' => 'New Name',
                'email' => 'other@example.com',
            ])
            ->assertSessionHasErrors([
                'email' => 'You already have a client with this email.',
            ]);
    }

    public function test_destroy_deletes_client_and_cascades_projects_and_invoices(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->for($project)->create();

        $this->actingAs($user)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_other_freelancer_receives_403_on_edit_update_and_destroy(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $client = Client::factory()->for($owner)->create();

        $this->actingAs($otherUser)
            ->get(route('clients.edit', $client))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('clients.update', $client), [
                'name' => 'Hijacked Name',
            ])
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->delete(route('clients.destroy', $client))
            ->assertForbidden();

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => $client->name,
        ]);
    }

    public function test_search_escapes_sql_like_wildcards_literally(): void
    {
        $user = User::factory()->create();

        Client::factory()->for($user)->create([
            'name' => 'Al-Madar Digital',
            'email' => 'contact@almadar.ly',
            'phone' => '0911111111',
        ]);

        // No client contains literal % or _ yet
        $this->actingAs($user)
            ->get(route('clients.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 0)
            );

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 0)
            );

        $percentClient = Client::factory()->for($user)->create([
            'name' => '100% Creative Studio',
            'email' => 'hello@creative.ly',
            'phone' => '0922222222',
        ]);
        $underscoreClient = Client::factory()->for($user)->create([
            'name' => 'Studio North',
            'email' => 'billing_team@north.ly',
            'phone' => '0933333333',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $percentClient->id)
            );

        $this->actingAs($user)
            ->get(route('clients.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $underscoreClient->id)
            );

        $underscoreEmailClient = Client::factory()->for($user)->create([
            'name' => 'Underscore Email Client',
            'email' => 'contact_ly@example.com',
            'phone' => '0944444444',
        ]);
        Client::factory()->for($user)->create([
            'name' => 'Decoy Email Client',
            'email' => 'contactxly@example.com',
            'phone' => '0955555555',
        ]);

        // Underscore matches literally and does not act as a single-character wildcard
        $this->actingAs($user)
            ->get(route('clients.index', ['search' => 'contact_ly']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 1)
                ->where('clients.data.0.id', $underscoreEmailClient->id)
            );

        // Normal substring search still works
        $this->actingAs($user)
            ->get(route('clients.index', ['search' => 'Madar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->has('clients.data', 1)
                ->where('clients.data.0.name', 'Al-Madar Digital')
            );
    }
}
