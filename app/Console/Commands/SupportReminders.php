<?php

namespace App\Console\Commands;

use App\Jobs\SendGuestPledgeReminder;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\ProjectApplication;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Services\SupportNotices;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SupportReminders extends Command
{
    protected $signature = 'orbit:support-reminders';

    protected $description = 'Send permission-scoped daily project and financial workflow reminders';

    public function handle(): int
    {
        $admins = User::admins()->where('status', 'active')->get();
        ProjectApplication::whereNull('archived_at')->whereNotIn('status', ['draft', 'rejected', 'merged'])->whereNotNull('follow_up_at')->where('follow_up_at', '<=', now())->chunkById(100, function ($rows) use ($admins) {
            foreach ($rows as $row) {
                foreach ($admins as $user) {
                    if (! $user->isSuperAdmin() && ! in_array('project-support', $user->permissions ?? [], true) && ! ((int) $row->assigned_to === (int) $user->id && in_array('project-review', $user->permissions ?? [], true))) {
                        continue;
                    }
                    SupportNotices::daily($user, 'project-follow-up:'.$row->id, __('Project follow-up due'), $row->reference, route('admin.projects.show', $row));
                }
            }
        });
        FundDonation::where(fn ($q) => $q->where('status', 'waiting_second_approval')->orWhere(fn ($q) => $q->whereIn('status', ['pending_review', 'under_review'])->where('created_at', '<=', now()->subHours(48))))->chunkById(100, function ($rows) use ($admins) {
            foreach ($rows as $row) {
                foreach ($admins as $user) {
                    $permission = $row->status === 'waiting_second_approval' ? 'finance-second-approve' : 'finance-review';
                    if (! $user->isSuperAdmin() && ! (in_array('financial-support', $user->permissions ?? [], true) && in_array($permission, $user->permissions ?? [], true))) {
                        continue;
                    }
                    if ($row->status === 'waiting_second_approval' && (int) $row->first_approved_by === (int) $user->id) {
                        continue;
                    }
                    SupportNotices::daily($user, 'donation-review:'.$row->id, __('Donation review due'), $row->reference, route('admin.funds.donations.show', $row));
                }
            }
        });
        foreach (DB::table('fund_pledges')->whereIn('status', ['pledged', 'awaiting_payment', 'partially_paid'])->whereNotNull('due_at')->where('due_at', '<=', today())->get() as $pledge) {
            $donor = FundDonor::find($pledge->donor_id);
            $user = $donor?->user_id ? User::find($donor->user_id) : null;
            if ($user && $user->status === 'active') {
                SupportNotices::daily($user, 'pledge:'.$pledge->id, __('Pledge reminder'), $pledge->reference, route('support.funds.portal'));
            } elseif ($donor && ! $donor->user_id && $donor->email && (SupportModuleSetting::options('finance')['notification_email'] ?? true)) {
                DB::transaction(function () use ($donor, $pledge) {
                    if (DB::table('guest_support_notice_deliveries')->insertOrIgnore(['donor_id' => $donor->id, 'notice_key' => 'pledge:'.$pledge->id, 'cycle' => today()->toDateString(), 'created_at' => now()])) {
                        SendGuestPledgeReminder::dispatch($pledge->id)->onConnection('database');
                    }
                });
            }
        }
        FundCampaign::where('type', 'student')->where('status', 'active')->whereBetween('ends_at', [now(), now()->addDays(3)])->chunkById(100, function ($campaigns) use ($admins) {
            foreach ($campaigns as $campaign) {
                foreach ($admins as $admin) {
                    if ($admin->isSuperAdmin() || (in_array('financial-support', $admin->permissions ?? [], true) && in_array('finance-student-campaigns', $admin->permissions ?? [], true))) {
                        SupportNotices::daily($admin, 'campaign-deadline:'.$campaign->id, __('Student campaign deadline approaching'), $campaign->reference, route('admin.funds.index'));
                    }
                }
                $student = User::where('status', 'active')->find($campaign->student_id);
                if ($student) {
                    SupportNotices::daily($student, 'campaign-deadline:'.$campaign->id, __('Student campaign deadline approaching'), $campaign->reference, route('dashboard.funds.index'));
                }
            }
        });
        foreach (DB::table('fund_matching_programs')->where('is_active', true)->whereBetween('ends_at', [now(), now()->addDays(3)])->get() as $program) {
            foreach ($admins as $user) {
                if ($user->isSuperAdmin() || (in_array('financial-support', $user->permissions ?? [], true) && in_array('finance-matching', $user->permissions ?? [], true))) {
                    SupportNotices::daily($user, 'matching:'.$program->id, __('Matching program ending soon'), '#'.$program->id, route('admin.funds.operations'));
                }
            }
        }
        $this->info('Support reminders processed.');

        return self::SUCCESS;
    }
}
