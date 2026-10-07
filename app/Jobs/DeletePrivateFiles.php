<?php

namespace App\Jobs;

use App\Services\PrivateSupportStorage;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeletePrivateFiles implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public array $paths)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(): void
    {
        foreach ($this->paths as $path) {
            if (PrivateSupportStorage::disk()->exists($path) && ! PrivateSupportStorage::disk()->delete($path)) {
                throw new \RuntimeException('Private file removal failed');
            }
        }
    }
}
