<?php

namespace Tests\Feature;

use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\FundPaymentMethod;
use App\Models\FundReceivingAccount;
use App\Models\ProjectApplication;
use App\Models\StudentDocument;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Services\FinanceSecurity;
use App\Services\FundMoney;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SupportWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function donation(): FundDonation
    {
        $campaign = FundCampaign::create(['reference' => Str::uuid(), 'title' => 'Education', 'description' => 'Study support', 'goal_minor' => 500000, 'currency' => 'ILS', 'status' => 'active', 'is_visible' => true, 'approved_at' => now()]);
        $donor = FundDonor::create(['reference' => Str::uuid(), 'type' => 'company', 'name' => 'Private Donor', 'email' => 'secret@example.com', 'anonymous' => true]);
        $method = FundPaymentMethod::create(['name' => 'Bank', 'type' => 'bank', 'currencies' => ['ILS'], 'is_active' => true]);
        $account = FundReceivingAccount::create(['payment_method_id' => $method->id, 'holder' => 'Orbit', 'currency' => 'ILS', 'is_active' => true]);

        return FundDonation::create(['reference' => Str::uuid(), 'idempotency_key' => Str::uuid(), 'campaign_id' => $campaign->id, 'donor_id' => $donor->id, 'receiving_account_id' => $account->id, 'claimed_minor' => 60000, 'original_currency' => 'ILS', 'transaction_reference' => 'BANK-PRIVATE-123', 'transfer_date' => today(), 'evidence_path' => 'private/test.pdf', 'evidence_hash' => hash('sha256', 'test'), 'status' => 'pending_review']);
    }

    public function test_dual_approval_requires_distinct_managers_and_posts_only_once(): void
    {
        $a = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $b = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $workflow = app(FundWorkflow::class);
        $workflow->approve($donation, $a, '600.00', '1');
        $this->assertSame('waiting_second_approval', $donation->fresh()->status);
        $this->assertDatabaseCount('fund_ledger_entries', 0);
        $this->assertDatabaseCount('fund_receipts', 0);
        try {
            $workflow->approve($donation, $a, '600.00', '1');
            $this->fail('Self approval accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('finance', $e->errors());
        }
        $workflow->approve($donation, $b, '600.00', '1');
        $workflow->approve($donation, $b, '600.00', '1');
        $this->assertDatabaseCount('fund_ledger_entries', 1);
        $this->assertDatabaseCount('fund_receipts', 1);
        $this->assertSame(60000, $donation->campaign->totals()['raised']);
    }

    public function test_refund_preserves_voided_receipt_and_creates_remaining_amount_version(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['enabled' => true, 'dual_approval' => false]]);
        $a = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $workflow = app(FundWorkflow::class);
        $workflow->approve($donation, $a, '600', '1');
        $key = (string) Str::uuid();
        $workflow->refund($donation, $a, '100', 'Returned through bank', $key);
        $workflow->refund($donation, $a, '100', 'Returned through bank', $key);
        $this->assertDatabaseCount('fund_refunds', 1);
        $this->assertDatabaseCount('fund_receipts', 2);
        $this->assertSame(50000, $donation->campaign->totals()['raised']);
        $old = DB::table('fund_receipts')->where('version', 1)->first();
        $new = DB::table('fund_receipts')->where('version', 2)->first();
        $this->assertSame('voided', $old->status);
        $this->assertSame(50000, json_decode($new->snapshot, true)['amount_minor']);
        $this->get(route('support.funds.receipt', $new->reference))->assertOk()->assertDontSee('Private Donor')->assertDontSee('secret@example.com')->assertDontSee('BANK-PRIVATE-123');
    }

    public function test_allocation_and_hold_block_unavailable_money(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $a = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $d = $this->donation();
        $w = app(FundWorkflow::class);
        $w->approve($d, $a, '600', '1');
        $w->allocate($d, $a, '500', 'University', 'Tuition', (string) Str::uuid());
        $this->assertSame(10000, $d->campaign->totals()['available']);
        try {
            $w->refund($d, $a, '200', 'Refund', (string) Str::uuid());
            $this->fail('Allocated funds refunded');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        DB::table('fund_holds')->insert(['entity_type' => 'campaign', 'entity_id' => $d->campaign_id, 'reason' => 'Review', 'created_at' => now(), 'updated_at' => now()]);
        $this->expectException(ValidationException::class);
        $w->allocate($d, $a, '10', 'University', 'Tuition', (string) Str::uuid());
    }

    public function test_security_and_money_are_deterministic(): void
    {
        $this->assertSame(12345, FundMoney::minor('123.45'));
        $this->assertSame(37035, FundMoney::convert(12345, FundMoney::rate('3')));
        $this->assertSame('287082', FinanceSecurity::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
        $this->assertFalse(FinanceSecurity::verify(FinanceSecurity::secret(), 'abcdef'));
        $user = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'finance_totp_secret' => FinanceSecurity::secret()]);
        $this->assertArrayNotHasKey('finance_totp_secret', $user->toArray());
        $this->actingAs($user)->post(route('admin.funds.settings'), [])->assertSessionHasErrors('security');
    }

    public function test_new_pages_render_and_student_cannot_access_support_administration(): void
    {
        $this->get(route('support.projects.index'))->assertOk();
        $this->get(route('support.funds.index'))->assertOk();
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        foreach (['admin.funds.index', 'admin.funds.security', 'admin.projects.index', 'admin.ai.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        $student = User::factory()->create(['role' => 'student', 'status' => 'active', 'permissions' => ['financial-support']]);
        $this->actingAs($student)->get(route('admin.funds.index'))->assertForbidden();
        $this->get(route('dashboard.funds.index'))->assertOk();
    }

    public function test_project_draft_token_expires_and_is_revoked_on_submission(): void
    {
        Mail::fake();
        SupportModuleSetting::create(['module' => 'projects', 'options' => ['enabled' => true, 'applications_open' => true]]);
        $response = $this->post(route('support.projects.store'), ['submission_key' => (string) Str::uuid(), 'email' => 'founder@example.com', 'action' => 'draft'])->assertRedirect();
        $application = ProjectApplication::firstOrFail();
        $this->assertNotNull($application->draft_token_hash);
        $token = basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
        $this->get(route('support.projects.resume', $token))->assertOk()->assertSee('founder@example.com');
        $application->update(['draft_expires_at' => now()->subSecond()]);
        $this->get(route('support.projects.resume', $token))->assertNotFound();
        $application->update(['draft_expires_at' => now()->addDay()]);
        $this->post(route('support.projects.store'), [
            'submission_key' => $application->submission_key, 'draft_token' => $token, 'email' => 'founder@example.com',
            'applicant_name' => 'Founder', 'phone' => '0599123456', 'country' => 'Palestine', 'project_name' => 'Education',
            'sector' => 'Education', 'stage' => 'Idea', 'description' => 'Learning tools', 'problem' => 'Access', 'target_audience' => 'Students',
            'requested_support' => ['Technical'], 'why_orbit' => 'Advice', 'desired_outcome' => 'Launch', 'success_metric' => 'Users',
            'main_challenge' => 'Technology', 'consent' => '1', 'privacy_consent' => '1',
        ])->assertRedirect(route('support.projects.index'));
        $this->assertSame('new', $application->fresh()->status);
        $this->assertNull($application->fresh()->draft_token_hash);
        $this->get(route('support.projects.resume', $token))->assertNotFound();
    }

    public function test_populated_financial_pages_render_and_donor_portal_is_private(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['enabled' => true, 'dual_approval' => false]]);
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $d = $this->donation();
        $d->donor->update(['user_id' => $owner->id]);
        app(FundWorkflow::class)->approve($d, $admin, '600', '1');
        $reference = DB::table('fund_receipts')->value('reference');
        $this->get(route('support.funds.show', $d->campaign))->assertOk()->assertDontSee('BANK-PRIVATE-123')->assertDontSee('secret@example.com');
        $this->actingAs($admin)->get(route('admin.funds.index'))->assertOk()->assertSee('Private Donor');
        $this->get(route('admin.funds.donations.show', $d))->assertOk()->assertSee('BANK-PRIVATE-123');
        $this->get(route('admin.funds.operations'))->assertOk();
        $this->actingAs($owner)->get(route('support.funds.portal'))->assertOk()->assertSee($d->reference);
        $this->get(route('support.funds.receipt', $reference))->assertOk()->assertSee('BANK-PRIVATE-123')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($other)->get(route('support.funds.portal'))->assertOk()->assertDontSee($d->reference);
        $this->get(route('support.funds.receipt', $reference))->assertOk()->assertDontSee('BANK-PRIVATE-123')->assertDontSee('Private Donor');
    }

    public function test_legacy_document_migration_preserves_bytes_and_requires_owner_to_download(): void
    {
        Storage::fake('public');
        PrivateSupportStorage::disk();
        Storage::fake('support_private');
        $owner = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $bytes = 'Original document bytes';
        Storage::disk('public')->put('student-documents/old.pdf', $bytes);
        $document = StudentDocument::create(['user_id' => $owner->id, 'category' => 'cv', 'label' => 'CV', 'file_path' => 'student-documents/old.pdf', 'storage_disk' => 'public']);
        $this->artisan('orbit:privatize-student-documents')->assertSuccessful();
        $document->refresh();
        $this->assertSame('support_private', $document->storage_disk);
        $this->assertNull($document->legacy_public_path);
        $this->assertSame($bytes, Storage::disk('support_private')->get($document->file_path));
        Storage::disk('public')->assertMissing('student-documents/old.pdf');
        $this->actingAs($other)->get($document->url)->assertForbidden();
        $this->actingAs($owner)->get($document->url)->assertOk();
        $this->assertDatabaseCount('student_access_events', 1);
    }

    public function test_refunding_a_pledge_payment_reopens_the_correct_unpaid_balance(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $pledge = DB::table('fund_pledges')->insertGetId(['reference' => 'PLEDGE-TEST', 'idempotency_key' => Str::uuid(), 'campaign_id' => $donation->campaign_id, 'donor_id' => $donation->donor_id, 'amount_minor' => 60000, 'currency' => 'ILS', 'status' => 'pledged', 'created_at' => now(), 'updated_at' => now()]);
        $donation->update(['pledge_id' => $pledge]);
        $workflow = app(FundWorkflow::class);
        $workflow->approve($donation, $admin, '600', '1');
        $this->assertDatabaseHas('fund_pledges', ['id' => $pledge, 'status' => 'paid']);
        $workflow->refund($donation, $admin, '600', 'Returned to sender', Str::uuid());
        $this->assertDatabaseHas('fund_pledges', ['id' => $pledge, 'status' => 'pledged']);
        $replacement = $donation->replicate(['reference', 'idempotency_key', 'approved_at', 'approved_by', 'first_approved_by', 'verified_minor', 'converted_minor', 'exchange_rate_micros']);
        $replacement->fill(['reference' => Str::uuid(), 'idempotency_key' => Str::uuid(), 'status' => 'pending_review', 'transaction_reference' => 'BANK-REPLACEMENT', 'evidence_hash' => hash('sha256', 'replacement')])->save();
        $workflow->approve($replacement, $admin, '600', '1');
        $this->assertSame(60000, $donation->campaign->totals()['raised']);
        $this->assertDatabaseHas('fund_pledges', ['id' => $pledge, 'status' => 'paid']);
    }

    public function test_reminders_are_permission_scoped_and_sent_only_once_each_day(): void
    {
        $manager = User::factory()->create(['role' => 'support_admin', 'status' => 'active', 'permissions' => ['project-support']]);
        $other = User::factory()->create(['role' => 'support_admin', 'status' => 'active', 'permissions' => ['project-review']]);
        $project = ProjectApplication::create(['reference' => 'QA-PROJECT', 'submission_key' => Str::uuid(), 'status' => 'under_review', 'project_name' => 'Learning', 'assigned_to' => $manager->id, 'follow_up_at' => now()->subHour()]);
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        $first = $manager->notifications()->count();
        $this->assertSame(1, $first);
        $this->assertSame(0, $other->notifications()->count());
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        $this->assertSame($first, $manager->notifications()->count());
        $this->travel(1)->days();
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        $this->assertSame(2, $manager->notifications()->count());
    }

    public function test_receipt_correction_preserves_original_amount_and_duplicate_request_is_harmless(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $secret = FinanceSecurity::secret();
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'password', 'finance_totp_secret' => $secret, 'finance_totp_confirmed_at' => now()]);
        $donation = $this->donation();
        app(FundWorkflow::class)->approve($donation, $admin, '600', '1');
        $data = ['current_password' => 'password', 'totp_code' => FinanceSecurity::code($secret, intdiv(now()->timestamp, 30)), 'action' => 'reissue', 'reason' => 'Correct donor spelling', 'idempotency_key' => (string) Str::uuid(), 'donor_name' => 'Corrected Name', 'amount_minor' => 1];
        $this->actingAs($admin)->post(route('admin.funds.donations.receipts', $donation), $data)->assertRedirect();
        $this->post(route('admin.funds.donations.receipts', $donation), $data)->assertRedirect();
        $this->assertDatabaseCount('fund_receipts', 2);
        $this->assertDatabaseCount('fund_receipt_actions', 1);
        $first = DB::table('fund_receipts')->where('version', 1)->first();
        $second = DB::table('fund_receipts')->where('version', 2)->first();
        $this->assertSame('voided', $first->status);
        $this->assertSame('Private Donor', json_decode($first->snapshot, true)['donor_name']);
        $this->assertSame('Corrected Name', json_decode($second->snapshot, true)['donor_name']);
        $this->assertSame(60000, json_decode($second->snapshot, true)['amount_minor']);
        $this->assertSame(60000, $donation->campaign->totals()['raised']);
        $viewer = User::factory()->create(['role' => 'support_admin', 'status' => 'active', 'permissions' => ['financial-support']]);
        $this->actingAs($viewer)->post(route('admin.funds.donations.receipts', $donation), $data)->assertForbidden();
        $this->get(route('admin.funds.audit.export'))->assertForbidden();
    }

    public function test_donor_report_cannot_export_another_donors_records(): void
    {
        $owner = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $donation = $this->donation();
        $donation->donor->update(['user_id' => $owner->id]);
        $own = $this->actingAs($owner)->get(route('support.funds.report'))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->streamedContent();
        $this->assertStringContainsString($donation->reference, $own);
        $foreign = $this->actingAs($other)->get(route('support.funds.report', ['donor' => $donation->donor_id]))->assertOk()->streamedContent();
        $this->assertStringNotContainsString($donation->reference, $foreign);
    }

    public function test_donor_correction_requires_ownership_and_is_idempotent(): void
    {
        PrivateSupportStorage::disk();
        Storage::fake('support_private');
        $owner = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $donation = $this->donation();
        $donation->donor->update(['user_id' => $owner->id]);
        $donation->update(['status' => 'needs_update']);
        $data = ['update_key' => (string) Str::uuid(), 'evidence' => UploadedFile::fake()->create('transfer.pdf', 10, 'application/pdf'), 'amount' => '550', 'transaction_reference' => 'CORRECTED-REFERENCE', 'transfer_date' => today()->toDateString()];
        $this->actingAs($other)->post(route('support.funds.update', $donation), $data)->assertForbidden();
        $this->actingAs($owner)->post(route('support.funds.update', $donation), $data)->assertRedirect();
        $this->post(route('support.funds.update', $donation), $data)->assertRedirect();
        $this->assertSame('pending_review', $donation->fresh()->status);
        $this->assertSame(55000, $donation->fresh()->claimed_minor);
        $this->assertDatabaseCount('fund_audit_events', 1);
        $this->assertCount(1, Storage::disk('support_private')->allFiles());
        $this->assertDatabaseCount('fund_ledger_entries', 0);
    }

    public function test_receipt_keeps_original_payment_method_when_accounts_are_edited(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $donation->update(['receiving_account_snapshot' => ['method_name' => 'Original Bank', 'holder' => 'Original Holder']]);
        $donation->account->method->update(['name' => 'Renamed Bank']);
        app(FundWorkflow::class)->approve($donation, $admin, '600', '1');
        $snapshot = json_decode(DB::table('fund_receipts')->value('snapshot'), true);
        $this->assertSame('Original Bank', $snapshot['payment_method']);
        $this->assertDatabaseHas('fund_audit_events', ['action' => 'approved', 'user_id' => $admin->id]);
    }

    public function test_excel_export_does_not_execute_formulas_or_include_unassigned_projects(): void
    {
        $reviewer = User::factory()->create(['role' => 'support_admin', 'status' => 'active', 'permissions' => ['project-review', 'project-export']]);
        ProjectApplication::create(['reference' => 'VISIBLE-PROJECT', 'submission_key' => Str::uuid(), 'status' => 'new', 'project_name' => '=DANGEROUS()', 'assigned_to' => $reviewer->id]);
        ProjectApplication::create(['reference' => 'OTHER-PRIVATE-PROJECT', 'submission_key' => Str::uuid(), 'status' => 'new', 'project_name' => 'Private project']);
        $response = $this->actingAs($reviewer)->get(route('admin.projects.export', ['format' => 'xlsx']))->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('VISIBLE-PROJECT', $xml);
        $this->assertStringNotContainsString('OTHER-PRIVATE-PROJECT', $xml);
        $this->assertStringContainsString('=DANGEROUS()', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
        unlink($path);
    }
}
