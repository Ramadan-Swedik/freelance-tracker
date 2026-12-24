<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the freelancer's dashboard metrics.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $totalClients = Client::query()
            ->forUser($user)
            ->count();

        $rawOverdueSum = Invoice::query()
            ->forUser($user)
            ->where('status', 'overdue')
            ->sum('amount');

        $overdueSum = number_format((float) $rawOverdueSum, 3, '.', '');

        return Inertia::render('dashboard', [
            'totalClients' => $totalClients,
            'overdueSum' => $overdueSum,
        ]);
    }
}
