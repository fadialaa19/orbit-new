<?php

namespace App\Jobs;

use App\Models\ProjectApplication;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendProjectEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $applicationId, public string $subject, public string $body)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $application = ProjectApplication::find($this->applicationId);
        if (! $application?->email) {
            return;
        }
        Mail::raw($this->body, fn ($mail) => $mail->to($application->email)->subject($this->subject));
        $application->events()->create(['event' => 'email_sent', 'metadata' => ['subject' => $this->subject]]);
    }

    public function failed(?\Throwable $exception): void
    {
        ProjectApplication::find($this->applicationId)?->events()->create(['event' => 'email_failed']);
    }
}
