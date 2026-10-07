<?php

namespace App\Services;

use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FundWorkflow
{
    public static function permission(User $user, string $permission): void
    {
        abort_unless($user->isAdmin() && $user->status === 'active' && ($user->isSuperAdmin() || in_array($permission, $user->permissions ?? [], true)), 403);
    }

    public static function reference(string $prefix): string
    {
        return 'ORB-'.$prefix.'-'.now()->year.'-'.strtoupper(Str::random(12));
    }

    public static function audit(string $action, string $type, int $id, ?array $before = null, ?array $after = null, ?string $reason = null, ?int $actorId = null): void
    {
        $actor = $actorId ? User::find($actorId) : auth()->user();
        DB::table('fund_audit_events')->insert(['user_id' => $actor?->id, 'actor_role' => $actor?->role, 'ip_address' => app()->runningInConsole() ? null : request()->ip(), 'metadata' => json_encode(['source' => app()->runningInConsole() ? 'console' : 'web']), 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'before' => $before ? json_encode($before) : null, 'after' => $after ? json_encode($after) : null, 'reason' => $reason, 'created_at' => now()]);
    }

    public function assertNoHold(FundDonation $donation): void
    {
        $entities = ['donation' => $donation->id, 'campaign' => $donation->campaign_id, 'account' => $donation->receiving_account_id, 'payment_method' => $donation->account->payment_method_id];
        $held = DB::table('fund_holds')->whereNull('removed_at')->where(function ($query) use ($entities) {
            foreach ($entities as $type => $id) {
                $query->orWhere(fn ($q) => $q->where('entity_type', $type)->where('entity_id', $id));
            }
        })->exists();
        if ($held) {
            throw ValidationException::withMessages(['finance' => __('يوجد تجميد مالي يمنع هذه العملية.')]);
        }
    }

    public function duplicateQuery(FundDonation $donation)
    {
        return FundDonation::whereKeyNot($donation->id)->whereNotIn('status', ['cancelled', 'rejected'])->where(function ($query) use ($donation) {
            $query->whereRaw('1 = 0');
            if (filled($donation->evidence_hash)) {
                $query->orWhere('evidence_hash', $donation->evidence_hash);
            }
            if (filled($donation->transaction_reference)) {
                $query->orWhere(fn ($q) => $q->where('receiving_account_id', $donation->receiving_account_id)->where('transaction_reference', $donation->transaction_reference));
            }
            if (filled($donation->sender_account) && $donation->transfer_date) {
                $query->orWhere(fn ($q) => $q->whereHas('account', fn ($account) => $account->where('payment_method_id', $donation->account->payment_method_id))
                    ->where('sender_account', $donation->sender_account)->where('claimed_minor', $donation->claimed_minor)
                    ->where('original_currency', $donation->original_currency)->whereDate('transfer_date', $donation->transfer_date));
            }
        });
    }

    private function post(FundDonation $donation, string $key, string $kind, int $delta, int $amount, User $actor, array $metadata = []): void
    {
        DB::table('fund_ledger_entries')->insert([
            'reference' => self::reference('LED'), 'posting_key' => $key, 'campaign_id' => $donation->campaign_id, 'donation_id' => $donation->id,
            'kind' => $kind, 'delta_minor' => $delta, 'amount_minor' => $amount, 'currency' => $donation->campaign->currency,
            'created_by' => $actor->id, 'metadata' => json_encode($metadata), 'created_at' => now(),
        ]);
    }

    private function receipt(FundDonation $donation, User $actor): int
    {
        $version = (int) DB::table('fund_receipts')->where('donation_id', $donation->id)->max('version') + 1;
        $refunds = (int) DB::table('fund_refunds')->where('donation_id', $donation->id)->sum('original_minor');

        return DB::table('fund_receipts')->insertGetId([
            'reference' => self::reference('RCP'), 'donation_id' => $donation->id, 'version' => $version, 'status' => 'valid',
            'snapshot' => json_encode([
                'donation_reference' => $donation->reference, 'donor_name' => $donation->donor->name,
                'public_donor_name' => ! $donation->donor->anonymous && ! ($donation->consent['anonymous'] ?? false) && ($donation->consent['public_name'] ?? false) ? $donation->donor->name : null,
                'campaign' => $donation->campaign->title, 'amount_minor' => (int) $donation->verified_minor - $refunds,
                'currency' => $donation->original_currency, 'payment_method' => $donation->receiving_account_snapshot['method_name'] ?? $donation->account->method->name,
                'transaction_reference' => $donation->transaction_reference, 'approved_at' => $donation->approved_at?->toIso8601String(),
            ]), 'issued_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function approve(FundDonation $donation, User $actor, string $verified, string $exchangeRate): FundDonation
    {
        return DB::transaction(function () use ($donation, $actor, $verified, $exchangeRate) {
            self::permission($actor, 'financial-support');
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            $campaign = FundCampaign::whereKey($donation->campaign_id)->lockForUpdate()->firstOrFail();
            $this->assertNoHold($donation);
            if ($donation->status === 'approved') {
                return $donation;
            }
            if (! in_array($donation->status, ['pending_review', 'under_review', 'waiting_second_approval'], true)) {
                throw ValidationException::withMessages(['finance' => __('حالة التبرع لا تسمح بالموافقة.')]);
            }
            if (! $donation->duplicate_resolved && $this->duplicateQuery($donation)->exists()) {
                throw ValidationException::withMessages(['finance' => __('راجع احتمال التكرار قبل الموافقة النهائية.')]);
            }
            $minor = FundMoney::minor($verified);
            if ($minor <= 0) {
                throw ValidationException::withMessages(['amount' => __('المبلغ المعتمد يجب أن يكون أكبر من صفر.')]);
            }
            $rate = $donation->original_currency === $campaign->currency ? 1000000 : FundMoney::rate($exchangeRate);
            $converted = FundMoney::convert($minor, $rate);
            if ($donation->matching_program_id) {
                $program = DB::table('fund_matching_programs')->where('id', $donation->matching_program_id)->lockForUpdate()->firstOrFail();
                $source = FundDonation::findOrFail($donation->matched_donation_id);
                $used = (int) FundDonation::where('matching_program_id', $program->id)->whereNotNull('approved_at')->sum('converted_minor');
                $sourceNet = (int) $source->converted_minor - (int) DB::table('fund_refunds')->where('donation_id', $source->id)->sum('campaign_minor');
                $limit = FundMoney::convert($sourceNet, (int) $program->ratio_micros);
                if (! $program->is_active || now()->lt($program->starts_at) || now()->gt($program->ends_at) || $source->matching_program_id || ! in_array($source->status, ['approved', 'partially_refunded']) || $converted > $limit || $used + $converted > $program->maximum_minor) {
                    throw ValidationException::withMessages(['finance' => __('Matching contribution exceeds the eligible program balance.')]);
                }
            }
            if ($donation->pledge_id) {
                $pledge = DB::table('fund_pledges')->where('id', $donation->pledge_id)->lockForUpdate()->firstOrFail();
                $paid = $this->pledgePaid($pledge->id);
                if (in_array($pledge->status, ['cancelled', 'expired'], true) || $paid + $converted > $pledge->amount_minor) {
                    throw ValidationException::withMessages(['finance' => __('Payment exceeds the remaining pledge.')]);
                }
            }
            $options = SupportModuleSetting::options('finance');
            $dual = ($options['dual_approval'] ?? true) && $converted > (int) ($options['approval_threshold_minor'] ?? 50000);
            if ($donation->status === 'waiting_second_approval') {
                self::permission($actor, 'finance-second-approve');
                if ((int) $donation->first_approved_by === (int) $actor->id) {
                    throw ValidationException::withMessages(['finance' => __('الموافقة الثانية تتطلب مديراً آخر.')]);
                }
                if ($minor !== (int) $donation->verified_minor || $rate !== (int) $donation->exchange_rate_micros) {
                    throw ValidationException::withMessages(['finance' => __('المبلغ وسعر الصرف يجب أن يطابقا الموافقة الأولى.')]);
                }
            } else {
                self::permission($actor, 'finance-approve');
                $donation->fill(['verified_minor' => $minor, 'exchange_rate_micros' => $rate, 'converted_minor' => $converted, 'first_approved_by' => $actor->id]);
                if ($dual) {
                    $donation->status = 'waiting_second_approval';
                    $donation->save();
                    self::audit('first_approval', 'donation', $donation->id, null, ['verified_minor' => $minor, 'converted_minor' => $converted], null, $actor->id);
                    foreach (User::admins()->where('status', 'active')->whereKeyNot($actor->id)->get() as $approver) {
                        if ($approver->isSuperAdmin() || (in_array('financial-support', $approver->permissions ?? [], true) && in_array('finance-second-approve', $approver->permissions ?? [], true))) {
                            $approver->notify(new SupportWorkflowNotification(__('Second approval required'), $donation->reference, route('admin.funds.donations.show', $donation)));
                        }
                    }

                    return $donation;
                }
            }
            if ($campaign->overflow_rule === 'stop' && $campaign->totals()['raised'] + $converted > $campaign->goal_minor) {
                throw ValidationException::withMessages(['finance' => __('المبلغ يتجاوز هدف الحملة وقاعدة الحملة تمنع ذلك.')]);
            }
            $donation->fill(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()])->save();
            $excess = max(0, $campaign->totals()['raised'] + $converted - $campaign->goal_minor);
            $this->post($donation, 'donation:'.$donation->id, 'donation', $converted, $converted, $actor);
            app(FundDistribution::class)->transferOverflow($donation, $campaign, $excess, $actor);
            DB::table('fund_campaign_milestones')->where('campaign_id', $campaign->id)->whereNull('achieved_at')->where('amount_minor', '<=', $campaign->totals()['raised'])->update(['achieved_at' => now(), 'updated_at' => now()]);
            $receipt = $this->receipt($donation, $actor);
            SupportNotices::donor($donation, __('Donation approved; receipt issued'));
            if ($donation->pledge_id) {
                DB::table('fund_pledges')->where('id', $donation->pledge_id)->update(['status' => $paid + $converted === (int) $pledge->amount_minor ? 'paid' : 'partially_paid', 'updated_at' => now()]);
            }
            self::audit('approved', 'donation', $donation->id, null, ['receipt_id' => $receipt, 'converted_minor' => $converted], null, $actor->id);

            return $donation;
        }, 3);
    }

    public function refund(FundDonation $donation, User $actor, string $amount, string $reason, string $key): void
    {
        self::permission($actor, 'finance-refund');
        DB::transaction(function () use ($donation, $actor, $amount, $reason, $key) {
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            $campaign = FundCampaign::whereKey($donation->campaign_id)->lockForUpdate()->firstOrFail();
            $this->assertNoHold($donation);
            if (DB::table('fund_refunds')->where('idempotency_key', $key)->exists()) {
                return;
            }
            if (! in_array($donation->status, ['approved', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['finance' => __('التبرع غير قابل للاسترداد في حالته الحالية.')]);
            }
            $original = FundMoney::minor($amount);
            $refunded = (int) DB::table('fund_refunds')->where('donation_id', $donation->id)->sum('original_minor');
            $convertedRefunds = (int) DB::table('fund_refunds')->where('donation_id', $donation->id)->sum('campaign_minor');
            $remaining = (int) $donation->verified_minor - $refunded;
            if ($original < 1 || $original > $remaining) {
                throw ValidationException::withMessages(['amount' => __('المبلغ يتجاوز الرصيد القابل للاسترداد.')]);
            }
            $converted = $original === $remaining ? (int) $donation->converted_minor - $convertedRefunds : FundMoney::convert($original, (int) $donation->exchange_rate_micros);
            $allocated = (int) DB::table('fund_allocations')->where('donation_id', $donation->id)->sum('amount_minor');
            if ($converted > (int) $donation->converted_minor - $convertedRefunds - $allocated || $converted > array_sum(app(FundDistribution::class)->balances($donation))) {
                throw ValidationException::withMessages(['amount' => __('المبلغ مخصص للدعم أو غير متاح للاسترداد.')]);
            }
            $refund = DB::table('fund_refunds')->insertGetId(['reference' => self::reference('REF'), 'idempotency_key' => $key, 'donation_id' => $donation->id, 'original_minor' => $original, 'campaign_minor' => $converted, 'reason' => $reason, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
            app(FundDistribution::class)->refundPostings($donation, $refund, $converted, $reason, $actor);
            $donation->update(['status' => $original === $remaining ? 'refunded' : 'partially_refunded']);
            if ($donation->pledge_id) {
                $pledge = DB::table('fund_pledges')->where('id', $donation->pledge_id)->lockForUpdate()->firstOrFail();
                $paid = $this->pledgePaid($pledge->id);
                if ($pledge->status !== 'cancelled') {
                    DB::table('fund_pledges')->where('id', $pledge->id)->update(['status' => $paid >= $pledge->amount_minor ? 'paid' : ($paid > 0 ? 'partially_paid' : 'pledged'), 'updated_at' => now()]);
                }
            }
            DB::table('fund_receipts')->where('donation_id', $donation->id)->where('status', 'valid')->update(['status' => 'voided', 'void_reason' => $reason, 'voided_at' => now(), 'updated_at' => now()]);
            if ($original < $remaining) {
                $this->receipt($donation->refresh(), $actor);
            }
            SupportNotices::donor($donation, __('Donation refunded; receipt updated'));
            self::audit('refunded', 'donation', $donation->id, null, ['refund_id' => $refund], $reason, $actor->id);
        }, 3);
    }

    private function pledgePaid(int $pledgeId): int
    {
        $donations = FundDonation::where('pledge_id', $pledgeId)->whereNotNull('approved_at');

        return (int) (clone $donations)->sum('converted_minor') - (int) DB::table('fund_refunds')->whereIn('donation_id', $donations->select('id'))->sum('campaign_minor');
    }

    public function allocate(FundDonation $donation, User $actor, string $amount, string $beneficiary, string $category, string $key, ?int $campaignId = null): void
    {
        self::permission($actor, 'finance-allocate');
        DB::transaction(function () use ($donation, $actor, $amount, $beneficiary, $category, $key, $campaignId) {
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            $campaign = FundCampaign::whereKey($campaignId ?? $donation->campaign_id)->lockForUpdate()->firstOrFail();
            $this->assertNoHold($donation);
            if (DB::table('fund_holds')->where('entity_type', 'campaign')->where('entity_id', $campaign->id)->whereNull('removed_at')->exists()) {
                throw ValidationException::withMessages(['finance' => __('يوجد تجميد مالي يمنع هذه العملية.')]);
            }
            if (DB::table('fund_allocations')->where('idempotency_key', $key)->exists()) {
                return;
            }
            if (! in_array($donation->status, ['approved', 'partially_refunded'], true)) {
                throw ValidationException::withMessages(['finance' => __('لا يمكن تخصيص تبرع غير معتمد.')]);
            }
            $minor = FundMoney::minor($amount);
            $available = (int) DB::table('fund_ledger_entries')->where('donation_id', $donation->id)->where('campaign_id', $campaign->id)->sum('delta_minor');
            if ($minor < 1 || $minor > $available || $minor > $campaign->totals()['available']) {
                throw ValidationException::withMessages(['amount' => __('المبلغ يتجاوز الرصيد المتاح.')]);
            }
            $id = DB::table('fund_allocations')->insertGetId(['reference' => self::reference('ALC'), 'idempotency_key' => $key, 'donation_id' => $donation->id, 'campaign_id' => $campaign->id, 'beneficiary' => $beneficiary, 'category' => $category, 'amount_minor' => $minor, 'status' => 'allocated', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('fund_ledger_entries')->insert(['reference' => self::reference('LED'), 'posting_key' => 'allocation:'.$id, 'campaign_id' => $campaign->id, 'donation_id' => $donation->id, 'kind' => 'allocation', 'delta_minor' => -$minor, 'amount_minor' => $minor, 'currency' => $campaign->currency, 'created_by' => $actor->id, 'metadata' => json_encode(['allocation_id' => $id]), 'created_at' => now()]);
            self::audit('allocated', 'donation', $donation->id, null, ['allocation_id' => $id, 'amount_minor' => $minor], null, $actor->id);
        }, 3);
    }
}
