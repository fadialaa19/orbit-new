<?php

namespace App\Jobs;

use App\Models\FundDonor;
use App\Models\SupportModuleSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendGuestPledgeReminder implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $pledgeId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $pledge = DB::table('fund_pledges')->where('id', $this->pledgeId)->first();
        if (! $pledge || ! in_array($pledge->status, ['pledged', 'awaiting_payment', 'partially_paid'], true)) {
            return;
        }
        $donor = FundDonor::find($pledge->donor_id);
        if (! $donor || $donor->user_id || ! $donor->email || ! (SupportModuleSetting::options('finance')['notification_email'] ?? true)) {
            return;
        }
        Mail::raw(__('Pledge reminder')."\n".$pledge->reference."\n".__('Contact Orbit if you need to update or cancel your pledge. A pledge is counted only after its payment is verified.'), fn ($message) => $message->to($donor->email)->subject('Orbit — '.$pledge->reference));
    }
}
