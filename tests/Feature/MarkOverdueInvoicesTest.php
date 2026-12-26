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

class MarkOverdueInvoicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_only_past_due_pending_invoices_as_overdue_across_all_freelancers(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 10:00:00'));

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstProject = Project::factory()->for(Client::factory()->for($firstUser))->create();
        $secondProject = Project::factory()->for(Client::factory()->for($secondUser))->create();

        $pastDueFirst = Invoice::factory()->pending()->for($firstProject)->create([
            'due_date' => '2026-12-22',
        ]);
        $pastDueSecond = Invoice::factory()->pending()->for($secondProject)->create([
            'due_date' => '2026-12-24',
        ]);
        $dueTodayPending = Invoice::factory()->pending()->for($firstProject)->create([
            'due_date' => '2026-12-25',
        ]);
        $futurePending = Invoice::factory()->pending()->for($firstProject)->create([
            'due_date' => '2026-12-28',
        ]);
        $pastDueDraft = Invoice::factory()->draft()->for($firstProject)->create([
            'due_date' => '2026-12-21',
        ]);
        $pastDuePaid = Invoice::factory()->paid()->for($firstProject)->create([
            'due_date' => '2026-12-21',
        ]);
        $alreadyOverdue = Invoice::factory()->overdue()->for($secondProject)->create([
            'due_date' => '2026-12-19',
        ]);

        $unchangedTimestamps = [
            'dueTodayPending' => $dueTodayPending->updated_at?->toISOString(),
            'futurePending' => $futurePending->updated_at?->toISOString(),
            'pastDueDraft' => $pastDueDraft->updated_at?->toISOString(),
            'pastDuePaid' => $pastDuePaid->updated_at?->toISOString(),
            'alreadyOverdue' => $alreadyOverdue->updated_at?->toISOString(),
        ];

        $this->travelTo(Carbon::parse('2026-12-25 00:00:00'));

        $this->artisan('invoices:mark-overdue')
            ->expectsOutput('Marked 2 overdue invoices.')
            ->assertSuccessful();

        $this->assertSame('overdue', $pastDueFirst->fresh()?->status);
        $this->assertSame('overdue', $pastDueSecond->fresh()?->status);

        $this->assertSame('pending', $dueTodayPending->fresh()?->status);
        $this->assertSame($unchangedTimestamps['dueTodayPending'], $dueTodayPending->fresh()?->updated_at?->toISOString());

        $this->assertSame('pending', $futurePending->fresh()?->status);
        $this->assertSame($unchangedTimestamps['futurePending'], $futurePending->fresh()?->updated_at?->toISOString());

        $this->assertSame('draft', $pastDueDraft->fresh()?->status);
        $this->assertSame($unchangedTimestamps['pastDueDraft'], $pastDueDraft->fresh()?->updated_at?->toISOString());

        $this->assertSame('paid', $pastDuePaid->fresh()?->status);
        $this->assertSame($unchangedTimestamps['pastDuePaid'], $pastDuePaid->fresh()?->updated_at?->toISOString());

        $this->assertSame('overdue', $alreadyOverdue->fresh()?->status);
        $this->assertSame($unchangedTimestamps['alreadyOverdue'], $alreadyOverdue->fresh()?->updated_at?->toISOString());
    }

    public function test_command_is_scheduled_to_run_every_night_at_midnight(): void
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);

        $matchingEvent = collect($schedule->events())->first(
            fn (Event $event): bool => str_contains((string) $event->command, 'invoices:mark-overdue')
        );

        $this->assertNotNull($matchingEvent);
        $this->assertSame('0 0 * * *', $matchingEvent->expression);
    }
}
