<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class MarkOverdueInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:mark-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark pending invoices whose due date has passed as overdue';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updated = Invoice::query()
            ->where('status', 'pending')
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);

        $this->info("Marked {$updated} overdue ".($updated === 1 ? 'invoice' : 'invoices').'.');

        return self::SUCCESS;
    }
}
