<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\User;
use App\Services\FinanceSecurity;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use App\Services\SpreadsheetExport;
use App\Services\SupportNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminFundGovernanceController extends Controller
{
    public function index(Request $request)
    {
        $can = fn ($permission) => $request->user()->isSuperAdmin() || in_array($permission, $request->user()->permissions ?? [], true);
        $donors = $can('finance-donors') ? FundDonor::when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('reference', 'like', '%'.$request->q.'%')))->latest()->paginate(20, ['*'], 'donor_page') : null;
        $audit = $can('finance-audit') ? DB::table('fund_audit_events')->latest('id')->paginate(30, ['*'], 'audit_page') : null;
        $campaigns = ($can('finance-campaigns') || $can('finance-student-campaigns')) ? FundCampaign::orderBy('title')->get(['id', 'title']) : collect();
        $partners = $can('finance-donors') ? DB::table('fund_campaign_partners')->latest('id')->paginate(20, ['*'], 'partner_page') : null;
        $updates = ($can('finance-campaigns') || $can('finance-student-campaigns')) ? DB::table('fund_campaign_updates')->latest('id')->paginate(20, ['*'], 'update_page') : null;

        return view('support.finance.governance', compact('donors', 'audit', 'campaigns', 'partners', 'updates', 'can'));
    }

    public function donor(Request $request, ?FundDonor $donor = null)
    {
        FundWorkflow::permission($request->user(), 'finance-donors');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['name' => 'required|string|max:255', 'public_name' => 'nullable|string|max:255', 'type' => 'required|in:individual,company,foundation,organization', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:30', 'country' => 'nullable|string|max:100', 'internal_notes' => 'nullable|string|max:5000', 'user_id' => 'nullable|integer|exists:users,id']);
        if (array_key_exists('user_id', $data)) {
            abort_unless($request->user()->isSuperAdmin(), 403);
            if ($data['user_id']) {
                abort_if(User::findOrFail($data['user_id'])->isAdmin(), 422);
            }
        }
        $data += ['anonymous' => $request->boolean('anonymous'), 'is_public' => $request->boolean('is_public')];
        DB::transaction(function () use ($donor, $data) {
            $donor = $donor?->exists ? FundDonor::whereKey($donor->id)->lockForUpdate()->firstOrFail() : new FundDonor(['reference' => FundWorkflow::reference('DNR')]);
            $before = $donor->exists ? $donor->toArray() : null;
            $donor->fill($data)->save();
            FundWorkflow::audit($before ? 'donor_updated' : 'donor_created', 'donor', $donor->id, $before, $donor->toArray());
        });

        return back()->with('success', __('Donor saved'));
    }

    public function donorDetails(FundDonor $donor)
    {
        FundWorkflow::permission(auth()->user(), 'finance-donors');
        $donations = FundDonation::with('campaign')->where('donor_id', $donor->id)->latest()->paginate(20);
        $receipts = DB::table('fund_receipts')->whereIn('donation_id', FundDonation::where('donor_id', $donor->id)->select('id'))->latest('id')->get();
        $pledges = DB::table('fund_pledges')->where('donor_id', $donor->id)->get();
        $matching = DB::table('fund_matching_programs')->where('donor_id', $donor->id)->get();

        return view('support.finance.donor-admin', compact('donor', 'donations', 'receipts', 'pledges', 'matching'));
    }

    public function update(Request $request, FundCampaign $campaign)
    {
        FundWorkflow::permission($request->user(), $campaign->type === 'student' ? 'finance-student-campaigns' : 'finance-campaigns');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['title' => 'required|string|max:255', 'body' => 'required|string|max:10000']);
        $id = DB::table('fund_campaign_updates')->insertGetId($data + ['campaign_id' => $campaign->id, 'is_public' => $request->boolean('is_public'), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        FundWorkflow::audit('campaign_update_created', 'campaign', $campaign->id, null, $data + ['update_id' => $id]);

        return back()->with('success', __('Campaign update saved'));
    }

    public function partner(Request $request, FundCampaign $campaign)
    {
        FundWorkflow::permission($request->user(), 'finance-donors');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['donor_id' => 'required|integer|exists:fund_donors,id', 'public_name' => 'required|string|max:255', 'website' => 'nullable|url:http,https|max:2000', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp']);
        unset($data['logo']);
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('fund-partners', 'public');
        }
        $before = DB::table('fund_campaign_partners')->where('campaign_id', $campaign->id)->where('donor_id', $data['donor_id'])->first();
        DB::table('fund_campaign_partners')->updateOrInsert(['campaign_id' => $campaign->id, 'donor_id' => $data['donor_id']], $data + ['is_public' => $request->boolean('is_public'), 'created_at' => $before?->created_at ?? now(), 'updated_at' => now()]);
        FundWorkflow::audit('campaign_partner_updated', 'campaign', $campaign->id, $before ? (array) $before : null, $data);

        return back()->with('success', __('Partner saved'));
    }

    public function campaignDocument(FundCampaign $campaign, int $document)
    {
        FundWorkflow::permission(auth()->user(), 'finance-evidence');
        $file = $campaign->private_documents[$document] ?? null;
        abort_unless($file, 404);
        FundWorkflow::audit('campaign_evidence_downloaded', 'campaign', $campaign->id, null, ['index' => $document]);

        return PrivateSupportStorage::disk()->download($file['path'], basename($file['name']), ['Cache-Control' => 'private, no-store']);
    }

    public function receipt(Request $request, FundDonation $donation)
    {
        FundWorkflow::permission($request->user(), 'finance-receipts');
        FinanceSecurity::confirm($request);
        $data = $request->validate(['action' => 'required|in:void,reissue', 'reason' => 'required|string|max:2000', 'idempotency_key' => 'required|uuid', 'donor_name' => 'nullable|string|max:255', 'payment_method' => 'nullable|string|max:255', 'transaction_reference' => 'nullable|string|max:255']);
        DB::transaction(function () use ($donation, $data, $request) {
            $donation = FundDonation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            if (DB::table('fund_receipt_actions')->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            abort_unless(in_array($donation->status, ['approved', 'partially_refunded'], true), 422);
            $old = DB::table('fund_receipts')->where('donation_id', $donation->id)->latest('version')->firstOrFail();
            DB::table('fund_receipts')->where('donation_id', $donation->id)->where('status', 'valid')->update(['status' => 'voided', 'void_reason' => $data['reason'], 'voided_at' => now(), 'updated_at' => now()]);
            $newId = null;
            if ($data['action'] === 'reissue') {
                $snapshot = json_decode($old->snapshot, true);
                foreach (['donor_name', 'payment_method', 'transaction_reference'] as $field) {
                    if (filled($data[$field] ?? null)) {
                        $snapshot[$field] = $data[$field];
                    }
                }
                $newId = DB::table('fund_receipts')->insertGetId(['reference' => FundWorkflow::reference('RCP'), 'donation_id' => $donation->id, 'version' => $old->version + 1, 'status' => 'valid', 'snapshot' => json_encode($snapshot), 'issued_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('fund_receipt_actions')->insert(['idempotency_key' => $data['idempotency_key'], 'donation_id' => $donation->id, 'old_receipt_id' => $old->id, 'new_receipt_id' => $newId, 'action' => $data['action'], 'reason' => $data['reason'], 'created_by' => $request->user()->id, 'created_at' => now()]);
            FundWorkflow::audit('receipt_'.$data['action'], 'donation', $donation->id, ['receipt_id' => $old->id], ['receipt_id' => $newId], $data['reason']);
            SupportNotices::donor($donation, __('Receipt status updated'));
        });

        return back()->with('success', __('Receipt status updated'));
    }

    public function auditExport(Request $request)
    {
        FundWorkflow::permission($request->user(), 'finance-audit');
        FundWorkflow::permission($request->user(), 'finance-reports');
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $query = DB::table('fund_audit_events')->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
        FundWorkflow::audit('audit_exported', 'report', 0, null, $data);
        $headers = ['ID', 'User', 'Role', 'Action', 'Entity', 'Entity ID', 'Before', 'After', 'Reason', 'Date', 'IP'];
        $rows = (function () use ($query) {
            foreach ($query->lazyById(200) as $row) {
                yield [$row->id, $row->user_id, $row->actor_role, $row->action, $row->entity_type, $row->entity_id, $row->before, $row->after, $row->reason, $row->created_at, $row->ip_address];
            }
        })();
        if ($request->input('format') === 'xlsx') {
            return SpreadsheetExport::download($headers, $rows, 'orbit-audit.xlsx');
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headers);
            foreach ($rows as $row) {
                fputcsv($stream, array_map(fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v, $row));
            } fclose($stream);
        }, 'orbit-audit.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
