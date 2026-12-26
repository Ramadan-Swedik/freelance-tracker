<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class PurgeAbandonedDraftInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:purge-abandoned-drafts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete draft invoices that have not been updated for more than 30 days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var int $deleted */
        $deleted = Invoice::query()
            ->where('status', 'draft')
            ->where('updated_at', '<', now()->subDays(30))
            ->delete();

        $this->info("Deleted {$deleted} abandoned draft ".($deleted === 1 ? 'invoice' : 'invoices').'.');

        return self::SUCCESS;
    }
}
