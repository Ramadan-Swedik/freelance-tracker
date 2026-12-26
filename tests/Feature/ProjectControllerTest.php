<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_on_all_project_routes(): void
    {
        $project = Project::factory()->create();

        $this->get(route('projects.index'))->assertRedirect(route('login'));
        $this->get(route('projects.create'))->assertRedirect(route('login'));
        $this->post(route('projects.store'), ['title' => 'Website'])->assertRedirect(route('login'));
        $this->get(route('projects.edit', $project))->assertRedirect(route('login'));
        $this->put(route('projects.update', $project), ['title' => 'Updated'])->assertRedirect(route('login'));
        $this->patch(route('projects.status', $project), ['status' => 'completed'])->assertRedirect(route('login'));
        $this->delete(route('projects.destroy', $project))->assertRedirect(route('login'));
    }

    public function test_index_returns_only_authenticated_users_projects_with_counts_clients_and_status_counts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $alphaClient = Client::factory()->for($user)->create(['name' => 'Alpha Studio']);
        $betaClient = Client::factory()->for($user)->create(['name' => 'Beta Labs']);

        $activeProject = Project::factory()->active()->for($alphaClient)->create(['title' => 'Brand Refresh']);
        $completedProject = Project::factory()->completed()->for($betaClient)->create(['title' => 'Mobile App']);
        Invoice::factory()->count(3)->for($activeProject)->create();

        $otherClient = Client::factory()->for($otherUser)->create(['name' => 'Other Client']);
        Project::factory()->active()->for($otherClient)->create(['title' => 'Other Project']);

        $this->actingAs($user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('filters.search', '')
                ->where('filters.client_id', null)
                ->where('filters.status', null)
                ->where('statusCounts.all', 2)
                ->where('statusCounts.active', 1)
                ->where('statusCounts.completed', 1)
                ->has('clients', 2)
                ->where('clients.0.id', $alphaClient->id)
                ->where('clients.1.id', $betaClient->id)
                ->has('projects.data', 2)
                ->where('projects.data.0.id', $completedProject->id)
                ->where('projects.data.0.client.id', $betaClient->id)
                ->where('projects.data.0.client.name', 'Beta Labs')
                ->where('projects.data.0.invoices_count', 0)
                ->where('projects.data.1.id', $activeProject->id)
                ->where('projects.data.1.invoices_count', 3)
            );
    }

    public function test_index_filters_by_search_client_and_status_without_leaking_other_users_projects(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstClient = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);
        $secondClient = Client::factory()->for($user)->create(['name' => 'Noor_Studio']);

        $activeForFirst = Project::factory()->active()->for($firstClient)->create(['title' => 'Portal Redesign']);
        $completedForFirst = Project::factory()->completed()->for($firstClient)->create(['title' => 'Annual Audit']);
        $activeForSecond = Project::factory()->active()->for($secondClient)->create(['title' => 'Booking Site']);

        $otherClient = Client::factory()->for($otherUser)->create(['name' => 'Noor_Studio']);
        Project::factory()->active()->for($otherClient)->create(['title' => 'Portal Redesign']);

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => 'Portal']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('filters.search', 'Portal')
                ->where('statusCounts.all', 1)
                ->where('statusCounts.active', 1)
                ->where('statusCounts.completed', 0)
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $activeForFirst->id)
            );

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => 'Noor_Studio']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('filters.search', 'Noor_Studio')
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $activeForSecond->id)
            );

        $this->actingAs($user)
            ->get(route('projects.index', ['client_id' => $firstClient->id, 'status' => 'completed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->where('filters.client_id', $firstClient->id)
                ->where('filters.status', 'completed')
                ->where('statusCounts.all', 2)
                ->where('statusCounts.active', 1)
                ->where('statusCounts.completed', 1)
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $completedForFirst->id)
            );
    }

    public function test_create_and_store_work_and_reject_missing_or_foreign_client_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownClient = Client::factory()->for($user)->create(['name' => 'Own Client']);
        $foreignClient = Client::factory()->for($otherUser)->create(['name' => 'Foreign Client']);

        $this->actingAs($user)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/create')
                ->has('clients', 1)
                ->where('clients.0.id', $ownClient->id)
                ->where('clients.0.name', 'Own Client')
            );

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'client_id' => $ownClient->id,
                'title' => 'New Storefront',
                'description' => 'Custom e-commerce storefront.',
                'status' => 'active',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'client_id' => $ownClient->id,
            'title' => 'New Storefront',
            'description' => 'Custom e-commerce storefront.',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'client_id' => '',
                'title' => '',
                'status' => 'invalid',
            ])
            ->assertSessionHasErrors([
                'client_id' => 'Choose a client.',
                'title',
                'status',
            ]);

        $this->actingAs($user)
            ->post(route('projects.store'), [
                'client_id' => $foreignClient->id,
                'title' => 'Unauthorized Project',
                'description' => '',
                'status' => 'active',
            ])
            ->assertSessionHasErrors([
                'client_id' => 'Choose a client.',
            ]);

        $this->assertDatabaseMissing('projects', [
            'title' => 'Unauthorized Project',
        ]);
    }

    public function test_edit_and_update_work_and_reject_foreign_client_id_and_foreign_project(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstClient = Client::factory()->for($user)->create(['name' => 'First Client']);
        $secondClient = Client::factory()->for($user)->create(['name' => 'Second Client']);
        $foreignClient = Client::factory()->for($otherUser)->create(['name' => 'Foreign Client']);

        $project = Project::factory()->active()->for($firstClient)->create([
            'title' => 'Initial Title',
            'description' => 'Initial description',
        ]);

        $this->actingAs($user)
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/edit')
                ->where('project.id', $project->id)
                ->where('project.title', 'Initial Title')
                ->has('clients', 2)
            );

        $this->actingAs($user)
            ->put(route('projects.update', $project), [
                'client_id' => $secondClient->id,
                'title' => 'Updated Title',
                'description' => '',
                'status' => 'completed',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'client_id' => $secondClient->id,
            'title' => 'Updated Title',
            'description' => null,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->put(route('projects.update', $project), [
                'client_id' => $foreignClient->id,
                'title' => 'Switched Owner Attempt',
                'status' => 'active',
            ])
            ->assertSessionHasErrors([
                'client_id' => 'Choose a client.',
            ]);

        $this->actingAs($otherUser)
            ->get(route('projects.edit', $project))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('projects.update', $project), [
                'client_id' => $foreignClient->id,
                'title' => 'Hijacked Title',
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_status_toggle_updates_status_and_blocks_other_freelancers(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->active()->for($client)->create();

        $this->actingAs($user)
            ->from(route('projects.index', ['status' => 'active']))
            ->patch(route('projects.status', $project), ['status' => 'completed'])
            ->assertRedirect(route('projects.index', ['status' => 'active']));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->from(route('projects.index'))
            ->patch(route('projects.status', $project), ['status' => 'active'])
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'active',
        ]);

        $this->actingAs($otherUser)
            ->patch(route('projects.status', $project), ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_destroy_deletes_project_and_cascades_invoices_and_blocks_other_freelancers(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $client = Client::factory()->for($user)->create();
        $project = Project::factory()->for($client)->create();
        $invoice = Invoice::factory()->for($project)->create();

        $this->actingAs($otherUser)
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', ['id' => $project->id]);

        $this->actingAs($user)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_search_escapes_sql_like_wildcards_literally(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Al-Madar Digital']);

        Project::factory()->for($client)->create(['title' => 'Corporate Website Redesign']);

        // No project or client contains literal % or _ yet
        $this->actingAs($user)
            ->get(route('projects.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->has('projects.data', 0)
            );

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->has('projects.data', 0)
            );

        $percentProject = Project::factory()->for($client)->create(['title' => '50% Deposit Milestone']);
        $underscoreProject = Project::factory()->for($client)->create(['title' => 'phase_1 Launch']);

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $percentProject->id)
            );

        $this->actingAs($user)
            ->get(route('projects.index', ['search' => '_']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $underscoreProject->id)
            );

        // Normal substring search still works
        $this->actingAs($user)
            ->get(route('projects.index', ['search' => 'Redesign']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('projects/index')
                ->has('projects.data', 1)
                ->where('projects.data.0.title', 'Corporate Website Redesign')
            );
    }
}
