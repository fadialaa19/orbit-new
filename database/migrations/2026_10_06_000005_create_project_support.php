<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_module_settings', function (Blueprint $table) {
            $table->id();
            $table->string('module')->unique();
            $table->json('options');
            $table->timestamps();
        });
        Schema::create('project_application_rounds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('project_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('submission_key')->unique();
            $table->foreignId('round_id')->nullable()->constrained('project_application_rounds')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('applicant_name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable()->index();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->string('preferred_contact')->nullable();
            $table->string('project_name')->nullable()->index();
            $table->string('sector')->nullable();
            $table->string('stage')->nullable();
            $table->unsignedInteger('team_size')->nullable();
            $table->unsignedInteger('start_year')->nullable();
            $table->text('description')->nullable();
            $table->text('problem')->nullable();
            $table->text('target_audience')->nullable();
            $table->json('links')->nullable();
            $table->json('traction')->nullable();
            $table->json('requested_support')->nullable();
            $table->text('why_orbit')->nullable();
            $table->text('desired_outcome')->nullable();
            $table->text('success_metric')->nullable();
            $table->text('main_challenge')->nullable();
            $table->string('referral_source')->nullable();
            $table->boolean('showcase_contact_consent')->default(false);
            $table->timestamp('consented_at')->nullable();
            $table->string('status')->default('draft')->index();
            $table->string('priority')->default('normal');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->json('tags')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('decision_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decision_at')->nullable();
            $table->foreignId('merged_into_id')->nullable()->constrained('project_applications')->nullOnDelete();
            $table->string('draft_token_hash', 64)->nullable()->unique();
            $table->timestamp('draft_expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('project_application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('project_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('project_application_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('project_applications')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
        Schema::create('project_application_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('project_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
        Schema::create('project_application_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('project_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('scores');
            $table->text('note')->nullable();
            $table->unique(['application_id', 'user_id']);
            $table->timestamps();
        });
        Schema::create('project_contact_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('project_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method');
            $table->text('summary');
            $table->timestamp('contacted_at');
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamps();
        });
        Schema::create('supported_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('project_applications')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('active');
            $table->json('objectives')->nullable();
            $table->json('outcome_metrics')->nullable();
            $table->text('next_step')->nullable();
            $table->text('outcome_summary')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('supported_project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supported_project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status')->default('planned');
            $table->text('outcome')->nullable();
            $table->timestamps();
        });
        Schema::create('supported_project_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supported_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->text('description');
            $table->string('related_organization')->nullable();
            $table->text('result')->nullable();
            $table->date('activity_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['supported_project_activities', 'supported_project_milestones', 'supported_projects', 'project_contact_logs', 'project_application_reviews', 'project_application_events', 'project_application_attachments', 'project_application_notes', 'project_applications', 'project_application_rounds', 'support_module_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
