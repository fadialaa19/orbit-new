<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\FundPaymentMethod;
use App\Models\FundReceivingAccount;
use App\Services\FinanceSecurity;
use App\Services\FundMoney;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use App\Services\SpreadsheetExport;
use App\Services\SupportNotices;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminFundOperationsController extends Controller
{
    private function authorize(Request $request, string $permission): void
    {
        FundWorkflow::permission($request->user(), $permission);
        FinanceSecurity::confirm($request);
    }

    public function index()
    {
        $allocations = DB::table('fund_allocations')->join('fund_campaigns', 'fund_campaigns.id', '=', 'fund_allocations.campaign_id')->select('fund_allocations.*', 'fund_campaigns.currency')->latest('fund_allocations.id')->limit(100)->get();
        $impact = DB::table('fund_impact_records')->latest('id')->limit(100)->get();
        $reconciliations = DB::table('fund_reconciliations')->latest('id')->limit(50)->get();
        $pledges = DB::table('fund_pledges')->latest('id')->limit(100)->get();
        $matching = DB::table('fund_matching_programs')->latest('id')->limit(100)->get();
        $campaigns = FundCampaign::orderBy('title')->get(['id', 'title', 'currency']);
        $donors = FundDonor::orderBy('name')->limit(200)->get();
        $accounts = FundReceivingAccount::with('method')->get();
        $alerts = ['pending' => FundDonation::where('status', 'pending_review')->count(), 'second' => FundDonation::where('status', 'waiting_second_approval')->count(), 'overdue' => DB::table('fund_pledges')->whereIn('status', ['pledged', 'awaiting_payment', 'partially_paid'])->where('due_at', '<', today())->count(), 'differences' => DB::table('fund_reconciliations')->where('difference_minor', '!=', 0)->count()];
        $alerts['reviews_over_48h'] = FundDonation::whereIn('status', ['pending_review', 'under_review'])->where('created_at', '<', now()->subHours(48))->count();
        $alerts['missing_receipts'] = FundDonation::whereIn('status', ['approved', 'partially_refunded'])->whereNotIn('id', DB::table('fund_receipts')->where('status', 'valid')->select('donation_id'))->count();
        $alerts['campaign_deadlines'] = FundCampaign::where('type', 'student')->where('status', 'active')->whereBetween('ends_at', [now(), now()->addDays(3)])->count();
        $alerts['matching_ending'] = DB::table('fund_matching_programs')->where('is_active', true)->whereBetween('ends_at', [now(), now()->addDays(3)])->count();
        $alerts['duplicate_transactions'] = FundDonation::where('duplicate_resolved', false)->whereIn('status', ['pending_review', 'under_review', 'waiting_second_approval'])->whereExists(function ($q) {
            $q->selectRaw('1')->from('fund_donations as other')->whereColumn('other.id', '!=', 'fund_donations.id')->whereNotIn('other.status', ['rejected', 'cancelled'])->where(function ($q) {
                $q->where(fn ($q) => $q->whereNotNull('fund_donations.evidence_hash')->where('fund_donations.evidence_hash', '!=', '')->whereColumn('other.evidence_hash', 'fund_donations.evidence_hash'))
                    ->orWhere(fn ($q) => $q->where('fund_donations.transaction_reference', '!=', '')->whereColumn('other.receiving_account_id', 'fund_donations.receiving_account_id')->whereColumn('other.transaction_reference', 'fund_donations.transaction_reference'))
                    ->orWhere(fn ($q) => $q->whereNotNull('fund_donations.sender_account')->where('fund_donations.sender_account', '!=', '')->whereColumn('other.sender_account', 'fund_donations.sender_account')->whereColumn('other.claimed_minor', 'fund_donations.claimed_minor')->whereColumn('other.original_currency', 'fund_donations.original_currency')->whereColumn('other.transfer_date', 'fund_donations.transfer_date')->whereExists(fn ($method) => $method->selectRaw('1')->from('fund_receiving_accounts as origin_account')->join('fund_receiving_accounts as other_account', 'origin_account.payment_method_id', '=', 'other_account.payment_method_id')->whereColumn('origin_account.id', 'fund_donations.receiving_account_id')->whereColumn('other_account.id', 'other.receiving_account_id')));
            });
        })->count();
        $alerts['matching_near_limit'] = DB::table('fund_matching_programs')->where('is_active', true)->whereRaw('(SELECT COALESCE(SUM(converted_minor),0) FROM fund_donations WHERE matching_program_id = fund_matching_programs.id AND approved_at IS NOT NULL) >= maximum_minor * 0.9')->count();
        $alerts['disabled_payment_methods'] = FundPaymentMethod::where('is_active', false)->count();
        $recent = FundDonation::where('created_at', '>=', now()->subHour())->count();
        $prior = FundDonation::whereBetween('created_at', [now()->subDay(), now()->subHour()])->count() / 23;
        $alerts['submission_spike'] = $recent >= max(20, $prior * 5) ? 1 : 0;
        $backups = glob(storage_path('app/private/backups/orbit-*.enc')) ?: [];
        $backupTimestamp = $backups ? max(array_map('filemtime', $backups)) : null;
        $alerts['backup_overdue'] = ! $backupTimestamp || $backupTimestamp < now()->subHours(26)->timestamp ? 1 : 0;
        $backupLastAt = $backupTimestamp ? Carbon::createFromTimestamp($backupTimestamp)->format('Y-m-d H:i') : null;

        return view('support.finance.operations', compact('allocations', 'impact', 'reconciliations', 'pledges', 'matching', 'campaigns', 'donors', 'accounts', 'alerts', 'backupLastAt'));
    }

    public function spend(Request $request, int $allocation, FundWorkflow $workflow)
    {
        $this->authorize($request, 'finance-spend');
        $data = $request->validate(['amount' => 'required|string', 'paid_at' => 'required|date|before_or_equal:today', 'payment_reference' => 'required|string|max:255', 'notes' => 'nullable|string|max:2000', 'evidence' => 'required|file|mimes:pdf,jpg,jpeg,png,webp', 'idempotency_key' => 'required|uuid']);
        $path = null;
        try {
            DB::transaction(function () use ($request, $allocation, $data, $workflow, &$path) {
                $row = DB::table('fund_allocations')->where('id', $allocation)->firstOrFail();
                $donation = FundDonation::whereKey($row->donation_id)->lockForUpdate()->firstOrFail();
                $row = DB::table('fund_allocations')->where('id', $allocation)->lockForUpdate()->firstOrFail();
                $workflow->assertNoHold($donation);
                if (DB::table('fund_holds')->where('entity_type', 'campaign')->where('entity_id', $row->campaign_id)->whereNull('removed_at')->exists()) {
                    throw ValidationException::withMessages(['finance' => __('يوجد تجميد مالي يمنع هذه العملية.')]);
                }
                if (DB::table('fund_disbursements')->where('idempotency_key', $data['idempotency_key'])->exists()) {
                    return;
                }
                $minor = FundMoney::minor($data['amount']);
                if ($minor < 1 || $minor > $row->amount_minor - $row->spent_minor) {
                    throw ValidationException::withMessages(['amount' => __('Amount exceeds unspent allocation.')]);
                }
                $path = PrivateSupportStorage::disk()->putFile('private/fund-disbursements', $request->file('evidence'));
                if (! $path) {
                    throw new \RuntimeException('Evidence storage failed');
                }
                DB::table('fund_disbursements')->insert(['reference' => FundWorkflow::reference('PAY'), 'idempotency_key' => $data['idempotency_key'], 'allocation_id' => $row->id, 'amount_minor' => $minor, 'paid_at' => $data['paid_at'], 'payment_reference' => $data['payment_reference'], 'evidence_path' => $path, 'notes' => $data['notes'] ?? null, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
                DB::table('fund_allocations')->where('id', $row->id)->update(['spent_minor' => $row->spent_minor + $minor, 'status' => $row->spent_minor + $minor === (int) $row->amount_minor ? 'spent' : 'partially_spent', 'updated_at' => now()]);
                FundWorkflow::audit('spent', 'allocation', $row->id, ['spent_minor' => $row->spent_minor], ['spent_minor' => $row->spent_minor + $minor], $data['payment_reference']);
            });
        } catch (\Throwable $e) {
            if ($path) {
                PrivateSupportStorage::disk()->delete($path);
            } throw $e;
        }

        return back()->with('success', __('Payment recorded'));
    }

    public function impact(Request $request, int $allocation)
    {
        $this->authorize($request, 'finance-impact');
        DB::table('fund_allocations')->where('id', $allocation)->firstOrFail();
        $data = $request->validate(['summary' => 'required|string|max:5000', 'public_summary' => 'nullable|string|max:3000', 'evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp']);
        $path = $request->hasFile('evidence') ? PrivateSupportStorage::disk()->putFile('private/fund-impact', $request->file('evidence')) : null;
        $id = DB::table('fund_impact_records')->insertGetId(['reference' => FundWorkflow::reference('IMP'), 'allocation_id' => $allocation, 'summary' => $data['summary'], 'public_summary' => $data['public_summary'] ?? null, 'evidence_path' => $path, 'visibility' => 'internal', 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        FundWorkflow::audit('impact_created', 'impact', $id);
        SupportNotices::managers('finance-impact', __('Impact recorded'), '#'.$id, route('admin.funds.operations'));
        if ($donation = FundDonation::find(DB::table('fund_allocations')->where('id', $allocation)->value('donation_id'))) {
            SupportNotices::donor($donation, __('An impact update was recorded for your contribution'));
        }

        return back()->with('success', __('Impact recorded'));
    }

    public function publishImpact(Request $request, int $impact)
    {
        $this->authorize($request, 'finance-publish-impact');

        $data = $request->validate(['redacted_evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp', 'redaction_confirmed' => 'required_with:redacted_evidence|accepted']);
        $path = null;
        try {
            DB::transaction(function () use ($request, $impact, &$path) {
                $row = DB::table('fund_impact_records')->where('id', $impact)->lockForUpdate()->firstOrFail();
                $public = $request->boolean('publish');
                abort_if($public && blank($row->public_summary), 422);
                $values = ['visibility' => $public ? 'public' : 'internal', 'verified_at' => $public ? now() : null, 'updated_at' => now()];
                if ($request->hasFile('redacted_evidence')) {
                    $file = $request->file('redacted_evidence');
                    $path = PrivateSupportStorage::disk()->putFile('private/fund-impact-redacted', $file);
                    if (! $path) {
                        throw new \RuntimeException('Redacted evidence storage failed');
                    }
                    $values += ['public_evidence_path' => $path, 'public_evidence_hash' => hash_file('sha256', $file->getRealPath()), 'public_evidence_reviewed_by' => $request->user()->id, 'public_evidence_reviewed_at' => now()];
                }
                DB::table('fund_impact_records')->where('id', $impact)->update($values);
                FundWorkflow::audit('impact_visibility', 'impact', $impact, ['visibility' => $row->visibility, 'public_evidence_hash' => $row->public_evidence_hash], $values);
                if ($public && $row->visibility !== 'public') {
                    $donationId = DB::table('fund_allocations')->where('id', $row->allocation_id)->value('donation_id');
                    if ($donation = FundDonation::find($donationId)) {
                        SupportNotices::donor($donation, __('Verified impact published for your contribution'));
                    }
                }
            });
        } catch (\Throwable $exception) {
            if ($path) {
                PrivateSupportStorage::disk()->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', __('Impact visibility updated'));
    }

    public function evidence(string $type, int $record)
    {
        FundWorkflow::permission(auth()->user(), 'finance-evidence');
        $table = match ($type) {
            'impact' => 'fund_impact_records', 'payment' => 'fund_disbursements', default => abort(404)
        };
        $row = DB::table($table)->where('id', $record)->firstOrFail();
        abort_if(! $row->evidence_path, 404);
        FundWorkflow::audit('evidence_downloaded', $type, $record);

        return PrivateSupportStorage::disk()->download($row->evidence_path, 'evidence.'.pathinfo($row->evidence_path, PATHINFO_EXTENSION));
    }

    public function reconcile(Request $request)
    {
        $this->authorize($request, 'finance-reconcile');
        $data = $request->validate(['receiving_account_id' => 'required|exists:fund_receiving_accounts,id', 'period_start' => 'required|date', 'period_end' => 'required|date|after_or_equal:period_start|before_or_equal:today', 'amount' => 'required|string', 'notes' => 'nullable|string|max:3000']);
        $amount = FundMoney::minor($data['amount']);
        $recorded = (int) FundDonation::where('receiving_account_id', $data['receiving_account_id'])->whereNotNull('approved_at')->whereBetween('transfer_date', [$data['period_start'], $data['period_end']])->sum('verified_minor');
        unset($data['amount']);
        $id = DB::table('fund_reconciliations')->insertGetId($data + ['statement_minor' => $amount, 'recorded_minor' => $recorded, 'difference_minor' => $amount - $recorded, 'status' => $amount === $recorded ? 'matched' : 'difference', 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        FundWorkflow::audit('reconciled', 'reconciliation', $id, null, ['statement_minor' => $amount, 'recorded_minor' => $recorded]);

        return back()->with('success', __('Reconciliation recorded'));
    }

    public function pledge(Request $request)
    {
        $this->authorize($request, 'finance-pledges');
        $data = $request->validate(['campaign_id' => 'required|exists:fund_campaigns,id', 'donor_id' => 'required|exists:fund_donors,id', 'amount' => 'required|string', 'due_at' => 'nullable|date', 'idempotency_key' => 'required|uuid']);
        $amount = FundMoney::minor($data['amount']);
        abort_if($amount < 1, 422);
        unset($data['amount']);
        $campaign = FundCampaign::findOrFail($data['campaign_id']);
        DB::transaction(function () use ($data, $amount, $campaign) {
            FundCampaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if (DB::table('fund_pledges')->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            $id = DB::table('fund_pledges')->insertGetId($data + ['reference' => FundWorkflow::reference('PLG'), 'currency' => $campaign->currency, 'amount_minor' => $amount, 'status' => 'pledged', 'created_at' => now(), 'updated_at' => now()]);
            FundWorkflow::audit('pledge_created', 'pledge', $id);
        });

        return back()->with('success', __('Pledge recorded; it is not included in collected funds'));
    }

    public function matching(Request $request)
    {
        $this->authorize($request, 'finance-matching');
        $data = $request->validate(['campaign_id' => 'required|exists:fund_campaigns,id', 'donor_id' => 'required|exists:fund_donors,id', 'ratio' => 'required|string', 'maximum' => 'required|string', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at']);
        $data['ratio_micros'] = FundMoney::rate($data['ratio']);
        $data['maximum_minor'] = FundMoney::minor($data['maximum']);
        abort_if($data['maximum_minor'] < 1, 422);
        unset($data['ratio'], $data['maximum']);
        $id = DB::table('fund_matching_programs')->insertGetId($data + ['is_active' => $request->boolean('is_active'), 'created_at' => now(), 'updated_at' => now()]);
        FundWorkflow::audit('matching_created', 'matching', $id);

        return back()->with('success', __('Matching program created; funds count only after verified payment'));
    }

    public function pledgeStatus(Request $request, int $pledge)
    {
        $this->authorize($request, 'finance-pledges');
        $data = $request->validate(['status' => 'required|in:awaiting_payment,cancelled,expired', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use ($pledge, $data) {
            $before = DB::table('fund_pledges')->where('id', $pledge)->lockForUpdate()->firstOrFail();
            abort_if($before->status === 'paid', 422);
            DB::table('fund_pledges')->where('id', $pledge)->update(['status' => $data['status'], 'updated_at' => now()]);
            FundWorkflow::audit('pledge_status_updated', 'pledge', $pledge, ['status' => $before->status], ['status' => $data['status']], $data['reason']);
        });

        return back()->with('success', __('Pledge status updated'));
    }

    public function updateMatching(Request $request, int $program)
    {
        $this->authorize($request, 'finance-matching');
        $data = $request->validate(['ratio' => 'required|string', 'maximum' => 'required|string', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use ($program, $data, $request) {
            $before = DB::table('fund_matching_programs')->where('id', $program)->lockForUpdate()->firstOrFail();
            $used = (int) FundDonation::where('matching_program_id', $program)->whereNotNull('approved_at')->sum('converted_minor');
            $maximum = FundMoney::minor($data['maximum']);
            abort_if($maximum < 1 || $maximum < $used, 422);
            $values = ['maximum_minor' => $maximum, 'ratio_micros' => FundMoney::rate($data['ratio']), 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'is_active' => $request->boolean('is_active'), 'updated_at' => now()];
            DB::table('fund_matching_programs')->where('id', $program)->update($values);
            FundWorkflow::audit('matching_updated', 'matching', $program, (array) $before, $values, $data['reason']);
        });

        return back()->with('success', __('Matching program updated'));
    }

    public function link(Request $request, FundDonation $donation)
    {
        $this->authorize($request, 'finance-review');
        $data = $request->validate(['pledge_id' => 'nullable|exists:fund_pledges,id', 'matching_program_id' => 'nullable|exists:fund_matching_programs,id', 'matched_donation_id' => 'nullable|exists:fund_donations,id']);
        abort_if(! empty($data['pledge_id']) && ! empty($data['matching_program_id']), 422);
        DB::transaction(function () use ($donation, $data) {
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($donation->status, ['pending_review', 'under_review', 'needs_update']), 422);
            foreach (['pledge_id' => 'fund_pledges', 'matching_program_id' => 'fund_matching_programs'] as $field => $table) {
                if (! empty($data[$field])) {
                    $row = DB::table($table)->where('id', $data[$field])->firstOrFail();
                    abort_unless((int) $row->campaign_id === (int) $donation->campaign_id && (int) $row->donor_id === (int) $donation->donor_id, 422);
                }
            }
            if (! empty($data['matching_program_id'])) {
                $source = FundDonation::findOrFail($data['matched_donation_id'] ?? 0);
                abort_unless($source->id !== $donation->id && $source->campaign_id === $donation->campaign_id && ! $source->matching_program_id && in_array($source->status, ['approved', 'partially_refunded']), 422);
            } else {
                $data['matched_donation_id'] = null;
            }
            $donation->update($data);
            FundWorkflow::audit('linked_commitment', 'donation', $donation->id, null, $data);
        });

        return back()->with('success', __('Payment linked to commitment'));
    }

    public function report(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-reports');
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'campaign' => 'nullable|exists:fund_campaigns,id', 'status' => 'nullable|string|max:50', 'currency' => 'nullable|string|size:3', 'donor' => 'nullable|exists:fund_donors,id', 'method' => 'nullable|exists:fund_payment_methods,id', 'account' => 'nullable|exists:fund_receiving_accounts,id', 'country' => 'nullable|string|max:100', 'reviewer' => 'nullable|exists:users,id', 'min_amount' => 'nullable|string', 'max_amount' => 'nullable|string', 'student_campaign' => 'nullable|boolean', 'has_refunds' => 'nullable|boolean', 'pledges' => 'nullable|boolean', 'matching' => 'nullable|boolean', 'allocations' => 'nullable|boolean', 'impact' => 'nullable|boolean', 'reconciliation_differences' => 'nullable|boolean']);
        $query = FundDonation::with(['donor', 'campaign'])->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))->when($data['campaign'] ?? null, fn ($q, $v) => $q->where('campaign_id', $v))->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['currency'] ?? null, fn ($q, $v) => $q->where('original_currency', $v));
        $query->when($data['donor'] ?? null, fn ($q, $v) => $q->where('donor_id', $v))->when($data['method'] ?? null, fn ($q, $v) => $q->whereHas('account', fn ($a) => $a->where('payment_method_id', $v)))->when($data['account'] ?? null, fn ($q, $v) => $q->where('receiving_account_id', $v))->when($data['country'] ?? null, fn ($q, $v) => $q->whereHas('donor', fn ($d) => $d->where('country', $v)))->when($data['reviewer'] ?? null, fn ($q, $v) => $q->where(fn ($a) => $a->where('first_approved_by', $v)->orWhere('approved_by', $v)));
        if (filled($data['min_amount'] ?? null)) {
            $query->where('verified_minor', '>=', FundMoney::minor($data['min_amount']));
        }
        if (filled($data['max_amount'] ?? null)) {
            $query->where('verified_minor', '<=', FundMoney::minor($data['max_amount']));
        }
        if ($request->boolean('student_campaign')) {
            $query->whereHas('campaign', fn ($c) => $c->where('type', 'student'));
        }
        if ($request->boolean('has_refunds')) {
            $query->whereIn('id', DB::table('fund_refunds')->select('donation_id'));
        }
        if ($request->boolean('pledges')) {
            $query->whereNotNull('pledge_id');
        }
        if ($request->boolean('matching')) {
            $query->whereNotNull('matching_program_id');
        }
        if ($request->boolean('allocations')) {
            $query->whereIn('id', DB::table('fund_allocations')->select('donation_id'));
        }
        if ($request->boolean('impact')) {
            $query->whereIn('id', DB::table('fund_allocations')->join('fund_impact_records', 'fund_impact_records.allocation_id', '=', 'fund_allocations.id')->select('fund_allocations.donation_id'));
        }
        if ($request->boolean('reconciliation_differences')) {
            $query->whereExists(function ($q) {
                $q->selectRaw('1')->from('fund_reconciliations')->whereColumn('fund_reconciliations.receiving_account_id', 'fund_donations.receiving_account_id')->where('difference_minor', '!=', 0)->whereColumn('fund_donations.transfer_date', '>=', 'fund_reconciliations.period_start')->whereColumn('fund_donations.transfer_date', '<=', 'fund_reconciliations.period_end');
            });
        }
        FundWorkflow::audit('report_exported', 'report', 0, null, $data);
        if ($request->input('format') === 'pdf') {
            return response()->view('support.finance.report-print', ['rows' => $query->limit(2000)->get(), 'filters' => $data])->header('Cache-Control', 'private, no-store');
        }
        if ($request->input('format') === 'xlsx') {
            $rows = (function () use ($query) {
                foreach ($query->lazyById(200) as $row) {
                    yield [$row->reference, $row->donor->name, $row->campaign->title, $row->status, FundMoney::display($row->claimed_minor), FundMoney::display($row->verified_minor ?? 0), $row->original_currency, FundMoney::display($row->converted_minor ?? 0), $row->campaign->currency];
                }
            })();

            return SpreadsheetExport::download(['Reference', 'Donor', 'Campaign', 'Status', 'Declared', 'Verified', 'Currency', 'Campaign amount', 'Campaign currency'], $rows, 'orbit-financial-report.xlsx');
        }

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Reference', 'Donor', 'Campaign', 'Status', 'Declared', 'Verified', 'Currency', 'Campaign amount', 'Campaign currency']);
            $query->chunkById(200, function ($rows) use ($file) {
                foreach ($rows as $row) {
                    $values = [$row->reference, $row->donor->name, $row->campaign->title, $row->status, FundMoney::display($row->claimed_minor), FundMoney::display($row->verified_minor ?? 0), $row->original_currency, FundMoney::display($row->converted_minor ?? 0), $row->campaign->currency];
                    fputcsv($file, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $values));
                }
            });
            fclose($file);
        }, 'orbit-financial-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
