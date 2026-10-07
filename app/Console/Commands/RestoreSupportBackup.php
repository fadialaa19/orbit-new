<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestoreSupportBackup extends Command
{
    protected $signature = 'orbit:restore-support {file} {--validate-only : Validate schema and authentication without writing} {--into-empty-database : Explicitly authorize importing into an empty recovery database}';

    protected $description = 'Validate or restore an authenticated Orbit database snapshot into an empty recovery database';

    public function handle(): int
    {
        try {
            $file = realpath($this->argument('file'));
            if (! $file) {
                throw new \RuntimeException('Backup not found');
            }
            if ($this->call('orbit:backup-support', ['--verify' => $file]) !== self::SUCCESS) {
                return self::FAILURE;
            }
            $input = fopen($file, 'rb');
            $manifest = json_decode(Crypt::decryptString(trim(fgets($input))), true, 512, JSON_THROW_ON_ERROR);
            fclose($input);
            $tables = $manifest['tables'];
            $actual = Schema::getTableListing();
            sort($actual);
            if ($tables !== $actual) {
                throw new \RuntimeException('Recovery schema differs. Use the same application version and migrations.');
            }
            if (! in_array(DB::connection()->getDriverName(), ['sqlite', 'mysql'], true)) {
                throw new \RuntimeException('This restore supports SQLite and MySQL recovery databases.');
            }
            $this->eachRecord($file, function ($data) {
                if (($data['type'] ?? null) !== 'rows') {
                    return;
                }
                $columns = Schema::getColumnListing($data['table']);
                foreach ($data['rows'] as $row) {
                    if (array_diff(array_keys($row), $columns)) {
                        throw new \RuntimeException('Recovery table columns differ.');
                    }
                }
            });
            if ($this->option('validate-only')) {
                $this->info('Snapshot authentication and recovery schema verified; no data changed.');

                return self::SUCCESS;
            }
            if (! $this->option('into-empty-database')) {
                throw new \RuntimeException('Use --validate-only, or explicitly authorize --into-empty-database on a separate recovery database.');
            }
            foreach ($tables as $table) {
                if ($table !== 'migrations' && DB::table($table)->exists()) {
                    throw new \RuntimeException('Recovery database is not empty; existing records will never be overwritten.');
                }
            }
            Schema::disableForeignKeyConstraints();
            try {
                DB::transaction(function () use ($file) {
                    $this->eachRecord($file, function ($data) {
                        if (($data['type'] ?? null) === 'rows' && $data['table'] !== 'migrations' && $data['rows']) {
                            $rows = array_map(fn ($row) => array_map(function ($value) use ($data) {
                                if (! is_string($value) || ! ($data['encoded_strings'] ?? false)) {
                                    return $value;
                                }
                                $decoded = base64_decode($value, true);
                                if ($decoded === false) {
                                    throw new \RuntimeException('Invalid encoded database value');
                                }

return $decoded;
                            }, $row), $data['rows']);
                            DB::table($data['table'])->insert($rows);
                        }
                    });
                    if (DB::connection()->getDriverName() === 'sqlite' && DB::select('PRAGMA foreign_key_check')) {
                        throw new \RuntimeException('Restored foreign keys are inconsistent.');
                    }
                });
            } finally {
                Schema::enableForeignKeyConstraints();
            }
            $this->info('Snapshot restored into the empty recovery database. Restore the private object storage backup before serving traffic.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function eachRecord(string $file, callable $callback): void
    {
        $input = fopen($file, 'rb');
        try {
            while (($line = fgets($input)) !== false) {
                $callback(json_decode(Crypt::decryptString(trim($line)), true, 512, JSON_THROW_ON_ERROR));
            }
        } finally {
            fclose($input);
        }
    }
}
