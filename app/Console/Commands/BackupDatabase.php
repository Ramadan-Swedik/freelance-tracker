<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup
        {--path= : Custom directory to store backups}
        {--keep=7 : Number of most recent backups to retain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Back up the entire database and retain the most recent backups';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $keepOption = $this->option('keep');

        if (! is_numeric($keepOption) || (int) $keepOption < 1) {
            $this->error('The --keep option must be a positive integer.');

            return self::FAILURE;
        }

        $keep = (int) $keepOption;

        $pathOption = $this->option('path');
        $backupDirectory = is_string($pathOption) && trim($pathOption) !== ''
            ? rtrim(trim($pathOption), '/\\')
            : storage_path('app/backups');

        $connectionName = config('database.default');

        if (! is_string($connectionName) || $connectionName === '') {
            $this->error('No default database connection is configured.');

            return self::FAILURE;
        }

        $connection = config("database.connections.{$connectionName}");

        if (! is_array($connection)) {
            $this->error("Database connection [{$connectionName}] is not configured.");

            return self::FAILURE;
        }

        $driver = isset($connection['driver']) && is_string($connection['driver'])
            ? $connection['driver']
            : '';

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            $this->error("Unsupported database driver [{$driver}]. Only mysql, mariadb, and sqlite are supported.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($backupDirectory);

        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $targetPath = $this->buildBackupPath($backupDirectory, $extension);

        $succeeded = $driver === 'sqlite'
            ? $this->backupSqlite($connection, $targetPath)
            : $this->backupMysql($connection, $targetPath);

        if (! $succeeded || ! File::exists($targetPath) || File::size($targetPath) === 0) {
            if (File::exists($targetPath)) {
                File::delete($targetPath);
            }

            if ($succeeded) {
                $this->error('Database backup produced an empty file.');
            }

            return self::FAILURE;
        }

        $pruned = $this->pruneOldBackups($backupDirectory, $keep);

        $this->info("Database backup saved to {$targetPath}. Pruned {$pruned} old ".($pruned === 1 ? 'backup' : 'backups').'.');

        return self::SUCCESS;
    }

    /**
     * Copy a file-backed SQLite database to the target backup path.
     *
     * @param  array<string, mixed>  $connection
     */
    private function backupSqlite(array $connection, string $targetPath): bool
    {
        $database = isset($connection['database']) && is_string($connection['database'])
            ? $connection['database']
            : '';

        if ($database === '' || $database === ':memory:') {
            $this->error('Cannot back up an in-memory or unconfigured SQLite database.');

            return false;
        }

        if (! File::isFile($database)) {
            $this->error("SQLite database file not found at [{$database}].");

            return false;
        }

        if (! File::copy($database, $targetPath)) {
            $this->error("Failed to copy SQLite database to [{$targetPath}].");

            return false;
        }

        return true;
    }

    /**
     * Dump a MySQL or MariaDB database using mysqldump via Laravel's Process facade.
     *
     * @param  array<string, mixed>  $connection
     */
    private function backupMysql(array $connection, string $targetPath): bool
    {
        $database = isset($connection['database']) && is_string($connection['database']) ? $connection['database'] : '';
        $host = isset($connection['host']) && is_string($connection['host']) ? $connection['host'] : '127.0.0.1';
        $port = isset($connection['port']) && (is_string($connection['port']) || is_int($connection['port']))
            ? (string) $connection['port']
            : '3306';
        $username = isset($connection['username']) && is_string($connection['username']) ? $connection['username'] : '';
        $password = isset($connection['password']) && is_string($connection['password']) ? $connection['password'] : '';
        $unixSocket = isset($connection['unix_socket']) && is_string($connection['unix_socket']) ? $connection['unix_socket'] : '';

        if ($database === '') {
            $this->error('No MySQL/MariaDB database name is configured.');

            return false;
        }

        $command = [
            $this->resolveMysqldumpBinary(),
            '--single-transaction',
            '--routines',
            '--triggers',
        ];

        if ($unixSocket !== '') {
            $command[] = "--socket={$unixSocket}";
        } else {
            $command[] = "--host={$host}";
            $command[] = "--port={$port}";
        }

        if ($username !== '') {
            $command[] = "--user={$username}";
        }

        $command[] = $database;

        $env = $password !== '' ? ['MYSQL_PWD' => $password] : [];

        $result = Process::env($env)->run($command);

        if ($result->failed() && str_contains(strtoupper($result->errorOutput()), 'COLUMN_STATISTICS')) {
            array_splice($command, 1, 0, ['--column-statistics=0']);
            $result = Process::env($env)->run($command);
        }

        if ($result->failed()) {
            $errorOutput = trim($result->errorOutput());
            $this->error('Database backup failed'.($errorOutput !== '' ? ": {$errorOutput}" : '.'));

            return false;
        }

        $output = $result->output();

        if (trim($output) === '') {
            $this->error('Database backup produced empty output.');

            return false;
        }

        if (File::put($targetPath, $output) === false) {
            $this->error("Failed to write backup file to [{$targetPath}].");

            return false;
        }

        return true;
    }

    /**
     * Resolve the mysqldump binary path from env, PATH, or XAMPP fallback on Windows.
     */
    private function resolveMysqldumpBinary(): string
    {
        $configured = config('database.backup.dump_binary');

        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        $binaryName = DIRECTORY_SEPARATOR === '\\' ? 'mysqldump.exe' : 'mysqldump';
        $pathEnv = getenv('PATH');

        if (is_string($pathEnv) && $pathEnv !== '') {
            foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
                $candidate = rtrim($dir, '/\\').DIRECTORY_SEPARATOR.$binaryName;

                if (File::isFile($candidate)) {
                    return $candidate;
                }
            }
        }

        if (DIRECTORY_SEPARATOR === '\\' && File::isFile('C:\xampp\mysql\bin\mysqldump.exe')) {
            return 'C:\xampp\mysql\bin\mysqldump.exe';
        }

        return 'mysqldump';
    }

    /**
     * Build a collision-safe backup file path in the target directory.
     */
    private function buildBackupPath(string $directory, string $extension): string
    {
        $base = 'backup-'.now()->format('Y-m-d-His');
        $candidate = $directory.DIRECTORY_SEPARATOR."{$base}.{$extension}";

        if (! File::exists($candidate)) {
            return $candidate;
        }

        $suffix = 1;

        do {
            $candidate = $directory.DIRECTORY_SEPARATOR."{$base}-{$suffix}.{$extension}";
            $suffix++;
        } while (File::exists($candidate));

        return $candidate;
    }

    /**
     * Delete older backup files beyond the retention limit.
     */
    private function pruneOldBackups(string $directory, int $keep): int
    {
        /** @var list<array{path: string, stem: string, mtime: int}> $files */
        $files = [];

        foreach (File::files($directory) as $file) {
            $filename = $file->getFilename();

            if (preg_match('/^backup-.+\.(sql|sqlite)$/', $filename) === 1) {
                $files[] = [
                    'path' => $file->getPathname(),
                    'stem' => pathinfo($filename, PATHINFO_FILENAME),
                    'mtime' => $file->getMTime(),
                ];
            }
        }

        usort($files, static function (array $first, array $second): int {
            $stemComparison = strnatcmp($second['stem'], $first['stem']);

            if ($stemComparison !== 0) {
                return $stemComparison;
            }

            return $second['mtime'] <=> $first['mtime'];
        });

        $toDelete = array_slice($files, $keep);
        $pruned = 0;

        foreach ($toDelete as $file) {
            if (File::delete($file['path'])) {
                $pruned++;
            }
        }

        return $pruned;
    }
}
