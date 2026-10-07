<?php

namespace App\Jobs;

use App\Models\FundDonation;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendGuestDonationEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $donationId, public string $title)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $donation = FundDonation::with('donor')->find($this->donationId);
        if (! $donation || $donation->donor->user_id || ! $donation->donor->email) {
            return;
        }
        $url = URL::temporarySignedRoute('support.funds.guest.status', now()->addDays(7), ['reference' => $donation->reference]);
        Mail::raw($this->title."\n".$donation->reference."\n".__('Follow your contribution through this private link. It expires in seven days.')."\n".$url, fn ($mail) => $mail->to($donation->donor->email)->subject($this->title));
    }
}
