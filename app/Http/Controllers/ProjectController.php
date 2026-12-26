<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Requests\UpdateProjectStatusRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Display a paginated list of the authenticated freelancer's projects.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();
        $search = $this->textFilter($request, 'search');

        $clientIdParam = $request->query('client_id');
        $clientId = is_numeric($clientIdParam) && (int) $clientIdParam > 0 ? (int) $clientIdParam : null;

        $statusParam = $this->textFilter($request, 'status');
        $status = in_array($statusParam, ['active', 'completed'], true) ? $statusParam : null;

        $baseQuery = Project::query()->forUser($user);

        if ($clientId !== null) {
            $baseQuery->where('projects.client_id', $clientId);
        }

        if ($search !== '') {
            $baseQuery->where(
                /** @param Builder<Project> $searchQuery */
                function (Builder $searchQuery) use ($search): void {
                    LikePattern::whereContains($searchQuery, 'projects.title', $search);
                    $searchQuery->orWhereHas(
                        'client',
                        /** @param Builder<Client> $clientQuery */
                        function (Builder $clientQuery) use ($search): void {
                            LikePattern::whereContains($clientQuery, 'name', $search);
                        }
                    );
                }
            );
        }

        $countsByStatus = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $activeCount = isset($countsByStatus['active']) ? (int) $countsByStatus['active'] : 0;
        $completedCount = isset($countsByStatus['completed']) ? (int) $countsByStatus['completed'] : 0;

        $projectsQuery = (clone $baseQuery)
            ->with('client:id,name')
            ->withCount('invoices');

        if ($status !== null) {
            $projectsQuery->where('projects.status', $status);
        }

        $projects = $projectsQuery
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'filters' => [
                'search' => $search,
                'client_id' => $clientId,
                'status' => $status,
            ],
            'statusCounts' => [
                'all' => $activeCount + $completedCount,
                'active' => $activeCount,
                'completed' => $completedCount,
            ],
            'clients' => $this->clientOptionsFor($user),
        ]);
    }

    /**
     * Show the form for creating a new project.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Project::class);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('projects/create', [
            'clients' => $this->clientOptionsFor($user),
        ]);
    }

    /**
     * Store a newly created project for the authenticated freelancer.
     */
    public function store(StoreProjectRequest $request): RedirectResponse
    {
        Project::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project added.')]);

        return to_route('projects.index');
    }

    /**
     * Show the form for editing the specified project.
     */
    public function edit(Request $request, Project $project): Response
    {
        Gate::authorize('update', $project);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('projects/edit', [
            'project' => $project,
            'clients' => $this->clientOptionsFor($user),
        ]);
    }

    /**
     * Update the specified project.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project updated.')]);

        return to_route('projects.index');
    }

    /**
     * Update only the status of the specified project.
     */
    public function updateStatus(UpdateProjectStatusRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project status updated.')]);

        return back();
    }

    /**
     * Remove the specified project and cascade its invoices.
     */
    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project deleted.')]);

        return to_route('projects.index');
    }

    /**
     * Get the freelancer's clients ordered by name for select pickers and filters.
     *
     * @return Collection<int, Client>
     */
    private function clientOptionsFor(User $user): Collection
    {
        return Client::query()
            ->forUser($user)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
