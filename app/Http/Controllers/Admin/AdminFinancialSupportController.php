<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundPaymentMethod;
use App\Models\FundReceivingAccount;
use App\Models\SupportModuleSetting;
use App\Services\FinanceSecurity;
use App\Services\FundMoney;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use App\Services\SupportNotices;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminFinancialSupportController extends Controller
{
    public function index(Request $request)
    {
        $campaigns = FundCampaign::with('milestones')->latest()->paginate(12, ['*'], 'campaign_page');
        $donations = FundDonation::with(['campaign', 'donor'])->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->latest()->paginate(20);
        $methods = FundPaymentMethod::orderBy('sort_order')->get();
        $accounts = FundReceivingAccount::with('method')->get();
        $accountCampaigns = FundCampaign::orderBy('title')->get(['id', 'title']);
        $options = SupportModuleSetting::options('finance');
        $ledger = DB::table('fund_ledger_entries')->latest('id')->limit(50)->get();
        $holds = DB::table('fund_holds')->whereNull('removed_at')->get();
        $amendments = DB::table('fund_campaign_amendments')->where('status', 'pending')->get();

        return view('support.finance.admin-index', compact('campaigns', 'donations', 'methods', 'accounts', 'options', 'ledger', 'holds', 'amendments', 'accountCampaigns'));
    }

    public function security(Request $request)
    {
        $secret = $request->session()->get('finance_pending_secret');
        if (! $secret && ! $request->user()->finance_totp_confirmed_at) {
            $secret = FinanceSecurity::secret();
            $request->session()->put('finance_pending_secret', $secret);
        }

        return view('support.finance.security', compact('secret'));
    }

    public function activateSecurity(Request $request)
    {
        abort_if($request->user()->finance_totp_confirmed_at, 422);
        $data = $request->validate(['current_password' => 'required|string', 'totp_code' => 'required|string|size:6']);
        $secret = $request->session()->get('finance_pending_secret');
        if (! $secret || ! Hash::check($data['current_password'], $request->user()->password) || ! FinanceSecurity::verify($secret, $data['totp_code'])) {
            return back()->withErrors(['security' => __('كلمة المرور أو رمز المصادقة غير صحيح.')]);
        }
        $request->user()->forceFill(['finance_totp_secret' => $secret, 'finance_totp_confirmed_at' => now()])->save();
        $request->session()->forget('finance_pending_secret');

        return redirect()->route('admin.funds.index')->with('success', __('تم تفعيل المصادقة الثنائية'));
    }

    public function settings(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-settings');
        FinanceSecurity::confirm($request);
        $data = $request->validate([
            'approval_threshold' => 'required|string', 'student_maximum' => 'required|string', 'student_currency' => ['required', Rule::in(FundMoney::CURRENCIES)],
            'student_max_active' => 'required|integer|min:1|max:10', 'student_max_yearly' => 'required|integer|min:1|max:100',
            'student_min_age_days' => 'nullable|integer|min:0|max:3650', 'type_limits' => 'nullable|array', 'type_limits.*' => 'nullable|string',
        ]);
        $data['approval_threshold_minor'] = FundMoney::minor($data['approval_threshold']);
        $data['student_maximum_minor'] = FundMoney::minor($data['student_maximum']);
        unset($data['approval_threshold'], $data['student_maximum']);
        $data['type_limits_minor'] = [];
        foreach (FundCampaign::CATEGORIES as $category) {
            if (filled($data['type_limits'][$category] ?? null)) {
                $limit = FundMoney::minor($data['type_limits'][$category]);
                abort_if($limit < 1 || $limit > $data['student_maximum_minor'], 422);
                $data['type_limits_minor'][$category] = $limit;
            }
        }
        unset($data['type_limits']);
        foreach (['enabled', 'student_campaigns_enabled', 'dual_approval', 'notification_email'] as $key) {
            $data[$key] = $request->boolean($key);
        }
        SupportModuleSetting::updateOrCreate(['module' => 'finance'], ['options' => $data]);
        FundWorkflow::audit('settings_updated', 'settings', 1, null, $data);

        return back()->with('success', __('تم حفظ إعدادات الدعم المالي'));
    }

    public function storeCampaign(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-campaigns');
        FinanceSecurity::confirm($request);
        $data = $request->validate([
            'title' => 'required|string|max:255', 'title_en' => 'nullable|string|max:255', 'description' => 'required|string|max:10000', 'description_en' => 'nullable|string|max:10000',
            'amount' => 'required|string', 'currency' => ['required', Rule::in(FundMoney::CURRENCIES)], 'overflow_rule' => 'required|in:stop,overfund',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp', 'ends_at' => 'nullable|date|after:now',
        ]);
        $data['goal_minor'] = FundMoney::minor($data['amount']);
        unset($data['amount'], $data['cover']);
        abort_unless($data['goal_minor'] > 0, 422);
        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('fund-campaigns', 'public');
        }
        $campaign = FundCampaign::create($data + ['reference' => FundWorkflow::reference('CMP'), 'created_by' => auth()->id(), 'type' => 'orbit', 'status' => 'draft']);
        FundWorkflow::audit('campaign_created', 'campaign', $campaign->id, null, $campaign->toArray());

        return back()->with('success', __('تم إنشاء الحملة'));
    }

    public function updateCampaign(Request $request, FundCampaign $campaign)
    {
        FundWorkflow::permission($request->user(), 'finance-campaigns');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['status' => 'required|in:draft,pending_review,needs_changes,approved,active,paused,completed,suspended,rejected,archived', 'reason' => 'required|string|max:2000', 'title' => 'sometimes|required|string|max:255', 'title_en' => 'nullable|string|max:255', 'description' => 'sometimes|required|string|max:10000', 'description_en' => 'nullable|string|max:10000', 'amount' => 'nullable|string', 'overflow_rule' => 'nullable|in:stop,overfund', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date', 'visibility' => 'nullable|array', 'visibility.*' => 'boolean', 'method_ids' => 'nullable|array', 'method_ids.*' => 'integer|exists:fund_payment_methods,id', 'currencies' => 'nullable|array', 'currencies.*' => [Rule::in(FundMoney::CURRENCIES)]]);
        if (filled($data['starts_at'] ?? null) && filled($data['ends_at'] ?? null) && Carbon::parse($data['ends_at'])->lte($data['starts_at'])) {
            throw ValidationException::withMessages(['ends_at' => __('The end date must be after the start date.')]);
        }
        if ($request->boolean('visibility_configured')) {
            $data['visibility'] = array_fill_keys(FundCampaign::VISIBILITY, false);
            foreach (FundCampaign::VISIBILITY as $key) {
                $data['visibility'][$key] = $request->boolean('visibility.'.$key);
            }
            $data['visibility']['method_ids'] = array_map('intval', $data['method_ids'] ?? []);
            $data['visibility']['currencies'] = $data['currencies'] ?? [];
        } else {
            unset($data['visibility']);
        }
        unset($data['method_ids'], $data['currencies']);
        if (filled($data['amount'] ?? null)) {
            $data['goal_minor'] = FundMoney::minor($data['amount']);
            abort_if($data['goal_minor'] < 1, 422);
        }
        $reason = $data['reason'];
        unset($data['reason'], $data['amount']);
        DB::transaction(function () use ($campaign, $data, $request, $reason) {
            $campaign = FundCampaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            $before = $campaign->toArray();
            $approved = in_array($data['status'], ['approved', 'active'], true);
            $campaign->update($data + ['is_visible' => $request->boolean('is_visible'), 'approved_by' => $approved ? auth()->id() : $campaign->approved_by, 'approved_at' => $approved ? ($campaign->approved_at ?? now()) : $campaign->approved_at]);
            FundWorkflow::audit('campaign_updated', 'campaign', $campaign->id, $before, $campaign->toArray(), $reason);
            if ($campaign->type === 'student') {
                SupportNotices::studentCampaign($campaign, __('Student campaign review updated'));
            }
        });

        return back()->with('success', __('تم تحديث الحملة'));
    }

    public function donation(FundDonation $donation, FundWorkflow $workflow)
    {
        $donation->load(['campaign', 'donor', 'account.method']);
        $duplicates = $workflow->duplicateQuery($donation)->get(['id', 'reference']);
        $receipts = DB::table('fund_receipts')->where('donation_id', $donation->id)->orderByDesc('version')->get();
        $allocations = DB::table('fund_allocations')->where('donation_id', $donation->id)->get();
        $refunds = DB::table('fund_refunds')->where('donation_id', $donation->id)->get();
        $audit = DB::table('fund_audit_events')->where('entity_type', 'donation')->where('entity_id', $donation->id)->latest('id')->get();

        return view('support.finance.admin-donation', compact('donation', 'duplicates', 'receipts', 'allocations', 'refunds', 'audit'));
    }

    public function milestone(Request $request, FundCampaign $campaign)
    {
        FundWorkflow::permission($request->user(), 'finance-campaigns');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['title' => 'required|string|max:255', 'description' => 'nullable|string|max:3000', 'amount' => 'required|string', 'beneficiary_target' => 'nullable|integer|min:1', 'sort_order' => 'required|integer|min:0|max:10000']);
        $data['amount_minor'] = FundMoney::minor($data['amount']);
        unset($data['amount']);
        abort_if($data['amount_minor'] < 1, 422);
        $milestone = $campaign->milestones()->create($data + ['achieved_at' => $campaign->totals()['raised'] >= $data['amount_minor'] ? now() : null]);
        FundWorkflow::audit('milestone_created', 'campaign', $campaign->id, null, $milestone->toArray());

        return back()->with('success', __('Milestone added'));
    }

    public function approve(Request $request, FundDonation $donation, FundWorkflow $workflow)
    {
        FinanceSecurity::confirm($request);
        $data = $request->validate(['verified_amount' => 'required|string', 'exchange_rate' => 'required|string']);
        $workflow->approve($donation, $request->user(), $data['verified_amount'], $data['exchange_rate']);

        return back()->with('success', __('تم تسجيل الموافقة'));
    }

    public function reviewDonation(Request $request, FundDonation $donation)
    {
        FundWorkflow::permission($request->user(), 'finance-review');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['status' => 'required|in:under_review,needs_update,rejected,cancelled', 'review_note' => 'required|string|max:3000']);
        DB::transaction(function () use ($donation, $data) {
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($donation->status, ['pending_review', 'under_review', 'needs_update', 'waiting_second_approval'], true), 422);
            $before = $donation->only(['status', 'review_note']);
            $donation->update($data + ['first_approved_by' => null]);
            FundWorkflow::audit('reviewed', 'donation', $donation->id, $before, $data, $data['review_note']);
            SupportNotices::donor($donation, __('Donation review updated'));
        });

        return back()->with('success', __('تم تحديث المراجعة'));
    }

    public function resolveDuplicate(Request $request, FundDonation $donation)
    {
        FundWorkflow::permission($request->user(), 'finance-review');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['reason' => 'required|string|max:2000']);
        $donation->update(['duplicate_resolved' => true]);
        FundWorkflow::audit('duplicate_resolved', 'donation', $donation->id, null, null, $data['reason']);

        return back()->with('success', __('تم توثيق مراجعة التكرار'));
    }

    public function refund(Request $request, FundDonation $donation, FundWorkflow $workflow)
    {
        FinanceSecurity::confirm($request);
        $data = $request->validate(['amount' => 'required|string', 'reason' => 'required|string|max:2000', 'idempotency_key' => 'required|uuid']);
        $workflow->refund($donation, $request->user(), $data['amount'], $data['reason'], $data['idempotency_key']);

        return back()->with('success', __('تم تسجيل الاسترداد وإبطال الإيصال السابق'));
    }

    public function allocate(Request $request, FundDonation $donation, FundWorkflow $workflow)
    {
        FinanceSecurity::confirm($request);
        $data = $request->validate(['amount' => 'required|string', 'beneficiary' => 'required|string|max:255', 'category' => 'required|string|max:255', 'idempotency_key' => 'required|uuid']);
        $workflow->allocate($donation, $request->user(), $data['amount'], $data['beneficiary'], $data['category'], $data['idempotency_key']);

        return back()->with('success', __('تم تخصيص المبلغ للدعم'));
    }

    public function evidence(FundDonation $donation)
    {
        FundWorkflow::permission(auth()->user(), 'finance-evidence');
        FundWorkflow::audit('evidence_downloaded', 'donation', $donation->id);

        return PrivateSupportStorage::disk()->download($donation->evidence_path, 'payment-evidence.'.pathinfo($donation->evidence_path, PATHINFO_EXTENSION));
    }

    public function storeMethod(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-payments');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['name' => 'required|string|max:255', 'type' => 'required|string|max:100', 'instructions' => 'nullable|string|max:5000', 'currencies' => 'required|array', 'currencies.*' => [Rule::in(FundMoney::CURRENCIES)], 'icon' => 'nullable|image|mimes:jpg,jpeg,png,webp']);
        unset($data['icon']);
        if ($request->hasFile('icon')) {
            $data['icon_path'] = $request->file('icon')->store('fund-payment-methods', 'public');
        }
        $method = FundPaymentMethod::create($data + ['is_active' => $request->boolean('is_active')]);
        FundWorkflow::audit('method_created', 'payment_method', $method->id);

        return back()->with('success', __('تم إضافة طريقة الدفع'));
    }

    public function storeAccount(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-payments');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['payment_method_id' => 'required|exists:fund_payment_methods,id', 'holder' => 'required|string|max:255', 'number' => 'nullable|string|max:255', 'iban' => 'nullable|string|max:100', 'swift' => 'nullable|string|max:100', 'currency' => ['required', Rule::in(FundMoney::CURRENCIES)], 'country' => 'nullable|string|max:100', 'instructions' => 'nullable|string|max:5000']);
        $account = FundReceivingAccount::create($data + ['is_active' => $request->boolean('is_active')]);
        FundWorkflow::audit('account_created', 'account', $account->id);

        return back()->with('success', __('تم إضافة حساب الاستلام'));
    }

    public function updateMethod(Request $request, FundPaymentMethod $method)
    {
        FundWorkflow::permission($request->user(), 'finance-payments');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['name' => 'required|string|max:255', 'instructions' => 'nullable|string|max:5000', 'currencies' => 'required|array|min:1', 'currencies.*' => [Rule::in(FundMoney::CURRENCIES)], 'sort_order' => 'required|integer|min:0|max:10000', 'icon' => 'nullable|image|mimes:jpg,jpeg,png,webp']);
        unset($data['icon']);
        if ($request->hasFile('icon')) {
            $data['icon_path'] = $request->file('icon')->store('fund-payment-methods', 'public');
        }
        $before = $method->toArray();
        $method->update($data + ['is_active' => $request->boolean('is_active')]);
        FundWorkflow::audit('method_updated', 'payment_method', $method->id, $before, $method->toArray());

        return back()->with('success', __('تم حفظ التغييرات'));
    }

    public function updateAccount(Request $request, FundReceivingAccount $account)
    {
        FundWorkflow::permission($request->user(), 'finance-payments');
        FinanceSecurity::confirm($request);
        // The currency and method of an account with historical transfers remain immutable.
        $data = $request->validate(['holder' => 'required|string|max:255', 'number' => 'nullable|string|max:255', 'iban' => 'nullable|string|max:100', 'swift' => 'nullable|string|max:100', 'country' => 'nullable|string|max:100', 'instructions' => 'nullable|string|max:5000', 'campaign_ids' => 'nullable|array', 'campaign_ids.*' => 'integer|exists:fund_campaigns,id']);
        $before = $account->toArray();
        $account->update($data + ['campaign_ids' => $data['campaign_ids'] ?? [], 'is_active' => $request->boolean('is_active')]);
        FundWorkflow::audit('account_updated', 'account', $account->id, $before, $account->toArray());

        return back()->with('success', __('تم حفظ التغييرات'));
    }

    public function hold(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-holds');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['entity_type' => 'required|in:campaign,donation,account,payment_method', 'entity_id' => 'required|integer|min:1', 'reason' => 'required|string|max:2000']);
        $tables = ['campaign' => 'fund_campaigns', 'donation' => 'fund_donations', 'account' => 'fund_receiving_accounts', 'payment_method' => 'fund_payment_methods'];
        abort_unless(DB::table($tables[$data['entity_type']])->where('id', $data['entity_id'])->exists(), 404);
        DB::table('fund_holds')->insert($data + ['applied_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        FundWorkflow::audit('hold_applied', $data['entity_type'], $data['entity_id'], null, null, $data['reason']);

        return back()->with('success', __('تم تجميد العمليات المالية للسجل'));
    }

    public function removeHold(Request $request, int $hold)
    {
        FundWorkflow::permission($request->user(), 'finance-holds');
        FinanceSecurity::confirm($request);
        $record = DB::table('fund_holds')->where('id', $hold)->whereNull('removed_at')->firstOrFail();
        DB::table('fund_holds')->where('id', $hold)->update(['removed_at' => now(), 'removed_by' => auth()->id(), 'updated_at' => now()]);
        FundWorkflow::audit('hold_removed', $record->entity_type, $record->entity_id);

        return back()->with('success', __('تم رفع التجميد المالي'));
    }

    public function amendment(Request $request, int $amendment)
    {
        FundWorkflow::permission($request->user(), 'finance-campaigns');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['status' => 'required|in:approved,rejected', 'review_note' => 'required|string|max:2000']);
        DB::transaction(function () use ($amendment, $data) {
            $record = DB::table('fund_campaign_amendments')->where('id', $amendment)->lockForUpdate()->firstOrFail();
            abort_unless($record->status === 'pending', 422);
            $campaign = FundCampaign::whereKey($record->campaign_id)->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'approved') {
                $campaign->update(json_decode($record->proposed, true));
            }
            DB::table('fund_campaign_amendments')->where('id', $amendment)->update($data + ['reviewed_by' => auth()->id(), 'updated_at' => now()]);
            FundWorkflow::audit('amendment_'.$data['status'], 'campaign', $record->campaign_id, json_decode($record->previous, true), json_decode($record->proposed, true), $data['review_note']);
            SupportNotices::studentCampaign($campaign, __('Student campaign amendment reviewed'));
        });

        return back()->with('success', __('تمت مراجعة تعديل الحملة'));
    }
}
