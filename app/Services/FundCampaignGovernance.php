<?php

namespace App\Services;

use App\Models\FundCampaign;
use App\Models\FundDonor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FundCampaignGovernance
{
    public static function studentOptions(array $options, User $student): array
    {
        $override = DB::table('fund_student_limit_overrides')->where('student_id', $student->id)
            ->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $override) {
            return $options;
        }
        foreach (['maximum_minor' => 'student_maximum_minor', 'max_active' => 'student_max_active', 'max_yearly' => 'student_max_yearly'] as $field => $option) {
            if ($override->$field !== null) {
                $options[$option] = (int) $override->$field;
            }
        }
        if ($override->maximum_minor !== null) {
            $options['type_limits_minor'] = [];
        }

        return $options;
    }

    public static function maximum(array $options, string $category): int
    {
        $global = (int) ($options['student_maximum_minor'] ?? 100000);

        return min($global, (int) ($options['type_limits_minor'][$category] ?? $global));
    }

    public static function risks(User $student, array $data, array $documents, int $amount, int $maximum): array
    {
        $flags = [];
        if (FundCampaign::where('student_id', $student->id)->exists()) {
            $flags[] = 'multiple_requests';
        }
        if ($amount >= (int) floor($maximum * .9)) {
            $flags[] = 'amount_near_limit';
        }
        if (User::whereKeyNot($student->id)->where('phone', $student->phone)->exists()) {
            $flags[] = 'shared_phone';
        }
        if (FundCampaign::where('student_id', $student->id)->where('status', 'rejected')->exists()) {
            $flags[] = 'previous_rejection';
        }
        if (now()->diffInHours(Carbon::parse($data['ends_at']), false) < 48) {
            $flags[] = 'short_deadline';
        }
        if (! $documents) {
            $flags[] = 'missing_supporting_documents';
        }
        $hashes = array_column($documents, 'sha256');
        if ($hashes) {
            foreach (FundCampaign::whereNotNull('private_documents')->select(['id', 'private_documents'])->lazyById() as $campaign) {
                if (array_intersect($hashes, array_column($campaign->private_documents ?? [], 'sha256'))) {
                    $flags[] = 'reused_documents';
                    break;
                }
            }
        }
        $donorIds = FundDonor::where('user_id', $student->id)->pluck('id');
        $senders = DB::table('fund_donations')->whereIn('donor_id', $donorIds)->whereNotNull('sender_account')->where('sender_account', '!=', '')->pluck('sender_account');
        if ($senders->isNotEmpty() && DB::table('fund_donations')->whereNotIn('donor_id', $donorIds)->whereIn('sender_account', $senders)->exists()) {
            $flags[] = 'shared_sender_account';
        }

        return $flags;
    }
}
