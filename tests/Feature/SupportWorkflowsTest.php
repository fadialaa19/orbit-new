<?php

namespace Tests\Feature;

use App\Jobs\SendGuestPledgeReminder;
use App\Models\FundCampaign;
use App\Models\FundDonation;
use App\Models\FundDonor;
use App\Models\FundPaymentMethod;
use App\Models\FundReceivingAccount;
use App\Models\ProjectApplication;
use App\Models\StudentDocument;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Models\XpRedemptionRequest;
use App\Models\XpRedemptionService;
use App\Services\FinanceSecurity;
use App\Services\FundCampaignGovernance;
use App\Services\FundMoney;
use App\Services\FundWorkflow;
use App\Services\PrivateSupportStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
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

    public function test_duplicate_sender_amount_date_blocks_approval_even_with_new_reference_and_evidence(): void
    {
        $donation = $this->donation();
        $donation->update(['sender_account' => 'SENDER-001']);
        $other = $donation->replicate();
        $other->fill(['reference' => Str::uuid(), 'idempotency_key' => Str::uuid(), 'transaction_reference' => 'NEW-REFERENCE', 'evidence_hash' => hash('sha256', 'another scan')]);
        $other->save();
        $workflow = app(FundWorkflow::class);
        $this->assertTrue($workflow->duplicateQuery($donation)->whereKey($other->id)->exists());
        $other->update(['original_currency' => 'USD']);
        $this->assertFalse($workflow->duplicateQuery($donation)->exists());
        $other->update(['original_currency' => 'ILS']);
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        try {
            $workflow->approve($donation, $admin, '600', '1');
            $this->fail('A possible duplicate was approved without review');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('finance', $exception->errors());
        }
        $this->assertDatabaseCount('fund_ledger_entries', 0);
        $this->assertDatabaseCount('fund_receipts', 0);
        $this->actingAs($admin)->get(route('admin.funds.operations'))->assertOk()->assertViewHas('alerts', fn ($alerts) => $alerts['duplicate_transactions'] === 2);
    }

    public function test_finance_accounts_student_campaigns_and_limit_overrides_need_separate_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['financial-support', 'finance-payments', 'finance-campaigns', 'finance-settings']]);
        $donation = $this->donation();
        $campaign = $donation->campaign;
        $campaign->update(['type' => 'student']);
        $this->actingAs($admin)->post(route('admin.funds.accounts.store'))->assertForbidden();
        $this->put(route('admin.funds.accounts.update', $donation->account))->assertForbidden();
        $this->put(route('admin.funds.campaigns.update', $campaign))->assertForbidden();
        $this->post(route('admin.funds.student-overrides.store'))->assertForbidden();
        $admin->update(['permissions' => ['financial-support', 'finance-accounts', 'finance-student-campaigns', 'finance-student-limits']]);
        $this->post(route('admin.funds.methods.store'))->assertForbidden();
        $this->post(route('admin.funds.campaigns.store'))->assertForbidden();
        $this->post(route('admin.funds.settings'))->assertForbidden();
    }

    public function test_guest_pledge_reminders_are_queued_once_per_day_and_respect_email_setting(): void
    {
        Queue::fake();
        $donation = $this->donation();
        $payload = ['reference' => Str::uuid(), 'idempotency_key' => Str::uuid(), 'campaign_id' => $donation->campaign_id, 'donor_id' => $donation->donor_id, 'amount_minor' => 50000, 'currency' => 'ILS', 'status' => 'pledged', 'due_at' => today(), 'created_at' => now(), 'updated_at' => now()];
        $pledge = DB::table('fund_pledges')->insertGetId($payload);
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        Queue::assertPushed(SendGuestPledgeReminder::class, 1);
        $this->assertDatabaseHas('guest_support_notice_deliveries', ['donor_id' => $donation->donor_id, 'notice_key' => 'pledge:'.$pledge]);
        SupportModuleSetting::updateOrCreate(['module' => 'finance'], ['options' => ['notification_email' => false]]);
        DB::table('fund_pledges')->insert(array_replace($payload, ['reference' => Str::uuid(), 'idempotency_key' => Str::uuid()]));
        $this->artisan('orbit:support-reminders')->assertSuccessful();
        Queue::assertPushed(SendGuestPledgeReminder::class, 1);
    }

    public function test_xp_attachment_migration_preserves_bytes_and_limits_download_and_deletion(): void
    {
        Storage::fake('public');
        Storage::fake('support_private');
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $other = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['xp-requests']]);
        $service = XpRedemptionService::create(['key' => 'qa-review', 'name' => 'Review', 'xp_cost' => 25, 'is_active' => true]);
        $request = XpRedemptionRequest::create(['service_id' => $service->id, 'user_id' => $student->id, 'service_name_snapshot' => 'Review', 'xp_cost_snapshot' => 25, 'status' => 'pending']);
        Storage::disk('public')->put('xp-redemptions/chat/old.pdf', 'Private attachment original bytes');
        $message = $request->messages()->create(['sender_id' => $student->id, 'sender_type' => 'user', 'file_path' => 'xp-redemptions/chat/old.pdf', 'message_text' => 'File']);
        $this->artisan('orbit:privatize-student-documents')->assertSuccessful();
        $message->refresh();
        Storage::disk('public')->assertMissing('xp-redemptions/chat/old.pdf');
        $this->assertSame('support_private', $message->storage_disk);
        $this->assertSame('Private attachment original bytes', Storage::disk('support_private')->get($message->file_path));
        $link = URL::temporarySignedRoute('xp-attachments.download', now()->addMinutes(10), ['message' => $message->id]);
        $this->actingAs($student)->get($link)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($other)->get($link)->assertForbidden();
        $this->actingAs($admin)->get($link)->assertOk();
        $path = $message->file_path;
        $this->delete(route('admin.xp-redemptions.messages.destroy', $message))->assertRedirect();
        Storage::disk('support_private')->assertMissing($path);
        $this->get($link)->assertNotFound();
        $this->assertTrue($message->fresh()->is_removed);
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

    public function test_excess_transfer_allocation_and_split_refund_preserve_money(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $actor = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $target = FundCampaign::create(['reference' => Str::uuid(), 'title' => 'Other education', 'description' => 'Support', 'currency' => 'ILS', 'goal_minor' => 100000, 'status' => 'active', 'approved_at' => now()]);
        $donation->campaign->update(['goal_minor' => 40000, 'overflow_rule' => 'transfer_campaign', 'overflow_campaign_id' => $target->id]);
        $workflow = app(FundWorkflow::class);
        $workflow->approve($donation, $actor, '600', '1');
        $workflow->approve($donation, $actor, '600', '1');
        $this->assertDatabaseCount('fund_campaign_transfers', 1);
        $this->assertSame(40000, $donation->campaign->fresh()->totals()['raised']);
        $this->assertSame(20000, $target->totals()['raised']);
        $workflow->allocate($donation, $actor, '50', 'University', 'Tuition', (string) Str::uuid(), $target->id);
        $key = (string) Str::uuid();
        $workflow->refund($donation, $actor, '500', 'Bank return', $key);
        $workflow->refund($donation, $actor, '500', 'Bank return', $key);
        $this->assertSame(0, $donation->campaign->fresh()->totals()['available']);
        $this->assertSame(5000, $target->totals()['available']);
        $this->assertSame(10000, (int) DB::table('fund_ledger_entries')->whereIn('kind', ['donation', 'transfer_in', 'transfer_out', 'refund'])->sum('delta_minor'));
        $this->assertDatabaseCount('fund_refunds', 1);
        $this->assertDatabaseCount('fund_allocations', 1);
        $this->expectException(ValidationException::class);
        $workflow->refund($donation, $actor, '100', 'Cannot refund allocated money', (string) Str::uuid());
    }

    public function test_held_excess_destination_rolls_back_approval_and_receipt(): void
    {
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['dual_approval' => false]]);
        $actor = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $target = FundCampaign::create(['reference' => Str::uuid(), 'title' => 'Held fund', 'description' => 'Support', 'currency' => 'ILS', 'goal_minor' => 100000, 'status' => 'active', 'approved_at' => now()]);
        $donation->campaign->update(['goal_minor' => 40000, 'overflow_rule' => 'transfer_campaign', 'overflow_campaign_id' => $target->id]);
        DB::table('fund_holds')->insert(['entity_type' => 'campaign', 'entity_id' => $target->id, 'reason' => 'Investigation', 'created_at' => now(), 'updated_at' => now()]);
        try {
            app(FundWorkflow::class)->approve($donation, $actor, '600', '1');
            $this->fail('Held destination accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('finance', $e->errors());
        }
        $this->assertDatabaseCount('fund_ledger_entries', 0);
        $this->assertDatabaseCount('fund_receipts', 0);
        $this->assertDatabaseCount('fund_campaign_transfers', 0);
        $this->assertSame('pending_review', $donation->fresh()->status);
    }

    public function test_student_limit_override_expires_and_does_not_bypass_eligibility(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $actor = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $options = ['student_maximum_minor' => 100000, 'student_max_active' => 1, 'student_max_yearly' => 3, 'type_limits_minor' => ['device' => 50000], 'student_min_age_days' => 30];
        $id = DB::table('fund_student_limit_overrides')->insertGetId(['student_id' => $student->id, 'maximum_minor' => 200000, 'max_active' => 2, 'max_yearly' => null, 'expires_at' => now()->addHour(), 'reason' => 'Documented special case', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $effective = FundCampaignGovernance::studentOptions($options, $student);
        $this->assertSame(200000, FundCampaignGovernance::maximum($effective, 'device'));
        $this->assertSame(2, $effective['student_max_active']);
        $this->assertSame(30, $effective['student_min_age_days']);
        $this->assertSame($options, FundCampaignGovernance::studentOptions($options, $actor));
        $this->travel(2)->hours();
        $this->assertSame($options, FundCampaignGovernance::studentOptions($options, $student));
    }

    public function test_public_impact_download_exposes_only_reviewed_redacted_evidence_and_can_be_revoked(): void
    {
        Storage::fake('local');
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['enabled' => true, 'dual_approval' => false]]);
        $actor = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $donation = $this->donation();
        $workflow = app(FundWorkflow::class);
        $workflow->approve($donation, $actor, '600', '1');
        $workflow->allocate($donation, $actor, '50', 'University', 'Fees', (string) Str::uuid());
        PrivateSupportStorage::disk()->put('private/internal.pdf', 'PRIVATE_BANK_DETAILS');
        PrivateSupportStorage::disk()->put('private/redacted.pdf', 'SAFE_PUBLIC_IMPACT');
        $id = DB::table('fund_impact_records')->insertGetId(['reference' => 'ORB-IMP-PRIVATE-TEST', 'allocation_id' => DB::table('fund_allocations')->value('id'), 'summary' => 'Private applicant details', 'public_summary' => 'Educational impact', 'evidence_path' => 'private/internal.pdf', 'public_evidence_path' => 'private/redacted.pdf', 'public_evidence_hash' => hash('sha256', 'SAFE_PUBLIC_IMPACT'), 'public_evidence_reviewed_by' => $actor->id, 'public_evidence_reviewed_at' => now(), 'visibility' => 'internal', 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $url = route('support.funds.impact.evidence', 'ORB-IMP-PRIVATE-TEST');
        $this->get($url)->assertNotFound();
        DB::table('fund_impact_records')->where('id', $id)->update(['visibility' => 'public', 'verified_at' => now()]);
        $this->get($url)->assertOk()->assertSee('SAFE_PUBLIC_IMPACT')->assertDontSee('PRIVATE_BANK_DETAILS');
        $this->get(route('support.funds.show', $donation->campaign))->assertOk()->assertSee('Educational impact')->assertDontSee('Private applicant details');
        DB::table('fund_impact_records')->where('id', $id)->update(['visibility' => 'internal']);
        $this->get($url)->assertNotFound();
    }

    public function test_guest_can_follow_and_correct_only_a_signed_contribution_and_get_private_receipt(): void
    {
        Storage::fake('local');
        Queue::fake();
        SupportModuleSetting::create(['module' => 'finance', 'options' => ['enabled' => true, 'dual_approval' => false]]);
        $donation = $this->donation();
        $donation->update(['status' => 'needs_update']);
        $url = URL::temporarySignedRoute('support.funds.guest.status', now()->addDays(7), ['reference' => $donation->reference]);
        $this->get(route('support.funds.guest.status', $donation->reference))->assertForbidden();
        $this->get($url)->assertOk()->assertSee($donation->reference);
        $update = URL::temporarySignedRoute('support.funds.guest.update', now()->addMinutes(30), ['donation' => $donation]);
        $this->post($update, ['update_key' => (string) Str::uuid(), 'amount' => '600', 'transaction_reference' => 'UPDATED-GUEST-REFERENCE', 'transfer_date' => today()->toDateString(), 'evidence' => UploadedFile::fake()->create('transfer.pdf', 30, 'application/pdf')])->assertRedirect();
        $this->assertSame('pending_review', $donation->fresh()->status);
        $actor = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        app(FundWorkflow::class)->approve($donation, $actor, '600', '1');
        $reference = DB::table('fund_receipts')->value('reference');
        $signedReceipt = URL::temporarySignedRoute('support.funds.receipt', now()->addMinutes(30), ['reference' => $reference]);
        $this->get($signedReceipt)->assertOk()->assertSee('Private Donor')->assertSee('UPDATED-GUEST-REFERENCE');
        $this->get(route('support.funds.receipt', $reference))->assertOk()->assertDontSee('Private Donor')->assertDontSee('UPDATED-GUEST-REFERENCE');
        $this->travel(8)->days();
        $this->get($url)->assertForbidden();
        $this->get($signedReceipt)->assertOk()->assertDontSee('Private Donor');
    }
}
