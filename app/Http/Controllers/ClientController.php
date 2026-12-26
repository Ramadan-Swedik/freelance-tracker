<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\User;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    /**
     * Display a paginated list of the authenticated freelancer's clients.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Client::class);

        /** @var User $user */
        $user = $request->user();
        $search = $this->textFilter($request, 'search');

        $query = Client::query()
            ->forUser($user)
            ->withCount(['projects', 'invoices']);

        if ($search !== '') {
            $query->where(
                /** @param Builder<Client> $searchQuery */
                function (Builder $searchQuery) use ($search): void {
                    LikePattern::whereContains($searchQuery, 'name', $search);
                    LikePattern::orWhereContains($searchQuery, 'email', $search);
                    LikePattern::orWhereContains($searchQuery, 'phone', $search);
                }
            );
        }

        $clients = $query
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('clients/index', [
            'clients' => $clients,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new client.
     */
    public function create(): Response
    {
        Gate::authorize('create', Client::class);

        return Inertia::render('clients/create');
    }

    /**
     * Store a newly created client for the authenticated freelancer.
     */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->clients()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client added.')]);

        return to_route('clients.index');
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit(Client $client): Response
    {
        Gate::authorize('update', $client);

        return Inertia::render('clients/edit', [
            'client' => $client,
        ]);
    }

    /**
     * Update the specified client.
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client updated.')]);

        return to_route('clients.index');
    }

    /**
     * Remove the specified client and cascade its projects and invoices.
     */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $client->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client deleted.')]);

        return to_route('clients.index');
    }
}
