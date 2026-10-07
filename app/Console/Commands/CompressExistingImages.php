<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
/** Compatibility guard: Orbit retains the original upload bytes. */
class CompressExistingImages extends Command
{
    protected $signature = 'app:compress-existing-images {--max-width=1600} {--quality=82} {--dry-run}';
    protected $description = 'Disabled: uploads retain their original quality';
    public function handle(): int
    {
        $this->error('Image compression is disabled. Original uploads must be retained.');
        return self::FAILURE;
    }
}
