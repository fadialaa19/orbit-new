<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SupportBackup extends Command
{
    protected $signature = 'orbit:backup-support {--verify= : Verify an existing encrypted snapshot} {--retention=30 : Retention days}';

    protected $description = 'Create and verify an encrypted, consistent database snapshot for disaster recovery';

    public function handle(): int
    {
        $directory = storage_path('app/private/backups');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        try {
            if ($this->option('verify')) {
                $file = realpath($this->option('verify'));
                $root = realpath($directory);
                if (! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
                    throw new \RuntimeException('Backup must be inside the private backup directory');
                }
                $this->verify($file);
                $this->info('Encrypted snapshot integrity verified.');

                return self::SUCCESS;
            }
            $file = $directory.'/orbit-'.now()->format('Ymd-His').'-'.Str::random(8).'.enc';
            $temporary = $file.'.part';
            $output = fopen($temporary, 'xb');
            $hash = hash_init('sha256');
            $count = 0;
            try {
                DB::transaction(function () use ($output, $hash, &$count) {
                    $tables = Schema::getTableListing();
                    sort($tables);
                    $this->write($output, $hash, ['type' => 'manifest', 'version' => 1, 'created_at' => now()->toIso8601String(), 'driver' => DB::connection()->getDriverName(), 'tables' => $tables]);
                    $count++;
                    foreach ($tables as $table) {
                        $columns = Schema::getColumnListing($table);
                        if (! $columns) {
                            continue;
                        }
                        $query = DB::table($table)->orderBy($columns[0]);
                        // One repeatable-read transaction; each encrypted line has its own authenticated MAC.
                        $query->chunk(200, function ($rows) use ($output, $hash, &$count, $table) {
                            $encoded = $rows->map(fn ($row) => array_map(fn ($value) => is_string($value) ? base64_encode($value) : $value, (array) $row))->all();
                            $this->write($output, $hash, ['type' => 'rows', 'table' => $table, 'encoded_strings' => true, 'rows' => $encoded]);
                            $count++;
                        });
                    }
                });
                fwrite($output, Crypt::encryptString(json_encode(['type' => 'complete', 'records' => $count, 'sha256' => hash_final($hash)], JSON_THROW_ON_ERROR))."\n");
            } finally {
                fclose($output);
            }
            $this->verify($temporary);
            rename($temporary, $file);
            $days = max(1, min(3650, (int) $this->option('retention')));
            foreach (glob($directory.'/orbit-*.enc') as $old) {
                if (filemtime($old) < now()->subDays($days)->timestamp) {
                    unlink($old);
                }
            }
            $this->info('Encrypted snapshot created and verified: '.$file);
            $this->warn('Private object storage must also have an independently retained backup. Preserve the encryption key offline.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            if (isset($temporary) && is_file($temporary)) {
                unlink($temporary);
            }
            \Log::error('Orbit encrypted backup failed', ['exception_class' => get_class($e)]);
            $this->error('Backup failed; existing backups were retained. Check the private application log.');

            return self::FAILURE;
        }
    }

    private function write($output, $hash, array $data): void
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        hash_update($hash, $json."\n");
        if (fwrite($output, Crypt::encryptString($json)."\n") === false) {
            throw new \RuntimeException('Backup write failed');
        }
    }

    private function verify(string $file): void
    {
        $input = fopen($file, 'rb');
        if (! $input) {
            throw new \RuntimeException('Backup unavailable');
        }
        $hash = hash_init('sha256');
        $count = 0;
        $complete = false;
        try {
            while (($line = fgets($input)) !== false) {
                if ($complete) {
                    throw new \RuntimeException('Unexpected data after completion record');
                }
                $json = Crypt::decryptString(trim($line));
                $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                if (($data['type'] ?? null) === 'complete') {
                    if ($count !== $data['records'] || ! hash_equals(hash_final($hash), $data['sha256'])) {
                        throw new \RuntimeException('Snapshot checksum mismatch');
                    }
                    $complete = true;
                } else {
                    if (! $count && (($data['type'] ?? null) !== 'manifest' || ($data['version'] ?? null) !== 1)) {
                        throw new \RuntimeException('Invalid snapshot manifest');
                    } hash_update($hash, $json."\n");
                    $count++;
                }
            }
        } finally {
            fclose($input);
        }
        if (! $complete) {
            throw new \RuntimeException('Incomplete snapshot');
        }
    }
}
