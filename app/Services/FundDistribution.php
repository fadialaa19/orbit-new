<?php

namespace App\Services;

use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\SupportModuleSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FundDistribution
{
    public function transferOverflow(FundDonation $donation, FundCampaign $source, int $excess, User $actor): void
    {
        if ($excess <= 0 || ! in_array($source->overflow_rule, ['transfer_campaign', 'transfer_general'], true)) {
            return;
        }
        $targetId = $source->overflow_rule === 'transfer_general' ? (SupportModuleSetting::options('finance')['general_fund_campaign_id'] ?? null) : $source->overflow_campaign_id;
        $target = FundCampaign::whereKey($targetId)->lockForUpdate()->first();
        if (! $target || $target->id === $source->id || $target->currency !== $source->currency || $target->status !== 'active' || ! $target->approved_at || ($target->starts_at && $target->starts_at->isFuture()) || ($target->ends_at && $target->ends_at->isPast())) {
            throw ValidationException::withMessages(['finance' => __('Choose an approved destination campaign with the same currency.')]);
        }
        if (DB::table('fund_holds')->where('entity_type', 'campaign')->where('entity_id', $target->id)->whereNull('removed_at')->exists()) {
            throw ValidationException::withMessages(['finance' => __('يوجد تجميد مالي يمنع هذه العملية.')]);
        }
        if ($target->overflow_rule !== 'overfund' && $target->totals()['raised'] + $excess > $target->goal_minor) {
            throw ValidationException::withMessages(['finance' => __('The destination campaign cannot accept this excess amount.')]);
        }
        $key = 'overflow:'.$donation->id;
        if (DB::table('fund_campaign_transfers')->where('posting_key', $key)->exists()) {
            return;
        }
        $transfer = DB::table('fund_campaign_transfers')->insertGetId(['reference' => FundWorkflow::reference('TRF'), 'posting_key' => $key, 'donation_id' => $donation->id, 'source_campaign_id' => $source->id, 'target_campaign_id' => $target->id, 'amount_minor' => $excess, 'currency' => $source->currency, 'created_by' => $actor->id, 'created_at' => now()]);
        foreach ([[$source->id, -$excess, 'transfer_out'], [$target->id, $excess, 'transfer_in']] as [$campaignId,$delta,$kind]) {
            DB::table('fund_ledger_entries')->insert(['reference' => FundWorkflow::reference('LED'), 'posting_key' => $key.':'.$kind, 'campaign_id' => $campaignId, 'donation_id' => $donation->id, 'kind' => $kind, 'delta_minor' => $delta, 'amount_minor' => $excess, 'currency' => $source->currency, 'created_by' => $actor->id, 'metadata' => json_encode(['transfer_id' => $transfer]), 'created_at' => now()]);
        }
        FundWorkflow::audit('overflow_transferred', 'donation', $donation->id, null, ['transfer_id' => $transfer, 'amount_minor' => $excess, 'target_campaign_id' => $target->id], null, $actor->id);
    }

    public function balances(FundDonation $donation): array
    {
        return DB::table('fund_ledger_entries')->where('donation_id', $donation->id)->groupBy('campaign_id')->selectRaw('campaign_id, SUM(delta_minor) AS available')->pluck('available', 'campaign_id')->map(fn ($value) => (int) $value)->all();
    }

    public function refundPostings(FundDonation $donation, int $refundId, int $amount, string $reason, User $actor): void
    {
        $balances = $this->balances($donation);
        $campaigns = FundCampaign::whereIn('id', array_keys($balances))->orderBy('id')->lockForUpdate()->get();
        if (array_sum($balances) < $amount) {
            throw ValidationException::withMessages(['amount' => __('المبلغ مخصص للدعم أو غير متاح للاسترداد.')]);
        }
        foreach ($campaigns as $campaign) {
            $part = min($amount, max(0, $balances[$campaign->id]));
            if (! $part) {
                continue;
            }
            if (DB::table('fund_holds')->where('entity_type', 'campaign')->where('entity_id', $campaign->id)->whereNull('removed_at')->exists()) {
                throw ValidationException::withMessages(['finance' => __('يوجد تجميد مالي يمنع هذه العملية.')]);
            }
            DB::table('fund_ledger_entries')->insert(['reference' => FundWorkflow::reference('LED'), 'posting_key' => 'refund:'.$refundId.':'.$campaign->id, 'campaign_id' => $campaign->id, 'donation_id' => $donation->id, 'kind' => 'refund', 'delta_minor' => -$part, 'amount_minor' => $part, 'currency' => $campaign->currency, 'created_by' => $actor->id, 'metadata' => json_encode(['refund_id' => $refundId, 'reason' => $reason]), 'created_at' => now()]);
            $amount -= $part;
            if (! $amount) {
                break;
            }
        }
    }
}
