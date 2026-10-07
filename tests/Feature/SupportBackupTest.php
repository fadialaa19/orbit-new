<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupportBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_encrypted_backup_rejects_truncation_and_restores_original_binary_data_into_empty_database(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $user = User::factory()->create(['name' => 'Recovery Test']);
        $binary = "\x00\xff\x80exact-original-bytes";
        DB::table('cache')->insert(['key' => 'recovery-binary', 'value' => $binary, 'expiration' => now()->addHour()->timestamp]);
        $originalStorage = $this->app->storagePath();
        $isolatedStorage = $originalStorage.'/framework/testing/support-backup-'.Str::uuid();
        $this->app->useStoragePath($isolatedStorage);
        $directory = storage_path('app/private/backups');
        $before = glob($directory.'/orbit-*.enc') ?: [];
        $file = null;
        $truncated = null;
        try {
            $this->assertSame(0, Artisan::call('orbit:backup-support'));
            $created = array_values(array_diff(glob($directory.'/orbit-*.enc') ?: [], $before));
            $this->assertCount(1, $created);
            $file = $created[0];
            $this->assertStringNotContainsString('Recovery Test', file_get_contents($file));
            $this->assertSame(0, Artisan::call('orbit:restore-support', ['file' => $file, '--validate-only' => true]));
            $this->assertSame(1, Artisan::call('orbit:restore-support', ['file' => $file, '--into-empty-database' => true]));
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Recovery Test']);
            $truncated = $directory.'/qa-truncated-'.Str::uuid().'.enc';
            $lines = file($file);
            array_pop($lines);
            file_put_contents($truncated, implode('', $lines));
            $this->assertSame(1, Artisan::call('orbit:backup-support', ['--verify' => $truncated]));
            DB::statement('PRAGMA defer_foreign_keys = ON');
            foreach (Schema::getTableListing() as $table) {
                if ($table !== 'migrations') {
                    DB::table($table)->delete();
                }
            }
            $this->assertSame(0, Artisan::call('orbit:restore-support', ['file' => $file, '--into-empty-database' => true]), Artisan::output());
            $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Recovery Test']);
            $this->assertSame($binary, DB::table('cache')->where('key', 'recovery-binary')->value('value'));
            $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        } finally {
            if ($file && is_file($file)) {
                unlink($file);
            }
            if ($truncated && is_file($truncated)) {
                unlink($truncated);
            }
            $this->app->useStoragePath($originalStorage);
            foreach ([$directory, $isolatedStorage.'/app/private', $isolatedStorage.'/app', $isolatedStorage] as $empty) {
                if (is_dir($empty)) {
                    rmdir($empty);
                }
            }
        }
    }
}
