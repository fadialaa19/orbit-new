<?php

namespace App\Http\Controllers;

use App\Jobs\SendGuestDonationEmail;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\FundReceivingAccount;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Services\FundCampaignGovernance;
use App\Services\FundMoney;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use App\Services\SpreadsheetExport;
use App\Services\SupportNotices;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinancialSupportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['type' => 'nullable|in:orbit,student']);
        $options = SupportModuleSetting::options('finance');
        $campaigns = ($options['enabled'] ?? false) ? FundCampaign::published()->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))->latest()->paginate(12)->withQueryString() : null;

        return view('support.finance.public-index', compact('campaigns', 'options'));
    }

    public function show(FundCampaign $campaign)
    {
        abort_unless(SupportModuleSetting::options('finance')['enabled'] ?? false, 404);
        abort_unless(FundCampaign::published()->whereKey($campaign->id)->exists(), 404);
        $totals = $campaign->totals();
        $acceptingDonations = $campaign->overflow_rule !== 'stop' || $totals['raised'] < $campaign->goal_minor;
        $accounts = FundReceivingAccount::with('method')->where('is_active', true)->whereHas('method', fn ($q) => $q->where('is_active', true))->get()
            ->filter(fn ($account) => (! $account->campaign_ids || in_array($campaign->id, $account->campaign_ids)) && in_array($account->currency, $account->method->currencies ?? [], true)
                && (! ($campaign->visibility['method_ids'] ?? []) || in_array($account->payment_method_id, $campaign->visibility['method_ids'] ?? [])) && (! ($campaign->visibility['currencies'] ?? []) || in_array($account->currency, $campaign->visibility['currencies'])));
        $contributionKinds = ['donation', 'transfer_in', 'transfer_out', 'refund'];
        $contributionIds = DB::table('fund_ledger_entries')->where('campaign_id', $campaign->id)->whereIn('kind', $contributionKinds)->groupBy('donation_id')->havingRaw('SUM(delta_minor) > 0')->select('donation_id');
        $donations = FundDonation::with('donor')->addSelect(['campaign_contribution_minor' => DB::table('fund_ledger_entries')->where('campaign_id', $campaign->id)->whereIn('kind', $contributionKinds)->whereColumn('donation_id', 'fund_donations.id')->selectRaw('COALESCE(SUM(delta_minor), 0)')])->whereIn('id', clone $contributionIds)->whereIn('status', ['approved', 'partially_refunded'])->latest('approved_at')->limit(30)->get();
        $impact = DB::table('fund_impact_records')->join('fund_allocations', 'fund_allocations.id', '=', 'fund_impact_records.allocation_id')->where('fund_allocations.campaign_id', $campaign->id)->where('visibility', 'public')->whereNotNull('verified_at')->select('fund_impact_records.reference', 'fund_impact_records.public_summary', 'fund_impact_records.verified_at', 'fund_impact_records.public_evidence_path')->get();
        $key = (string) Str::uuid();
        $updates = DB::table('fund_campaign_updates')->where('campaign_id', $campaign->id)->where('is_public', true)->latest('id')->get();
        $partners = DB::table('fund_campaign_partners')->where('campaign_id', $campaign->id)->where('is_public', true)->get();
        $transparency = ['donors' => FundDonation::whereIn('id', $contributionIds)->whereIn('status', ['approved', 'partially_refunded'])->distinct()->count('donor_id'), 'beneficiaries' => DB::table('fund_allocations')->where('campaign_id', $campaign->id)->where('spent_minor', '>', 0)->distinct()->count('beneficiary'), 'updated_at' => DB::table('fund_ledger_entries')->where('campaign_id', $campaign->id)->max('created_at')];

        return view('support.finance.public-show', compact('campaign', 'totals', 'accounts', 'donations', 'key', 'impact', 'acceptingDonations', 'updates', 'partners', 'transparency'));
    }

    public function donate(Request $request, FundCampaign $campaign)
    {
        abort_unless(SupportModuleSetting::options('finance')['enabled'] ?? false, 404);
        abort_unless(FundCampaign::published()->whereKey($campaign->id)->exists(), 404);
        if ($campaign->overflow_rule === 'stop' && $campaign->totals()['raised'] >= $campaign->goal_minor) {
            return back()->withErrors(['amount' => __('This campaign has reached its funding goal.')]);
        }
        $data = $request->validate([
            'idempotency_key' => 'required|uuid', 'amount' => 'required|string', 'currency' => ['required', Rule::in(FundMoney::CURRENCIES)],
            'name' => 'required|string|max:255', 'type' => 'required|in:individual,company,foundation,organization',
            'email' => 'required|email|max:255', 'phone' => 'nullable|string|max:30', 'country' => 'nullable|string|max:100',
            'receiving_account_id' => 'required|integer|exists:fund_receiving_accounts,id', 'transaction_reference' => 'required|string|max:255',
            'sender_account' => 'nullable|string|max:255', 'account_holder' => 'nullable|string|max:255', 'transfer_date' => 'required|date|before_or_equal:today',
            'evidence' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:3072', 'message' => 'nullable|string|max:2000', 'notes' => 'nullable|string|max:2000',
            'consent' => 'accepted', 'website_fax' => 'prohibited',
        ]);
        if (FundDonation::where('idempotency_key', $data['idempotency_key'])->exists()) {
            return back()->with('success', __('سبق استلام هذا التبرع.'));
        }
        $account = FundReceivingAccount::with('method')->findOrFail($data['receiving_account_id']);
        abort_unless($account->is_active && $account->method->is_active && (! $account->campaign_ids || in_array($campaign->id, $account->campaign_ids)), 422);
        abort_unless($account->currency === $data['currency'] && in_array($data['currency'], $account->method->currencies), 422);
        abort_unless((! ($campaign->visibility['method_ids'] ?? []) || in_array($account->payment_method_id, $campaign->visibility['method_ids'])) && (! ($campaign->visibility['currencies'] ?? []) || in_array($data['currency'], $campaign->visibility['currencies'])), 422);
        $minor = FundMoney::minor($data['amount']);
        abort_unless($minor > 0, 422);
        $held = DB::table('fund_holds')->whereNull('removed_at')->where(fn ($q) => $q->where(fn ($q) => $q->where('entity_type', 'campaign')->where('entity_id', $campaign->id))->orWhere(fn ($q) => $q->where('entity_type', 'account')->where('entity_id', $account->id))->orWhere(fn ($q) => $q->where('entity_type', 'payment_method')->where('entity_id', $account->payment_method_id)))->exists();
        abort_if($held, 422, __('يوجد تجميد مالي يمنع هذه العملية.'));
        $file = $request->file('evidence');
        $path = PrivateSupportStorage::disk()->putFile('private/financial-evidence', $file);
        if (! $path) {
            throw new \RuntimeException('Payment evidence storage failed');
        }
        try {
            $donation = DB::transaction(function () use ($request, $data, $minor, $campaign, $path, $file, $account) {
                $campaign = FundCampaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
                abort_unless(FundCampaign::published()->whereKey($campaign->id)->exists(), 422);
                if ($campaign->overflow_rule === 'stop' && $campaign->totals()['raised'] >= $campaign->goal_minor) {
                    throw ValidationException::withMessages(['amount' => __('This campaign has reached its funding goal.')]);
                }
                if ($existing = FundDonation::where('idempotency_key', $data['idempotency_key'])->first()) {
                    return $existing;
                }
                $donor = $request->user() ? FundDonor::where('user_id', $request->user()->id)->where('type', $data['type'])->first() : null;
                $donor ??= FundDonor::create([
                    'reference' => FundWorkflow::reference('DNR'), 'user_id' => $request->user()?->id, 'type' => $data['type'], 'name' => $data['name'],
                    'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'country' => $data['country'] ?? null, 'anonymous' => $request->boolean('anonymous'),
                ]);

                return FundDonation::create([
                    'reference' => FundWorkflow::reference('DON'), 'idempotency_key' => $data['idempotency_key'], 'campaign_id' => $campaign->id, 'donor_id' => $donor->id,
                    'receiving_account_id' => $data['receiving_account_id'], 'claimed_minor' => $minor, 'original_currency' => $data['currency'],
                    'receiving_account_snapshot' => $account->only(['holder', 'number', 'iban', 'swift', 'country', 'currency']) + ['method_name' => $account->method->name, 'captured_at' => now()->toIso8601String()],
                    'transaction_reference' => $data['transaction_reference'], 'sender_account' => $data['sender_account'] ?? null, 'account_holder' => $data['account_holder'] ?? null,
                    'transfer_date' => $data['transfer_date'], 'message' => $data['message'] ?? null, 'notes' => $data['notes'] ?? null,
                    'consent' => ['anonymous' => $request->boolean('anonymous'), 'public_name' => $request->boolean('public_name'), 'public_amount' => $request->boolean('public_amount'), 'public_message' => $request->boolean('public_message'), 'recorded_at' => now()->toIso8601String()],
                    'evidence_path' => $path, 'evidence_hash' => hash_file('sha256', $file->getRealPath()), 'status' => 'pending_review',
                ]);
            });
        } catch (\Throwable $exception) {
            PrivateSupportStorage::disk()->delete($path);
            if ($exception instanceof UniqueConstraintViolationException && FundDonation::where('idempotency_key', $data['idempotency_key'])->exists()) {
                return back()->with('success', __('سبق استلام هذا التبرع.'));
            }
            throw $exception;
        }
        if ($donation->evidence_path !== $path) {
            PrivateSupportStorage::disk()->delete($path);

            return back()->with('success', __('سبق استلام هذا التبرع.'));
        }
        SupportNotices::managers('finance-review', __('Donation submitted'), $donation->reference, route('admin.funds.donations.show', $donation));
        SupportNotices::donor($donation, __('Donation submitted'));

        return back()->with('success', __('تم استلام بيانات التحويل للمراجعة. لا يُحتسب المبلغ قبل اعتماده.').' '.$donation->reference);
    }

    public function receipt(Request $request, string $reference)
    {
        $receipt = DB::table('fund_receipts')->where('reference', $reference)->firstOrFail();
        $snapshot = json_decode($receipt->snapshot, true);
        $donation = FundDonation::with('donor')->findOrFail($receipt->donation_id);
        $user = auth()->user();
        $private = $user && ((int) $donation->donor->user_id === (int) $user->id || ($user->isAdmin() && $user->status === 'active' && ($user->isSuperAdmin() || in_array('financial-support', $user->permissions ?? [], true))));
        $private = $private || $request->hasValidSignature();
        $impactReferences = DB::table('fund_impact_records')->join('fund_allocations', 'fund_allocations.id', '=', 'fund_impact_records.allocation_id')->where('fund_allocations.donation_id', $donation->id)->where('fund_impact_records.visibility', 'public')->whereNotNull('fund_impact_records.verified_at')->limit(20)->pluck('fund_impact_records.reference');
        // Public verification is deliberately limited to consented fields.
        $public = array_intersect_key($snapshot, array_flip(['public_donor_name', 'campaign', 'amount_minor', 'currency', 'approved_at']));

        return response()->view('support.finance.receipt', ['impactReferences' => $impactReferences, 'receipt' => $receipt, 'snapshot' => $private ? $snapshot : $public, 'private' => $private])->header('Cache-Control', 'private, no-store');
    }

    public function donorPortal(Request $request)
    {
        $donorIds = FundDonor::where('user_id', $request->user()->id)->pluck('id');
        $donations = FundDonation::with('campaign')->whereIn('donor_id', $donorIds)->latest()->paginate(20);
        $receipts = DB::table('fund_receipts')->whereIn('donation_id', FundDonation::whereIn('donor_id', $donorIds)->select('id'))->latest('id')->get();
        $pledges = DB::table('fund_pledges')->whereIn('donor_id', $donorIds)->get();
        $matching = DB::table('fund_matching_programs')->whereIn('donor_id', $donorIds)->get();
        $impact = DB::table('fund_impact_records')->join('fund_allocations', 'fund_allocations.id', '=', 'fund_impact_records.allocation_id')->whereIn('fund_allocations.donation_id', FundDonation::whereIn('donor_id', $donorIds)->select('id'))->where('visibility', 'public')->whereNotNull('verified_at')->select('fund_impact_records.reference', 'fund_impact_records.public_summary')->get();

        return view('support.finance.donor-portal', compact('donations', 'receipts', 'pledges', 'matching', 'impact'));
    }

    public function updateDonation(Request $request, FundDonation $donation)
    {
        $owner = $request->user() && (int) $donation->donor->user_id === (int) $request->user()->id;
        $guest = ! $donation->donor->user_id && $request->hasValidSignature();
        abort_unless($owner || $guest, 403);
        $data = $request->validate(['update_key' => 'required|uuid', 'evidence' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:3072', 'transaction_reference' => 'required|string|max:255', 'transfer_date' => 'required|date|before_or_equal:today', 'amount' => 'required|string', 'notes' => 'nullable|string|max:2000']);
        $path = null;
        $changed = false;
        try {
            DB::transaction(function () use ($request, $donation, $data, &$path, &$changed) {
                $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
                if ($donation->last_update_key === $data['update_key']) {
                    return;
                }
                abort_unless($donation->status === 'needs_update', 422);
                $minor = FundMoney::minor($data['amount']);
                abort_if($minor < 1, 422);
                $before = $donation->only(['evidence_path', 'evidence_hash', 'claimed_minor', 'transaction_reference', 'transfer_date', 'status']);
                $file = $request->file('evidence');
                $path = PrivateSupportStorage::disk()->putFile('private/financial-evidence', $file);
                if (! $path) {
                    throw new \RuntimeException('Evidence storage failed');
                }
                $donation->update(['last_update_key' => $data['update_key'], 'claimed_minor' => $minor, 'transaction_reference' => $data['transaction_reference'], 'transfer_date' => $data['transfer_date'], 'notes' => $data['notes'] ?? null, 'evidence_path' => $path, 'evidence_hash' => hash_file('sha256', $file->getRealPath()), 'duplicate_resolved' => false, 'status' => 'pending_review', 'first_approved_by' => null]);
                FundWorkflow::audit('donor_updated', 'donation', $donation->id, $before, $donation->only(array_keys($before)));
                $changed = true;
            });
        } catch (\Throwable $e) {
            if ($path) {
                PrivateSupportStorage::disk()->delete($path);
            } throw $e;
        }
        if ($changed) {
            SupportNotices::managers('finance-review', __('Payment details resubmitted for review'), $donation->reference, route('admin.funds.donations.show', $donation));
        }

        return back()->with('success', __('Payment details resubmitted for review'));
    }

    public function studentCampaigns()
    {
        abort_unless(auth()->user()->role === 'student', 403);
        $campaigns = FundCampaign::where('student_id', auth()->id())->latest()->get();
        $options = FundCampaignGovernance::studentOptions(SupportModuleSetting::options('finance'), auth()->user());

        return view('support.finance.student-campaigns', compact('campaigns', 'options'));
    }

    public function donorReport(Request $request)
    {
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $ids = FundDonor::where('user_id', $request->user()->id)->pluck('id');
        $query = FundDonation::with('campaign')->whereIn('donor_id', $ids)->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
        $rows = (function () use ($query) {
            foreach ($query->lazyById(200) as $row) {
                yield [$row->reference, $row->campaign->title, $row->status, FundMoney::display($row->claimed_minor), FundMoney::display($row->verified_minor ?? 0), $row->original_currency, $row->created_at];
            }
        })();
        $headers = ['Reference', 'Campaign', 'Status', 'Declared amount', 'Verified amount', 'Currency', 'Date'];
        if ($request->input('format') === 'xlsx') {
            return SpreadsheetExport::download($headers, $rows, 'orbit-my-contributions.xlsx');
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);
            foreach ($rows as $row) {
                fputcsv($file, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $row));
            } fclose($file);
        }, 'orbit-my-contributions.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function storeStudentCampaign(Request $request)
    {
        $options = FundCampaignGovernance::studentOptions(SupportModuleSetting::options('finance'), auth()->user());
        abort_unless(($options['enabled'] ?? false) && ($options['student_campaigns_enabled'] ?? false) && $request->user()->role === 'student', 403);
        $student = $request->user();
        if ($student->status !== 'active' || ! $student->email_verified_at || ! $student->phone_verified_at || ! $student->account_verified_at || $student->calculateProfileCompletion() < 100 || $student->created_at->gt(now()->subDays((int) ($options['student_min_age_days'] ?? 0)))) {
            return back()->withErrors(['campaign' => __('تحتاج حساباً موثقاً وملفاً مكتملاً لإنشاء حملة.')]);
        }
        $data = $request->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'amount' => 'required|string', 'currency' => ['required', Rule::in(FundMoney::CURRENCIES)], 'category' => ['nullable', Rule::in(FundCampaign::CATEGORIES)], 'use_of_funds' => 'required|string|max:5000', 'ends_at' => 'required|date|after:now', 'scholarship_id' => 'nullable|exists:scholarships,id', 'public_story_consent' => 'accepted', 'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072', 'documents' => 'nullable|array|max:8', 'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,webp|max:3072', 'action' => 'nullable|in:draft,submit']);
        $data['category'] = $data['category'] ?? 'general_education';
        $minor = FundMoney::minor($data['amount']);
        $maximum = FundCampaignGovernance::maximum($options, $data['category']);
        // Global student limit is explicitly denominated in campaign currency.
        if ($data['currency'] !== ($options['student_currency'] ?? 'ILS') || $minor < 1 || $minor > $maximum) {
            return back()->withErrors(['amount' => __('المبلغ أو العملة خارج حدود حملات الطلاب.')]);
        }
        $paths = [];
        $cover = null;
        try {
            $campaign = DB::transaction(function () use ($student, $options, $data, $minor, $request, $maximum, &$paths, &$cover) {
                User::whereKey($student->id)->lockForUpdate()->firstOrFail();
                $active = FundCampaign::where('student_id', $student->id)->whereIn('status', ['active', 'pending_review', 'needs_changes', 'paused', 'suspended', 'draft'])->count();
                $annual = FundCampaign::where('student_id', $student->id)->whereYear('created_at', now()->year)->count();
                if ($active >= (int) ($options['student_max_active'] ?? 1) || $annual >= (int) ($options['student_max_yearly'] ?? 3)) {
                    throw ValidationException::withMessages(['campaign' => __('وصلت إلى الحد المسموح لحملات الطلاب.')]);
                }
                foreach ($request->file('documents', []) as $file) {
                    $path = PrivateSupportStorage::disk()->putFile('private/student-campaigns', $file);
                    if (! $path) {
                        throw new \RuntimeException('Supporting document storage failed');
                    }
                    $paths[] = ['path' => $path, 'name' => $file->getClientOriginalName(), 'sha256' => hash_file('sha256', $file->getRealPath())];
                }
                if ($request->hasFile('cover')) {
                    abort_unless($request->boolean('public_photo_consent'), 422);
                    $cover = $request->file('cover')->store('fund-campaigns', 'public');
                }
                $status = ($data['action'] ?? 'submit') === 'draft' ? 'draft' : 'pending_review';
                unset($data['amount'], $data['public_story_consent'], $data['cover'], $data['documents'], $data['action']);
                $campaign = FundCampaign::create($data + ['reference' => FundWorkflow::reference('CMP'), 'type' => 'student', 'student_id' => $student->id, 'created_by' => $student->id, 'goal_minor' => $minor, 'status' => $status, 'private_documents' => $paths, 'cover_path' => $cover, 'risk_flags' => FundCampaignGovernance::risks($student, $data, $paths, $minor, $maximum), 'consent' => ['story' => true, 'name' => $request->boolean('public_name_consent'), 'photo' => $request->boolean('public_photo_consent'), 'recorded_at' => now()->toIso8601String()]]);
                FundWorkflow::audit('student_campaign_created', 'campaign', $campaign->id, null, $campaign->toArray());

                return $campaign;
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $file) {
                PrivateSupportStorage::disk()->delete($file['path']);
            }
            if ($cover) {
                \Storage::disk('public')->delete($cover);
            }
            throw $exception;
        }
        if ($campaign->status === 'pending_review') {
            SupportNotices::managers('finance-student-campaigns', __('Student campaign submitted'), $campaign->reference, route('admin.funds.index'));
        }

        return back()->with('success', __('تم إرسال حملتك للمراجعة ولن تُنشر قبل الموافقة.'));
    }

    public function amend(Request $request, FundCampaign $campaign)
    {
        abort_unless((int) $campaign->student_id === (int) auth()->id(), 403);
        $data = $request->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'use_of_funds' => 'required|string|max:5000', 'amount' => 'required|string', 'ends_at' => 'required|date|after:now']);
        $data['goal_minor'] = FundMoney::minor($data['amount']);
        unset($data['amount']);
        $options = FundCampaignGovernance::studentOptions(SupportModuleSetting::options('finance'), auth()->user());
        if ($data['goal_minor'] < 1 || $data['goal_minor'] > FundCampaignGovernance::maximum($options, $campaign->category)) {
            return back()->withErrors(['amount' => __('المبلغ خارج حدود حملات الطلاب.')]);
        }
        DB::transaction(function () use ($campaign, $data) {
            $campaign = FundCampaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($campaign->status, ['draft', 'pending_review', 'needs_changes', 'active', 'paused'], true), 422);
            if (! $campaign->approved_at) {
                $before = $campaign->toArray();
                $campaign->update($data + ['status' => 'pending_review']);
                FundWorkflow::audit('student_campaign_resubmitted', 'campaign', $campaign->id, $before, $campaign->toArray());

                return;
            }
            if (DB::table('fund_campaign_amendments')->where('campaign_id', $campaign->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['campaign' => __('An amendment is already awaiting review.')]);
            }
            DB::table('fund_campaign_amendments')->insert(['campaign_id' => $campaign->id, 'proposed' => json_encode($data), 'previous' => json_encode($campaign->only(array_keys($data))), 'submitted_by' => auth()->id(), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        });
        SupportNotices::managers('finance-student-campaigns', __('Student campaign submitted'), $campaign->reference, route('admin.funds.index'));

        return back()->with('success', __('تم إرسال التعديل للمراجعة. تبقى النسخة المنشورة كما هي حتى الموافقة.'));
    }

    public function publicImpactEvidence(string $reference)
    {
        abort_unless(SupportModuleSetting::options('finance')['enabled'] ?? false, 404);
        $impact = DB::table('fund_impact_records')->where('reference', $reference)->where('visibility', 'public')->whereNotNull('verified_at')->whereNotNull('public_evidence_reviewed_at')->firstOrFail();
        $allocation = DB::table('fund_allocations')->where('id', $impact->allocation_id)->firstOrFail();
        $campaign = FundCampaign::published()->findOrFail($allocation->campaign_id);
        abort_unless($campaign->shows('impact') && $impact->public_evidence_path, 404);
        abort_unless(PrivateSupportStorage::disk()->exists($impact->public_evidence_path), 404);
        $content = PrivateSupportStorage::disk()->get($impact->public_evidence_path);
        abort_unless(hash_equals((string) $impact->public_evidence_hash, hash('sha256', $content)), 404);
        $extension = pathinfo($impact->public_evidence_path, PATHINFO_EXTENSION);

        return response($content)->header('Content-Type', 'application/octet-stream')->header('Content-Disposition', 'attachment; filename="redacted-impact.'.$extension.'"')->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }

    public function guestAccess()
    {
        return response()->view('support.finance.guest-access')->header('Cache-Control', 'private, no-store');
    }

    public function sendGuestLink(Request $request)
    {
        $data = $request->validate(['reference' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $donation = FundDonation::where('reference', $data['reference'])->whereHas('donor', fn ($q) => $q->whereNull('user_id')->where('email', $data['email']))->first();
        if ($donation) {
            SendGuestDonationEmail::dispatch($donation->id, __('Your contribution status'))->onConnection('database');
        }

        return back()->with('success', __('If the details match a contribution, a private status link will be sent to its email address.'));
    }

    public function guestStatus(string $reference)
    {
        $donation = FundDonation::with('campaign')->where('reference', $reference)->whereHas('donor', fn ($q) => $q->whereNull('user_id'))->firstOrFail();
        $receipts = DB::table('fund_receipts')->where('donation_id', $donation->id)->orderByDesc('version')->get();
        $updateUrl = URL::temporarySignedRoute('support.funds.guest.update', now()->addMinutes(30), ['donation' => $donation]);

        return response()->view('support.finance.guest-status', compact('donation', 'receipts', 'updateUrl'))->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
