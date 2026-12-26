<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->middleware('guest')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::resource('clients', ClientController::class)->except('show');
    Route::resource('projects', ProjectController::class)->except('show');
    Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->name('projects.status');
    Route::resource('invoices', InvoiceController::class)->except('show');
    Route::patch('invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])
        ->name('invoices.status');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])
        ->name('invoices.pdf');
});

require __DIR__.'/settings.php';
