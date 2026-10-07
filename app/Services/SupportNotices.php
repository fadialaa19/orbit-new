<?php

namespace App\Services;

use App\Jobs\SendGuestDonationEmail;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use Illuminate\Support\Facades\DB;

class SupportNotices
{
    public static function studentCampaign(FundCampaign $campaign, string $title): void
    {
        $user = $campaign->student_id ? User::find($campaign->student_id) : null;
        if ($user && $user->status === 'active') {
            $user->notify(new SupportWorkflowNotification($title, $campaign->reference, route('dashboard.funds.index')));
        }
    }

    public static function donor(FundDonation $donation, string $title): void
    {
        $user = $donation->donor->user_id ? User::find($donation->donor->user_id) : null;
        if ($user && $user->status === 'active') {
            $user->notify(new SupportWorkflowNotification($title, $donation->reference, route('support.funds.portal')));
        } elseif (! $donation->donor->user_id && $donation->donor->email && (SupportModuleSetting::options('finance')['notification_email'] ?? true)) {
            SendGuestDonationEmail::dispatch($donation->id, $title)->onConnection('database');
        }
    }

    public static function managers(string $permission, string $title, string $reference, string $url): void
    {
        foreach (User::admins()->where('status', 'active')->get() as $user) {
            if (str_starts_with($permission, 'finance-') && ! $user->isSuperAdmin() && ! in_array('financial-support', $user->permissions ?? [], true)) {
                continue;
            }
            if ($user->isSuperAdmin() || in_array($permission, $user->permissions ?? [], true)) {
                $user->notify(new SupportWorkflowNotification($title, $reference, $url));
            }
        }
    }

    public static function daily(User $user, string $key, string $title, string $body, string $url): void
    {
        DB::transaction(function () use ($user, $key, $title, $body, $url) {
            if (! DB::table('support_notice_deliveries')->insertOrIgnore(['user_id' => $user->id, 'notice_key' => $key, 'cycle' => today()->toDateString(), 'created_at' => now()])) {
                return;
            }
            $user->notify(new SupportWorkflowNotification($title, $body, $url));
        });
    }
}
