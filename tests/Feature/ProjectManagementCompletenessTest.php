<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectApplicantController;
use App\Jobs\ApplyProjectAutomations;
use App\Jobs\DeliverProjectIntegration;
use App\Jobs\SendProjectEmail;
use App\Models\ProjectApplication;
use App\Models\ProjectIntegration;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use App\Services\PrivateSupportStorage;
use App\Services\ProjectAnalytics;
use App\Services\ProjectWebhookEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProjectManagementCompletenessTest extends TestCase
{
    use RefreshDatabase;

    private function application(array $attributes = []): ProjectApplication
    {
        return ProjectApplication::create(array_replace(['reference' => 'ORB-P-'.Str::uuid(), 'submission_key' => Str::uuid(), 'project_name' => 'Learning project', 'applicant_name' => 'Applicant', 'email' => 'applicant@example.test', 'status' => 'new', 'priority' => 'normal', 'sector' => 'Education', 'stage' => 'MVP', 'country' => 'Palestine', 'tags' => ['education'], 'requested_support' => ['Mentorship'], 'submitted_at' => now()->subDays(2)], $attributes));
    }

    public function test_outcomes_use_latest_measurement_and_keep_currencies_and_reviewer_scope_separate(): void
    {
        Queue::fake();
        $manager = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $reviewer = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['project-review']]);
        $application = $this->application(['status' => 'accepted', 'assigned_to' => $reviewer->id]);
        DB::table('supported_projects')->insert(['application_id' => $application->id, 'status' => 'active', 'owner_id' => $manager->id, 'objectives' => '[]', 'outcome_metrics' => '[]', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $payload = ['metric' => 'beneficiaries', 'unit' => 'count', 'before_value' => '10', 'after_value' => '25', 'measured_at' => today()->toDateString(), 'evidence_notes' => 'Verified participant register'];
        $this->actingAs($reviewer)->post(route('admin.projects.outcomes.store', $application), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('admin.projects.outcomes.store', $application), array_replace($payload, ['after_value' => '30']))->assertRedirect()->assertSessionHasNoErrors();
        foreach (['USD', 'ILS'] as $currency) {
            $this->post(route('admin.projects.outcomes.store', $application), array_replace($payload, ['metric' => 'funding_raised', 'unit' => $currency]))->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->post(route('admin.projects.outcomes.store', $application), array_replace($payload, ['metric' => 'funding_raised']))->assertSessionHasErrors('unit');
        $this->post(route('admin.projects.activities.store', $application), ['type' => 'investor_introduction', 'description' => 'Investor meeting arranged', 'activity_date' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $response = $this->get(route('admin.projects.index'))->assertOk();
        $metrics = $response->viewData('outcomeMetrics');
        $this->assertCount(3, $metrics);
        $this->assertEquals(30, $metrics->firstWhere('metric', 'beneficiaries')->measured);
        $this->assertEquals(20, $metrics->firstWhere('metric', 'beneficiaries')->change_value);
        $this->assertEquals(1, $response->viewData('activityMetrics')['investor_introduction']);
        $application->update(['assigned_to' => null]);
        $this->post(route('admin.projects.outcomes.store', $application), $payload)->assertForbidden();
        $this->get(route('admin.projects.index'))->assertOk()->assertViewHas('outcomeMetrics', fn ($values) => $values->isEmpty());
    }

    public function test_kanban_moves_require_manager_reason_and_current_state_and_named_mentions_respect_access(): void
    {
        Queue::fake();
        Notification::fake();
        $manager = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'name' => 'Sara Manager']);
        $reviewer = User::factory()->create(['role' => 'admin', 'status' => 'active', 'name' => 'Khaled Reviewer', 'permissions' => ['project-review']]);
        $outsider = User::factory()->create(['role' => 'admin', 'status' => 'active', 'name' => 'Private Reviewer', 'permissions' => ['project-review']]);
        $record = $this->application(['assigned_to' => $reviewer->id]);
        $this->actingAs($reviewer)->postJson(route('admin.projects.move', $record), ['status' => 'under_review', 'from_status' => 'new'])->assertForbidden();
        $this->actingAs($manager)->postJson(route('admin.projects.move', $record), ['status' => 'accepted', 'from_status' => 'new'])->assertUnprocessable();
        $this->postJson(route('admin.projects.move', $record), ['status' => 'under_review', 'from_status' => 'new'])->assertOk()->assertJsonPath('status', 'under_review');
        $this->postJson(route('admin.projects.move', $record), ['status' => 'contacted', 'from_status' => 'new'])->assertStatus(409);
        $this->assertSame('under_review', $record->fresh()->status);
        $this->assertDatabaseHas('project_application_events', ['application_id' => $record->id, 'event' => 'workflow_updated']);
        $this->post(route('admin.projects.notes.store', $record), ['body' => 'Discuss with @Khaled and @Sara and @Private'])->assertRedirect();
        Notification::assertSentTo([$manager, $reviewer], SupportWorkflowNotification::class);
        Notification::assertNotSentTo($outsider, SupportWorkflowNotification::class);
        $this->assertEquals(2, $record->events()->where('event', 'mentioned')->count());
    }

    public function test_combined_filters_and_selected_exports_do_not_leak_reviewer_records(): void
    {
        $reviewer = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['project-review', 'project-export']]);
        $round = DB::table('project_application_rounds')->insertGetId(['name' => 'October', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $visible = $this->application(['assigned_to' => $reviewer->id, 'round_id' => $round]);
        $private = $this->application(['project_name' => 'Private project', 'assigned_to' => null]);
        $parameters = ['stage' => 'MVP', 'tag' => 'education', 'support_type' => 'Mentorship', 'round_id' => $round, 'from' => now()->subDays(3)->toDateString(), 'to' => now()->toDateString()];
        $this->actingAs($reviewer)->get(route('admin.projects.index', $parameters))->assertOk()->assertSee($visible->reference)->assertDontSee($private->reference);
        $response = $this->get(route('admin.projects.export', ['ids' => $visible->id.','.$private->id]));
        $csv = $response->streamedContent();
        $this->assertStringContainsString($visible->reference, $csv);
        $this->assertStringNotContainsString($private->reference, $csv);
    }

    public function test_bulk_changes_require_management_and_confirmation_and_preserve_archive_state(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $record = $this->application(['status' => 'under_review']);
        $payload = ['ids' => [$record->id], 'action' => 'archive', 'reason' => 'Completed review', 'confirmed' => 1];
        $this->actingAs($admin)->post(route('admin.projects.bulk'), array_diff_key($payload, ['confirmed' => true]))->assertSessionHasErrors('confirmed');
        $this->post(route('admin.projects.bulk'), $payload)->assertRedirect();
        $this->assertSame('archived', $record->fresh()->status);
        $this->post(route('admin.projects.bulk'), array_replace($payload, ['action' => 'restore']))->assertRedirect();
        $this->assertSame('under_review', $record->fresh()->status);
        $reviewer = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['project-review']]);
        $this->actingAs($reviewer)->post(route('admin.projects.bulk'), $payload)->assertForbidden();
    }

    public function test_saved_views_are_owned_and_hard_delete_needs_principal_password_and_name(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => Hash::make('QA-Password-123!')]);
        $record = $this->application();
        $this->actingAs($admin)->post(route('admin.projects.views.store'), ['name' => 'My filters', 'filters' => ['stage' => 'MVP', 'country' => 'Palestine']])->assertRedirect();
        $view = DB::table('project_saved_views')->first();
        $other = User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['project-review']]);
        $this->actingAs($other)->delete(route('admin.projects.views.destroy', $view->id))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.projects.destroy', $record), ['confirmation' => 'wrong', 'reason' => 'Privacy removal', 'password' => 'QA-Password-123!'])->assertSessionHasErrors('confirmation');
        $this->delete(route('admin.projects.destroy', $record), ['confirmation' => $record->project_name, 'reason' => 'Privacy removal', 'password' => 'QA-Password-123!'])->assertRedirect(route('admin.projects.index'));
        $this->assertDatabaseMissing('project_applications', ['id' => $record->id]);
        $this->assertDatabaseHas('project_deletion_audits', ['reference' => $record->reference, 'user_id' => $admin->id]);
    }

    public function test_analytics_use_first_review_and_decision_and_count_support_types(): void
    {
        $record = $this->application(['submitted_at' => now()->subHours(10), 'decision_at' => now()->subHours(2)]);
        $record->events()->create(['event' => 'review_completed', 'created_at' => now()->subHours(7)]);
        $result = app(ProjectAnalytics::class)->summarize(ProjectApplication::query());
        $this->assertEqualsWithDelta(3, $result['first_review_hours'], .02);
        $this->assertEqualsWithDelta(8, $result['decision_hours'], .02);
        $this->assertSame(1, $result['support_types']['Mentorship']);
    }

    public function test_applicant_status_links_are_signed_private_and_expire(): void
    {
        Queue::fake();
        $record = $this->application(['status' => 'needs_information', 'decision_reason' => 'Internal sensitive decision']);
        $record->notes()->create(['body' => 'Reviewer private note']);
        $url = ProjectApplicantController::statusUrl($record);
        $this->get(route('support.projects.status', $record->reference))->assertForbidden();
        $this->get($url)->assertOk()->assertSee($record->reference)->assertDontSee('Internal sensitive decision')->assertDontSee('Reviewer private note')->assertHeader('Cache-Control', 'no-store, private');
        $reply = URL::temporarySignedRoute('support.projects.status.reply', now()->addMinutes(30), ['application' => $record->reference]);
        $this->post($reply, ['body' => 'Our updated user count is 150'])->assertRedirect();
        $this->assertDatabaseHas('project_applicant_messages', ['application_id' => $record->id, 'body' => 'Our updated user count is 150']);
        $record->update(['status' => 'accepted']);
        $this->post($reply, ['body' => 'Should not be accepted'])->assertNotFound();
        $this->travel(8)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_status_link_requests_do_not_reveal_matching_email_addresses(): void
    {
        Queue::fake();
        $record = $this->application();
        $invalid = $this->post(route('support.projects.status.link'), ['reference' => $record->reference, 'email' => 'wrong@example.test'])->assertRedirect();
        $message = session('success');
        Queue::assertNothingPushed();
        $this->post(route('support.projects.status.link'), ['reference' => $record->reference, 'email' => $record->email])->assertRedirect()->assertSessionHas('success', $message);
        Queue::assertPushed(SendProjectEmail::class, fn ($job) => $job->applicationId === $record->id);
    }

    public function test_automation_matches_conditions_and_cannot_repeat_or_decide_acceptance(): void
    {
        Queue::fake();
        $reviewer = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $record = $this->application();
        $rule = DB::table('project_automation_rules')->insertGetId(['name' => 'Education follow-up', 'trigger' => 'submitted', 'conditions' => json_encode(['sector' => 'Education']), 'actions' => json_encode(['priority' => 'urgent', 'tag' => 'follow-up', 'assigned_to' => $reviewer->id, 'follow_up_days' => 2]), 'is_active' => true, 'created_by' => $reviewer->id, 'created_at' => now(), 'updated_at' => now()]);
        $event = $record->events()->create(['event' => 'submitted']);
        $job = new ApplyProjectAutomations($event->id);
        $job->handle();
        $job->handle();
        $this->assertDatabaseCount('project_automation_runs', 1);
        $this->assertSame('new', $record->fresh()->status);
        $this->assertSame('urgent', $record->fresh()->priority);
        $this->assertSame($reviewer->id, $record->fresh()->assigned_to);
        $this->assertContains('follow-up', $record->fresh()->tags);
        $this->assertSame(1, $record->events()->where('event', 'automation_applied')->count());
        $other = $this->application(['sector' => 'Health']);
        (new ApplyProjectAutomations($other->events()->create(['event' => 'submitted'])->id))->handle();
        $this->assertSame('normal', $other->fresh()->priority);
        $this->assertDatabaseCount('project_automation_runs', 1);
    }

    public function test_private_project_download_requires_signature_and_assigned_reviewer(): void
    {
        Storage::fake('local');
        $reviewer = User::factory()->create(['role' => 'support_admin', 'status' => 'active', 'permissions' => ['project-review']]);
        $record = $this->application(['assigned_to' => $reviewer->id]);
        PrivateSupportStorage::disk()->put('private/project.pdf', 'PRIVATE_PROJECT');
        $file = $record->attachments()->create(['storage_path' => 'private/project.pdf', 'original_name' => 'project.pdf', 'mime_type' => 'application/pdf', 'size' => 15]);
        $this->actingAs($reviewer)->get(route('admin.projects.attachments.download', [$record, $file]))->assertForbidden();
        $url = URL::temporarySignedRoute('admin.projects.attachments.download', now()->addMinutes(10), ['application' => $record, 'attachment' => $file]);
        $this->get($url)->assertOk();
        $record->update(['assigned_to' => null]);
        $this->get($url)->assertForbidden();
    }

    public function test_crm_webhook_is_signed_idempotent_and_excludes_private_applicant_data(): void
    {
        Queue::fake();
        Http::fake(['https://8.8.8.8/orbit' => Http::response(['ok' => true])]);
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $integration = ProjectIntegration::create(['name' => 'Test CRM', 'url' => 'https://8.8.8.8/orbit', 'secret' => 'test-secret', 'is_active' => true, 'created_by' => $admin->id]);
        $record = $this->application(['phone' => 'PRIVATE_PHONE']);
        $record->notes()->create(['body' => 'PRIVATE_INTERNAL_NOTE']);
        $event = $record->events()->create(['event' => 'submitted']);
        $job = new DeliverProjectIntegration($event->id, $integration->id);
        $job->handle();
        $job->handle();
        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($record) {
            $this->assertStringNotContainsString('PRIVATE_PHONE', $request->body());
            $this->assertStringNotContainsString('PRIVATE_INTERNAL_NOTE', $request->body());
            $this->assertStringNotContainsString($record->email, $request->body());
            $this->assertSame('sha256='.hash_hmac('sha256', $request->body(), 'test-secret'), $request->header('X-Orbit-Signature')[0]);

            return $request['application']['reference'] === $record->reference;
        });
        $this->assertDatabaseHas('project_integration_deliveries', ['integration_id' => $integration->id, 'event_id' => $event->id, 'status' => 'delivered', 'attempts' => 1]);
        $this->assertNotSame('test-secret', DB::table('project_integrations')->value('secret'));
        $this->assertArrayNotHasKey('secret', $integration->toArray());
        $this->expectException(ValidationException::class);
        ProjectWebhookEndpoint::resolve('https://127.0.0.1/private');
    }

    public function test_round_specific_link_honors_its_own_window_even_when_another_round_is_open(): void
    {
        Queue::fake();
        SupportModuleSetting::create(['module' => 'projects', 'options' => ['enabled' => true, 'applications_open' => true]]);
        $closed = DB::table('project_application_rounds')->insertGetId(['name' => 'Closed round', 'slug' => 'closed-round', 'description' => 'Closed round details', 'is_active' => true, 'closes_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('project_application_rounds')->insert(['name' => 'Open round', 'slug' => 'open-round', 'description' => 'Open round details', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->get(route('support.projects.round', 'closed-round'))->assertOk()->assertSee('Closed round details')->assertDontSee('id="project-form"', false);
        $this->get(route('support.projects.round', 'open-round'))->assertOk()->assertSee('Open round details')->assertSee('id="project-form"', false);
        $this->post(route('support.projects.store'), ['email' => 'applicant@example.test', 'submission_key' => Str::uuid()->toString(), 'round_id' => $closed, 'action' => 'draft'])->assertForbidden();
        $this->assertDatabaseCount('project_applications', 0);
    }
}
