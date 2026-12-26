<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PDO;
use SplFileInfo;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'freelance-tracker-backup-test-'.uniqid('', true);
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_sqlite_backup_and_real_restore_recovers_mutated_data(): void
    {
        $dbPath = $this->tempDir.DIRECTORY_SEPARATOR.'live.sqlite';
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';

        $pdo = new PDO("sqlite:{$dbPath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
        $pdo->exec("INSERT INTO clients (id, name) VALUES (1, 'Al-Madar Digital')");
        $pdo = null;

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $dbPath,
        ]);

        $this->travelTo(Carbon::parse('2026-12-25 01:00:00'));

        $this->artisan('db:backup', ['--path' => $backupDir])
            ->assertSuccessful();

        $backupFile = $backupDir.DIRECTORY_SEPARATOR.'backup-2026-12-25-010000.sqlite';
        $this->assertFileExists($backupFile);
        $this->assertGreaterThan(0, File::size($backupFile));

        // Mutate the live database after the backup
        $pdo = new PDO("sqlite:{$dbPath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('DELETE FROM clients WHERE id = 1');
        $this->assertSame(0, (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn());
        $pdo = null;

        // Restore from the backup file and verify the original row is back
        $this->assertTrue(File::copy($backupFile, $dbPath));

        $pdo = new PDO("sqlite:{$dbPath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $restoredName = $pdo->query('SELECT name FROM clients WHERE id = 1')->fetchColumn();
        $pdo = null;

        $this->assertSame('Al-Madar Digital', $restoredName);
    }

    public function test_retention_policy_keeps_only_the_seven_most_recent_backups(): void
    {
        $dbPath = $this->tempDir.DIRECTORY_SEPARATOR.'live.sqlite';
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';
        File::ensureDirectoryExists($backupDir);
        File::put($dbPath, 'sqlite-dummy-content');

        // Seed 8 existing backups from Dec 17 through Dec 24
        for ($day = 17; $day <= 24; $day++) {
            File::put($backupDir.DIRECTORY_SEPARATOR."backup-2026-12-{$day}-010000.sqlite", "backup-day-{$day}");
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $dbPath,
        ]);

        $this->travelTo(Carbon::parse('2026-12-25 01:00:00'));

        $this->artisan('db:backup', ['--path' => $backupDir])
            ->expectsOutputToContain('Pruned 2 old backups.')
            ->assertSuccessful();

        $remaining = collect(File::files($backupDir))
            ->map(fn (SplFileInfo $file): string => $file->getFilename())
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            'backup-2026-12-19-010000.sqlite',
            'backup-2026-12-20-010000.sqlite',
            'backup-2026-12-21-010000.sqlite',
            'backup-2026-12-22-010000.sqlite',
            'backup-2026-12-23-010000.sqlite',
            'backup-2026-12-24-010000.sqlite',
            'backup-2026-12-25-010000.sqlite',
        ], $remaining);
    }

    public function test_mysql_backup_uses_env_password_and_writes_sql_file(): void
    {
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => '3306',
            'database.connections.mysql.database' => 'freelance_tracker',
            'database.connections.mysql.username' => 'backup_user',
            'database.connections.mysql.password' => 'super-secret-password',
            'database.connections.mysql.unix_socket' => '',
        ]);

        Process::fake([
            '*' => Process::result(output: "-- MySQL dump\nCREATE TABLE invoices (id INT);\n"),
        ]);

        $this->travelTo(Carbon::parse('2026-12-25 01:00:00'));

        $this->artisan('db:backup', ['--path' => $backupDir])
            ->assertSuccessful();

        $backupFile = $backupDir.DIRECTORY_SEPARATOR.'backup-2026-12-25-010000.sql';
        $this->assertFileExists($backupFile);
        $this->assertStringContainsString('CREATE TABLE invoices', File::get($backupFile));

        Process::assertRan(function (PendingProcess $process): bool {
            $command = is_array($process->command) ? $process->command : [$process->command];
            $joined = implode(' ', $command);

            return str_contains($joined, '--single-transaction')
                && str_contains($joined, '--routines')
                && str_contains($joined, '--triggers')
                && str_contains($joined, '--host=127.0.0.1')
                && str_contains($joined, '--port=3306')
                && str_contains($joined, '--user=backup_user')
                && in_array('freelance_tracker', $command, true)
                && ! str_contains($joined, 'super-secret-password')
                && ($process->environment['MYSQL_PWD'] ?? null) === 'super-secret-password';
        });
    }

    public function test_mysql_backup_retries_once_with_column_statistics_disabled_when_needed(): void
    {
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => '3306',
            'database.connections.mysql.database' => 'freelance_tracker',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
            'database.connections.mysql.unix_socket' => '',
        ]);

        Process::fake([
            '*' => Process::sequence()
                ->push(Process::result(
                    output: '',
                    errorOutput: "mysqldump: Couldn't execute 'SELECT COLUMN_NAME ... FROM information_schema.COLUMN_STATISTICS': Unknown table 'COLUMN_STATISTICS'",
                    exitCode: 2
                ))
                ->push(Process::result(
                    output: "-- MariaDB compatible dump\nSELECT 1;\n",
                    errorOutput: '',
                    exitCode: 0
                )),
        ]);

        $this->travelTo(Carbon::parse('2026-12-25 01:00:00'));

        $this->artisan('db:backup', ['--path' => $backupDir])
            ->assertSuccessful();

        $backupFile = $backupDir.DIRECTORY_SEPARATOR.'backup-2026-12-25-010000.sql';
        $this->assertFileExists($backupFile);
        $this->assertStringContainsString('MariaDB compatible dump', File::get($backupFile));

        Process::assertRanTimes(fn (PendingProcess $process): bool => true, 2);
        Process::assertRan(function (PendingProcess $process): bool {
            $command = is_array($process->command) ? $process->command : [$process->command];

            return in_array('--column-statistics=0', $command, true);
        });
    }

    public function test_failed_mysql_backup_returns_failure_and_preserves_existing_backups(): void
    {
        $backupDir = $this->tempDir.DIRECTORY_SEPARATOR.'backups';
        File::ensureDirectoryExists($backupDir);

        for ($day = 17; $day <= 24; $day++) {
            File::put($backupDir.DIRECTORY_SEPARATOR."backup-2026-12-{$day}-010000.sql", "existing-{$day}");
        }

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'freelance_tracker',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
            'database.connections.mysql.unix_socket' => '',
        ]);

        Process::fake([
            '*' => Process::result(
                output: '',
                errorOutput: 'mysqldump: Got error: 1045: Access denied',
                exitCode: 2
            ),
        ]);

        $this->travelTo(Carbon::parse('2026-12-25 01:00:00'));

        $this->artisan('db:backup', ['--path' => $backupDir])
            ->expectsOutputToContain('Access denied')
            ->assertFailed();

        $this->assertFileDoesNotExist($backupDir.DIRECTORY_SEPARATOR.'backup-2026-12-25-010000.sql');
        $this->assertCount(8, File::files($backupDir));
    }

    public function test_command_is_scheduled_to_run_every_night_at_01_00(): void
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);

        $matchingEvent = collect($schedule->events())->first(
            fn (Event $event): bool => str_contains((string) $event->command, 'db:backup')
        );

        $this->assertNotNull($matchingEvent);
        $this->assertSame('0 1 * * *', $matchingEvent->expression);
    }
}
