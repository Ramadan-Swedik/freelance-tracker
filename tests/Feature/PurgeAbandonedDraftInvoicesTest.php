<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PurgeAbandonedDraftInvoicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_only_draft_invoices_older_than_30_days_across_all_freelancers(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstProject = Project::factory()->for(Client::factory()->for($firstUser))->create();
        $secondProject = Project::factory()->for(Client::factory()->for($secondUser))->create();

        $this->travelTo(Carbon::parse('2026-11-24 00:00:00'));

        $oldDraftFirst = Invoice::factory()->draft()->for($firstProject)->create();
        $oldDraftSecond = Invoice::factory()->draft()->for($secondProject)->create();
        $oldPending = Invoice::factory()->pending()->for($firstProject)->create();
        $oldPaid = Invoice::factory()->paid()->for($firstProject)->create();
        $oldOverdue = Invoice::factory()->overdue()->for($secondProject)->create();

        $this->travelTo(Carbon::parse('2026-11-25 00:00:00'));

        $exactlyThirtyDaysDraft = Invoice::factory()->draft()->for($firstProject)->create();

        $this->travelTo(Carbon::parse('2026-11-26 00:00:00'));

        $twentyNineDaysDraft = Invoice::factory()->draft()->for($secondProject)->create();

        $this->travelTo(Carbon::parse('2026-12-25 00:00:00'));

        $freshDraft = Invoice::factory()->draft()->for($firstProject)->create();

        $this->artisan('invoices:purge-abandoned-drafts')
            ->expectsOutput('Deleted 2 abandoned draft invoices.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('invoices', ['id' => $oldDraftFirst->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $oldDraftSecond->id]);

        $this->assertDatabaseHas('invoices', ['id' => $oldPending->id, 'status' => 'pending']);
        $this->assertDatabaseHas('invoices', ['id' => $oldPaid->id, 'status' => 'paid']);
        $this->assertDatabaseHas('invoices', ['id' => $oldOverdue->id, 'status' => 'overdue']);
        $this->assertDatabaseHas('invoices', ['id' => $exactlyThirtyDaysDraft->id, 'status' => 'draft']);
        $this->assertDatabaseHas('invoices', ['id' => $twentyNineDaysDraft->id, 'status' => 'draft']);
        $this->assertDatabaseHas('invoices', ['id' => $freshDraft->id, 'status' => 'draft']);
    }

    public function test_command_is_scheduled_to_run_every_night_at_midnight(): void
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);

        $matchingEvent = collect($schedule->events())->first(
            fn (Event $event): bool => str_contains((string) $event->command, 'invoices:purge-abandoned-drafts')
        );

        $this->assertNotNull($matchingEvent);
        $this->assertSame('0 0 * * *', $matchingEvent->expression);
    }
}
