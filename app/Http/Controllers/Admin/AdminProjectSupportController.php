<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProjectApplicantController;
use App\Jobs\DeletePrivateFiles;
use App\Jobs\SendProjectEmail;
use App\Models\ProjectApplication;
use App\Models\ProjectApplicationAttachment;
use App\Models\ProjectIntegration;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use App\Services\FundMoney;
use App\Services\PrivateSupportStorage;
use App\Services\ProjectAnalytics;
use App\Services\ProjectConfigurationAudit;
use App\Services\SpreadsheetExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProjectSupportController extends Controller
{
    public const STATUSES = ['new', 'under_review', 'needs_information', 'contacted', 'on_hold', 'accepted', 'rejected', 'archived'];

    public const ACTIVITY_TYPES = ['mentoring', 'partner_introduction', 'investor_introduction', 'funding_opportunity', 'marketing', 'content_publication', 'technical', 'product_review', 'event_invitation', 'introduction', 'partnership', 'funding', 'other'];

    public const OUTCOME_METRICS = ['users', 'customers', 'partnerships', 'funding_raised', 'introductions', 'content_reach', 'program_applications', 'jobs', 'beneficiaries', 'other'];

    private function manager(): bool
    {
        return auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? [], true);
    }

    private function statuses(): array
    {
        return array_values(array_unique([...self::STATUSES, ...SupportModuleSetting::options('projects')['statuses']]));
    }

    private function authorizeApplication(ProjectApplication $application): void
    {
        abort_unless($this->manager() || (int) $application->assigned_to === (int) auth()->id(), 403);
    }

    private function query(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:500', 'status' => 'nullable|string|max:100', 'sector' => 'nullable|string|max:100', 'stage' => 'nullable|string|max:100', 'tag' => 'nullable|string|max:100', 'support_type' => 'nullable|string|max:100', 'round_id' => 'nullable|integer', 'reviewer' => 'nullable|integer', 'country' => 'nullable|string|max:100', 'priority' => 'nullable|string|max:100', 'from' => 'nullable|date', 'to' => 'nullable|date', 'ids' => 'nullable|string|max:2000', 'sort' => 'nullable|in:newest,oldest,updated,follow_up,priority,score']);

        return ProjectApplication::with('reviewer')->where('status', '!=', 'draft')
            ->when(! $this->manager(), fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->orWhereJsonContains('tags', $request->input('q'))->orWhere('links->website', 'like', '%'.$request->input('q').'%');
                foreach (['reference', 'project_name', 'applicant_name', 'email', 'phone', 'description'] as $field) {
                    $q->orWhere($field, 'like', '%'.$request->input('q').'%');
                }
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when(! $request->filled('status'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('sector'), fn ($q) => $q->where('sector', $request->sector))
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->stage))
            ->when($request->filled('tag'), fn ($q) => $q->whereJsonContains('tags', $request->tag))
            ->when($request->filled('support_type'), fn ($q) => $q->whereJsonContains('requested_support', $request->support_type))
            ->when($request->filled('round_id'), fn ($q) => $q->where('round_id', $request->round_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('submitted_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('submitted_at', '<=', $request->to))
            ->when($request->filled('ids'), fn ($q) => $q->whereIn('id', array_slice(array_filter(explode(',', $request->string('ids'))), 0, 200)))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('reviewer'), fn ($q) => $q->where('assigned_to', $request->reviewer))
            ->when($request->filled('country'), fn ($q) => $q->where('country', $request->country))
            ->when($request->boolean('follow_up'), fn ($q) => $q->where('follow_up_at', '<=', now()))
            ->when($request->input('sort') === 'oldest', fn ($q) => $q->oldest())
            ->when($request->input('sort') === 'updated', fn ($q) => $q->latest('updated_at'))
            ->when($request->input('sort') === 'follow_up', fn ($q) => $q->orderByRaw('CASE WHEN follow_up_at IS NULL THEN 1 ELSE 0 END')->orderBy('follow_up_at'))
            ->when($request->input('sort') === 'priority', fn ($q) => $q->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END"))
            ->when($request->input('sort') === 'score', fn ($q) => $q->withAvg('reviews', 'total_score')->orderByDesc('reviews_avg_total_score'))
            ->latest('id');
    }

    public function index(Request $request)
    {
        $applications = $this->query($request)->paginate(20)->withQueryString();
        $options = SupportModuleSetting::options('projects');
        $statuses = $this->statuses();
        $stats = $this->query(new Request)->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $rounds = DB::table('project_application_rounds')->latest('id')->get();
        $visibleIds = ProjectApplication::whereNotIn('status', ['draft', 'merged'])->when(! $this->manager(), fn ($q) => $q->where('assigned_to', auth()->id()))->select('id');
        $supportedQuery = DB::table('supported_projects')->whereIn('application_id', $visibleIds);
        $impactStats = ['supported' => (clone $supportedQuery)->count(), 'completed' => (clone $supportedQuery)->whereIn('status', ['completed', 'closed'])->count(), 'activities' => DB::table('supported_project_activities')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->count(), 'milestones' => DB::table('supported_project_milestones')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->where('status', 'completed')->count()];
        $impactStats['active'] = (clone $supportedQuery)->where('status', 'active')->count();
        $activityMetrics = DB::table('supported_project_activities')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');
        // Only the latest measurement of each metric per project contributes; different units never mix.
        $latestMeasurements = DB::table('project_outcome_measurements')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->selectRaw('MAX(id)')->groupBy('supported_project_id', 'metric', 'unit');
        $outcomeMetrics = DB::table('project_outcome_measurements')->whereIn('id', $latestMeasurements)->selectRaw('metric, unit, SUM(before_value) as baseline, SUM(after_value) as measured, SUM(after_value - before_value) as change_value')->groupBy('metric', 'unit')->get();
        $analytics = app(ProjectAnalytics::class)->summarize($this->query($request)->reorder());
        $integrations = auth()->user()->isSuperAdmin() ? ProjectIntegration::latest()->get() : collect();
        $integrationDeliveries = auth()->user()->isSuperAdmin() ? DB::table('project_integration_deliveries')->join('project_integrations', 'project_integrations.id', '=', 'project_integration_deliveries.integration_id')->select('project_integration_deliveries.*', 'project_integrations.name')->latest('project_integration_deliveries.id')->limit(50)->get() : collect();
        $automationRules = auth()->user()->isSuperAdmin() ? DB::table('project_automation_rules')->latest('id')->get() : collect();
        $configurationEvents = auth()->user()->isSuperAdmin() ? DB::table('project_configuration_events')->leftJoin('users', 'users.id', '=', 'project_configuration_events.user_id')->select('project_configuration_events.*', 'users.name as actor_name')->latest('project_configuration_events.id')->limit(100)->get() : collect();
        $savedViews = DB::table('project_saved_views')->where('user_id', auth()->id())->latest()->get();
        $reviewers = User::admins()->where('status', 'active')->get(['id', 'name']);

        return view('support.projects.admin-index', compact('configurationEvents', 'activityMetrics', 'outcomeMetrics', 'integrations', 'integrationDeliveries', 'automationRules', 'applications', 'options', 'statuses', 'stats', 'rounds', 'impactStats', 'analytics', 'savedViews', 'reviewers'));
    }

    public function show(ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $application->events()->create(['user_id' => auth()->id(), 'event' => 'viewed']);
        $application->load(['notes.author', 'attachments', 'events']);
        $reviewers = User::admins()->where('status', 'active')->get(['id', 'name']);
        $statuses = $this->statuses();
        $duplicates = ProjectApplication::whereKeyNot($application->id)->whereNotIn('status', ['draft', 'merged'])
            ->when(! $this->manager(), fn ($q) => $q->where('assigned_to', auth()->id()))
            ->where(function ($query) use ($application) {
                $query->whereRaw('1 = 0');
                foreach (['email', 'phone', 'project_name'] as $field) {
                    if (filled($application->$field)) {
                        $query->orWhere($field, $application->$field);
                    }
                }
                foreach ($application->links ?? [] as $key => $url) {
                    if (filled($url) && preg_match('/^[a-z_]+$/', $key)) {
                        $query->orWhere('links->'.$key, $url);
                    }
                }
            })->get(['id', 'reference']);
        $reviews = DB::table('project_application_reviews')->where('application_id', $application->id)->get();
        $contacts = DB::table('project_contact_logs')->where('application_id', $application->id)->latest('contacted_at')->get();
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->first();
        $milestones = $supported ? DB::table('supported_project_milestones')->where('supported_project_id', $supported->id)->get() : collect();
        $activities = $supported ? DB::table('supported_project_activities')->leftJoin('users', 'users.id', '=', 'supported_project_activities.user_id')->where('supported_project_id', $supported->id)->select('supported_project_activities.*', 'users.name as performer_name')->latest('activity_date')->get() : collect();
        $measurements = $supported ? DB::table('project_outcome_measurements')->where('supported_project_id', $supported->id)->latest('id')->get() : collect();

        return view('support.projects.admin-show', compact('measurements', 'application', 'reviewers', 'statuses', 'duplicates', 'reviews', 'contacts', 'supported', 'milestones', 'activities'));
    }

    public function update(Request $request, ProjectApplication $application)
    {
        abort_unless($this->manager(), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in($this->statuses())], 'priority' => ['required', Rule::in(SupportModuleSetting::options('projects')['priorities'])],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin', 'admin'])->where('status', 'active')],
            'follow_up_at' => 'nullable|date', 'decision_reason' => 'nullable|string|max:3000', 'tags_text' => 'nullable|string|max:1000',
        ]);
        if (! empty($data['assigned_to'])) {
            $reviewer = User::find($data['assigned_to']);
            if (! $reviewer || (! $reviewer->isSuperAdmin() && ! array_intersect(['project-support', 'project-review'], $reviewer->permissions ?? []))) {
                throw ValidationException::withMessages(['assigned_to' => __('Choose an active project reviewer.')]);
            }
        }
        if (in_array($data['status'], ['accepted', 'rejected', 'on_hold'], true) && blank($data['decision_reason'] ?? null)) {
            return back()->withErrors(['decision_reason' => __('سبب القرار مطلوب')]);
        }
        abort_if($application->status === 'merged', 422);
        DB::transaction(function () use ($application, $data) {
            $application = ProjectApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_if($application->status === 'merged', 422);
            $before = $application->only(['status', 'assigned_to', 'priority']);
            $data['tags'] = array_values(array_filter(array_map('trim', explode(',', $data['tags_text'] ?? ''))));
            unset($data['tags_text']);
            if ($data['status'] === 'archived' && ! $application->archived_at) {
                $data += ['previous_status' => $application->status, 'archived_at' => now(), 'archived_by' => auth()->id()];
            } elseif ($application->archived_at && $data['status'] !== 'archived') {
                $data += ['archived_at' => null, 'archived_by' => null];
            }
            if (in_array($data['status'], ['accepted', 'rejected', 'on_hold'], true)) {
                $data += ['decision_by' => auth()->id(), 'decision_at' => now()];
            }
            $application->update($data);
            if ($application->assigned_to && (int) $before['assigned_to'] !== (int) $application->assigned_to) {
                $reviewer = User::find($application->assigned_to);
                if ($reviewer && ($reviewer->isSuperAdmin() || in_array('project-support', $reviewer->permissions ?? [], true) || in_array('project-review', $reviewer->permissions ?? [], true))) {
                    $reviewer->notify(new SupportWorkflowNotification(__('Project assigned'), $application->reference, route('admin.projects.show', $application)));
                }
            }
            $application->events()->create(['user_id' => auth()->id(), 'event' => 'workflow_updated', 'metadata' => ['before' => $before, 'after' => $application->only(['status', 'assigned_to', 'priority']), 'reason' => $data['decision_reason'] ?? null]]);
            if ($before['status'] !== $application->status && in_array($application->status, ['accepted', 'rejected', 'needs_information'], true)) {
                $options = SupportModuleSetting::options('projects');
                $key = ['accepted' => 'accepted_email_body', 'rejected' => 'rejected_email_body', 'needs_information' => 'information_email_body'][$application->status];
                $template = $options[$key] ?? ('Orbit — {reference}: {status}');
                if (($options['notification_email'] ?? true) && filled($template)) {
                    $tokens = ['{reference}' => $application->reference, '{name}' => $application->applicant_name ?? '', '{project}' => $application->project_name ?? '', '{status}' => __(str_replace('_', ' ', $application->status)), '{status_url}' => ProjectApplicantController::statusUrl($application)];
                    SendProjectEmail::dispatch($application->id, 'Orbit — '.$application->reference, strtr($template, $tokens)."\n".$tokens['{status_url}'])->onConnection('database');
                }
            }
        });

        return back()->with('success', __('تم تحديث الطلب'));
    }

    public function note(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $application->notes()->create($data + ['user_id' => auth()->id()]);
        $application->events()->create(['event' => 'note_added', 'user_id' => auth()->id()]);
        preg_match_all('/@\[([0-9]+)\]/', $data['body'], $mentions);
        foreach (User::admins()->where('status', 'active')->get() as $user) {
            if (! $user->isSuperAdmin() && ! in_array('project-support', $user->permissions ?? []) && ((int) $application->assigned_to !== (int) $user->id || ! in_array('project-review', $user->permissions ?? []))) {
                continue;
            }
            $names = array_unique([$user->name, explode(' ', trim($user->name))[0]]);
            $named = collect($names)->contains(fn ($name) => preg_match('/@'.preg_quote($name, '/').'(?![\pL\pN_])/ui', $data['body']));
            if (! in_array((string) $user->id, $mentions[1], true) && ! $named) {
                continue;
            }
            $user->notify(new SupportWorkflowNotification(__('Project mention'), $application->reference, route('admin.projects.show', $application)));
            $application->events()->create(['event' => 'mentioned', 'user_id' => auth()->id(), 'metadata' => ['mentioned_user_id' => $user->id]]);
        }

        return back()->with('success', __('تم إضافة الملاحظة الداخلية'));
    }

    public function move(Request $request, ProjectApplication $application)
    {
        abort_unless($this->manager(), 403);
        $data = $request->validate(['status' => ['required', Rule::in($this->statuses())], 'from_status' => 'required|string|max:100', 'decision_reason' => 'nullable|string|max:3000']);
        if (in_array($data['status'], ['accepted', 'rejected', 'on_hold'], true) && blank($data['decision_reason'] ?? null)) {
            throw ValidationException::withMessages(['decision_reason' => __('سبب القرار مطلوب')]);
        }
        DB::transaction(function () use ($request, $application, $data) {
            $record = ProjectApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_if($record->status !== $data['from_status'] || $record->archived_at, 409, __('The project changed. Refresh the board before moving it.'));
            $request->merge(['priority' => $record->priority, 'assigned_to' => $record->assigned_to, 'follow_up_at' => $record->follow_up_at?->toDateTimeString(), 'tags_text' => implode(', ', $record->tags ?? []), 'decision_reason' => $data['decision_reason'] ?? $record->decision_reason]);
            $this->update($request, $record);
        }, 3);

        return response()->json(['status' => $data['status'], 'label' => __(str_replace('_', ' ', $data['status']))]);
    }

    public function review(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $data = $request->validate(['scores' => 'required|array|size:6', 'scores.*' => 'required|integer|min:0|max:5', 'note' => 'nullable|string|max:3000']);
        $application->reviews()->updateOrCreate(['user_id' => auth()->id()], ['scores' => $data['scores'], 'total_score' => array_sum($data['scores']), 'note' => $data['note'] ?? null]);
        $application->events()->create(['event' => 'review_completed', 'user_id' => auth()->id()]);

        return back()->with('success', __('تم حفظ التقييم الداخلي'));
    }

    public function contact(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $data = $request->validate(['method' => 'required|in:email,whatsapp,phone,meeting,other', 'summary' => 'required|string|max:3000', 'contacted_at' => 'required|date', 'follow_up_at' => 'nullable|date']);
        DB::table('project_contact_logs')->insert($data + ['application_id' => $application->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        $application->update(['follow_up_at' => $data['follow_up_at'] ?? null]);
        $application->events()->create(['event' => 'contacted', 'user_id' => auth()->id()]);

        return back()->with('success', __('تم حفظ سجل التواصل'));
    }

    public function download(ProjectApplication $application, ProjectApplicationAttachment $attachment)
    {
        $this->authorizeApplication($application);
        abort_unless($attachment->application_id === $application->id, 404);
        $application->events()->create(['event' => 'file_downloaded', 'user_id' => auth()->id(), 'metadata' => ['attachment_id' => $attachment->id]]);

        return PrivateSupportStorage::disk()->download($attachment->storage_path, $attachment->original_name);
    }

    public function settings(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'closed_message' => 'required|string|max:2000', 'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date',
            'sectors_text' => 'required|string|max:3000', 'stages_text' => 'required|string|max:3000', 'support_types_text' => 'required|string|max:3000',
            'warning_days' => 'required|integer|min:1|max:365', 'overdue_days' => 'required|integer|gte:warning_days|max:365',
            'confirmation_subject' => 'nullable|string|max:200', 'confirmation_body' => 'nullable|string|max:5000', 'draft_email_body' => 'nullable|string|max:5000',
            'statuses_text' => 'nullable|string|max:3000', 'priorities_text' => 'nullable|string|max:1000', 'tags_text' => 'nullable|string|max:3000',
            'required_fields' => 'nullable|array', 'required_fields.*' => [Rule::in(['applicant_name', 'phone', 'country', 'project_name', 'sector', 'stage', 'description', 'problem', 'target_audience', 'requested_support', 'why_orbit', 'desired_outcome', 'success_metric', 'main_challenge'])],
            'upload_extensions' => 'nullable|array|min:1', 'upload_extensions.*' => 'in:pdf,ppt,pptx,doc,docx,jpg,jpeg,png,webp', 'max_upload_kb' => 'nullable|integer|min:1|max:3072',
            'information_email_body' => 'nullable|string|max:5000', 'accepted_email_body' => 'nullable|string|max:5000', 'rejected_email_body' => 'nullable|string|max:5000',
        ]);
        if (filled($data['opens_at'] ?? null) && filled($data['closes_at'] ?? null) && Carbon::parse($data['closes_at'])->lte($data['opens_at'])) {
            throw ValidationException::withMessages(['closes_at' => __('The end date must be after the start date.')]);
        }
        foreach (['sectors', 'stages', 'support_types'] as $key) {
            $data[$key] = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r?\n/', $data[$key.'_text'])))));
            unset($data[$key.'_text']);
        }
        $data['enabled'] = $request->boolean('enabled');
        $this->validateRoundDates($data);
        $data['applications_open'] = $request->boolean('applications_open');
        $data['notification_email'] = $request->boolean('notification_email');
        foreach (['statuses', 'priorities', 'tags'] as $key) {
            if ($request->has($key.'_text')) {
                $values = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r?\n/', $request->input($key.'_text') ?? '')))));
                foreach ($values as $value) {
                    if (! preg_match('/^[\pL\pN _-]{1,100}$/u', $value) || in_array($value, ['draft', 'merged'], true)) {
                        throw ValidationException::withMessages([$key.'_text' => __('Invalid workflow option')]);
                    }
                }
                $data[$key] = match ($key) {
                    'statuses' => array_values(array_unique([...self::STATUSES, ...$values])), 'priorities' => array_values(array_unique(['low', 'normal', 'high', 'urgent', ...$values])), default => $values
                };
                if ($key === 'priorities' && ! $values) {
                    throw ValidationException::withMessages([$key.'_text' => __('Invalid workflow option')]);
                }
                unset($data[$key.'_text']);
            }
        }
        foreach (['upload_extensions', 'max_upload_kb'] as $key) {
            if (($data[$key] ?? null) === null) {
                unset($data[$key]);
            }
        }
        if ($request->boolean('configure_required_fields')) {
            $data['required_fields'] = $data['required_fields'] ?? [];
        }
        $before = SupportModuleSetting::options('projects');
        $data = array_replace($before, $data);
        DB::transaction(function () use ($before, $data) {
            SupportModuleSetting::updateOrCreate(['module' => 'projects'], ['options' => $data]);
            ProjectConfigurationAudit::record('settings_updated', 'settings', null, $before, $data);
        });

        return back()->with('success', __('تم حفظ إعدادات دعم المشاريع'));
    }

    public function export(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin() || in_array('project-export', auth()->user()->permissions ?? [], true), 403);
        $query = $this->query($request);
        if ($request->input('format') === 'xlsx') {
            $rows = (function () use ($query) {
                foreach ($query->lazy(200) as $row) {
                    $row->events()->create(['event' => 'exported', 'user_id' => auth()->id()]);
                    yield [$row->reference, $row->project_name, $row->applicant_name, $row->email, $row->phone, $row->status, $row->sector, $row->submitted_at];
                }
            })();

            return SpreadsheetExport::download(['Reference', 'Project', 'Applicant', 'Email', 'Phone', 'Status', 'Sector', 'Submitted'], $rows, 'orbit-projects.xlsx');
        }

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Reference', 'Project', 'Applicant', 'Email', 'Phone', 'Status', 'Sector', 'Submitted']);
            $query->chunk(200, function ($rows) use ($stream) {
                foreach ($rows as $row) {
                    $values = [$row->reference, $row->project_name, $row->applicant_name, $row->email, $row->phone, $row->status, $row->sector, $row->submitted_at];
                    fputcsv($stream, array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', (string) $value) ? "'".$value : $value, $values));
                    $row->events()->create(['event' => 'exported', 'user_id' => auth()->id()]);
                }
            });
            fclose($stream);
        }, 'orbit-projects.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function saveView(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'filters' => 'required|array']);
        abort_if(DB::table('project_saved_views')->where('user_id', auth()->id())->count() >= 50, 422);
        $filters = array_intersect_key($data['filters'], array_flip(['q', 'status', 'sector', 'stage', 'tag', 'support_type', 'round_id', 'from', 'to', 'priority', 'reviewer', 'country', 'follow_up', 'sort']));
        foreach ($filters as $value) {
            abort_if(! is_scalar($value) || strlen((string) $value) > 500, 422);
        }
        DB::table('project_saved_views')->insert(['user_id' => auth()->id(), 'name' => $data['name'], 'filters' => json_encode($filters), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', __('تم حفظ'));
    }

    public function deleteView(int $view)
    {
        abort_unless(DB::table('project_saved_views')->where('id', $view)->where('user_id', auth()->id())->delete(), 404);

        return back();
    }

    public function bulk(Request $request)
    {
        abort_unless($this->manager(), 403);
        $data = $request->validate(['ids' => 'required|array|min:1|max:200', 'ids.*' => 'required|integer|distinct', 'action' => 'required|in:assign,tag,status,archive,restore', 'reviewer' => 'nullable|integer|exists:users,id', 'tag' => 'nullable|string|max:100', 'status' => ['nullable', Rule::in($this->statuses())], 'reason' => 'required|string|max:2000', 'confirmed' => 'accepted']);
        if ($data['action'] === 'assign') {
            $reviewer = User::findOrFail($data['reviewer'] ?? 0);
            abort_unless($reviewer->isAdmin() && $reviewer->status === 'active' && ($reviewer->isSuperAdmin() || array_intersect(['project-support', 'project-review'], $reviewer->permissions ?? [])), 422);
        }
        if ($data['action'] === 'tag') {
            abort_if(blank($data['tag'] ?? null), 422);
        }
        if ($data['action'] === 'status') {
            abort_if(blank($data['status'] ?? null), 422);
        }
        DB::transaction(function () use ($data) {
            $records = ProjectApplication::whereIn('id', $data['ids'])->whereNotIn('status', ['draft', 'merged'])->lockForUpdate()->get();
            abort_unless($records->count() === count($data['ids']), 422);
            foreach ($records as $record) {
                $status = match ($data['action']) {
                    'archive' => 'archived', 'restore' => $record->previous_status ?: 'new', 'status' => $data['status'], default => $record->status
                };
                $tags = $record->tags ?? [];
                if ($data['action'] === 'tag') {
                    $tags = array_unique([...$tags, $data['tag']]);
                }
                $payload = ['status' => $status, 'priority' => $record->priority, 'assigned_to' => $data['action'] === 'assign' ? $data['reviewer'] : $record->assigned_to, 'follow_up_at' => $record->follow_up_at?->toIso8601String(), 'tags_text' => implode(',', $tags), 'decision_reason' => $data['reason']];
                $this->update(new Request($payload), $record);
                $record->events()->create(['event' => 'bulk_'.$data['action'], 'user_id' => auth()->id(), 'metadata' => ['reason' => $data['reason']]]);
            }
        });

        return back()->with('success', __('تم تحديث الطلب'));
    }

    public function destroy(Request $request, ProjectApplication $application)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate(['confirmation' => 'required|string', 'reason' => 'required|string|max:2000', 'password' => 'required|current_password']);
        if (! hash_equals((string) ($application->project_name ?: $application->reference), $data['confirmation'])) {
            throw ValidationException::withMessages(['confirmation' => __('اكتب اسم المشروع للتأكيد')]);
        }
        DB::transaction(function () use ($application, $data) {
            $record = ProjectApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $paths = $record->attachments()->pluck('storage_path')->all();
            DB::table('project_deletion_audits')->insert(['reference' => $record->reference, 'user_id' => auth()->id(), 'reason' => $data['reason'], 'created_at' => now()]);
            $record->delete();
            DeletePrivateFiles::dispatch($paths)->onConnection('database');
        });

        return redirect()->route('admin.projects.index')->with('success', __('تم الحذف'));
    }

    public function round(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate(['slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('project_application_rounds', 'slug')->ignore($round ?? null)], 'description' => 'nullable|string|max:5000', 'name' => 'required|string|max:255', 'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date']);
        $this->validateRoundDates($data);
        DB::transaction(function () use ($request, $data) {
            $values = $data + ['is_active' => $request->boolean('is_active'), 'created_at' => now(), 'updated_at' => now()];
            $id = DB::table('project_application_rounds')->insertGetId($values);
            ProjectConfigurationAudit::record('round_created', 'round', $id, null, $values);
        });

        return back()->with('success', __('Application round saved'));
    }

    public function updateRound(Request $request, int $round)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate(['slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', Rule::unique('project_application_rounds', 'slug')->ignore($round ?? null)], 'description' => 'nullable|string|max:5000', 'name' => 'required|string|max:255', 'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date']);
        $this->validateRoundDates($data);
        DB::transaction(function () use ($request, $round, $data) {
            $before = DB::table('project_application_rounds')->where('id', $round)->lockForUpdate()->firstOrFail();
            $values = $data + ['is_active' => $request->boolean('is_active'), 'updated_at' => now()];
            DB::table('project_application_rounds')->where('id', $round)->update($values);
            ProjectConfigurationAudit::record('round_updated', 'round', $round, (array) $before, $values);
        });

        return back()->with('success', __('Application round saved'));
    }

    public function merge(Request $request, ProjectApplication $application)
    {
        abort_unless($this->manager(), 403);
        $data = $request->validate(['target_id' => 'required|exists:project_applications,id', 'reason' => 'required|string|max:2000']);
        abort_if((int) $data['target_id'] === (int) $application->id, 422);
        DB::transaction(function () use ($application, $data) {
            $locked = ProjectApplication::whereIn('id', [$application->id, $data['target_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $locked[$application->id];
            $target = $locked[$data['target_id']];
            abort_if(in_array($source->status, ['draft', 'merged']) || in_array($target->status, ['draft', 'merged']) || DB::table('supported_projects')->where('application_id', $source->id)->exists(), 422);
            foreach (['project_application_notes', 'project_application_attachments', 'project_contact_logs'] as $table) {
                DB::table($table)->where('application_id', $source->id)->update(['application_id' => $target->id]);
            }
            $source->update(['previous_status' => $source->status, 'status' => 'merged', 'merged_into_id' => $target->id, 'archived_at' => now(), 'archived_by' => auth()->id()]);
            $metadata = ['source_id' => $source->id, 'target_id' => $target->id, 'reason' => $data['reason']];
            foreach ([$source, $target] as $row) {
                $row->events()->create(['event' => 'merged', 'user_id' => auth()->id(), 'metadata' => $metadata]);
            }
        });

        return redirect()->route('admin.projects.show', $data['target_id'])->with('success', __('Applications merged; original records preserved'));
    }

    public function support(Request $request, ProjectApplication $application)
    {
        abort_unless($this->manager() && $application->status === 'accepted', 403);
        $data = $request->validate(['status' => 'required|in:active,paused,completed,closed', 'objectives_text' => 'required|string|max:5000', 'outcome_metrics_text' => 'nullable|string|max:5000', 'next_step' => 'nullable|string|max:3000', 'outcome_summary' => 'nullable|string|max:5000']);
        $data['objectives'] = json_encode(array_filter(preg_split('/\r?\n/', $data['objectives_text'])));
        $data['outcome_metrics'] = json_encode(array_filter(preg_split('/\r?\n/', $data['outcome_metrics_text'] ?? '')));
        unset($data['objectives_text'], $data['outcome_metrics_text']);
        DB::transaction(function () use ($application, $data) {
            $application = ProjectApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($application->status === 'accepted', 422);
            $existing = DB::table('supported_projects')->where('application_id', $application->id)->first();
            $data += ['closed_at' => in_array($data['status'], ['completed', 'closed']) ? ($existing->closed_at ?? now()) : null, 'owner_id' => $existing->owner_id ?? auth()->id(), 'updated_at' => now()];
            if ($existing) {
                DB::table('supported_projects')->where('id', $existing->id)->update($data);
            } else {
                DB::table('supported_projects')->insert($data + ['application_id' => $application->id, 'started_at' => now(), 'created_at' => now()]);
            }
            $application->events()->create(['event' => 'support_updated', 'user_id' => auth()->id(), 'metadata' => ['before' => $existing ? (array) $existing : null, 'after' => $data]]);
        });

        return back()->with('success', __('Support plan saved'));
    }

    public function milestone(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->firstOrFail();
        $data = $request->validate(['title' => 'required|string|max:255', 'description' => 'nullable|string|max:3000', 'target_date' => 'nullable|date']);
        DB::table('supported_project_milestones')->insert($data + ['supported_project_id' => $supported->id, 'owner_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        $application->events()->create(['event' => 'milestone_added', 'user_id' => auth()->id()]);

        return back()->with('success', __('Milestone saved'));
    }

    public function completeMilestone(Request $request, ProjectApplication $application, int $milestone)
    {
        $this->authorizeApplication($application);
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->firstOrFail();
        $status = $request->input('status', 'completed');
        $data = $request->validate(['status' => 'sometimes|required|in:planned,in_progress,completed,blocked,cancelled', 'outcome' => ($status === 'completed' ? 'required' : 'nullable').'|string|max:3000']);
        $before = DB::table('supported_project_milestones')->where('supported_project_id', $supported->id)->where('id', $milestone)->firstOrFail();
        DB::table('supported_project_milestones')->where('id', $milestone)->update($data + ['status' => $status, 'completed_at' => $status === 'completed' ? ($before->completed_at ?: now()) : null, 'updated_at' => now()]);
        $application->events()->create(['event' => 'milestone_updated', 'user_id' => auth()->id(), 'metadata' => ['milestone_id' => $milestone, 'before' => ['status' => $before->status, 'outcome' => $before->outcome], 'after' => $data + ['status' => $status]]]);

        return back()->with('success', __('Milestone completed'));
    }

    public function activity(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->firstOrFail();
        $data = $request->validate(['type' => ['required', Rule::in(self::ACTIVITY_TYPES)], 'description' => 'required|string|max:5000', 'related_organization' => 'nullable|string|max:255', 'result' => 'nullable|string|max:3000', 'activity_date' => 'required|date|before_or_equal:today']);
        DB::table('supported_project_activities')->insert($data + ['supported_project_id' => $supported->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        $application->events()->create(['event' => 'support_activity_recorded', 'user_id' => auth()->id()]);

        return back()->with('success', __('Support activity saved'));
    }

    public function outcome(Request $request, ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->firstOrFail();
        $data = $request->validate(['metric' => ['required', Rule::in(self::OUTCOME_METRICS)], 'unit' => 'required|string|max:30|regex:/^[A-Za-z][A-Za-z0-9_ -]*$/', 'before_value' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2', 'after_value' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2', 'measured_at' => 'required|date|before_or_equal:today', 'evidence_notes' => 'required|string|max:5000']);
        if ($data['metric'] === 'funding_raised' && ! in_array($data['unit'], FundMoney::CURRENCIES, true)) {
            throw ValidationException::withMessages(['unit' => __('Choose the funding currency as the unit.')]);
        }
        DB::transaction(function () use ($application, $supported, $data) {
            $id = DB::table('project_outcome_measurements')->insertGetId($data + ['supported_project_id' => $supported->id, 'recorded_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            $application->events()->create(['event' => 'outcome_measured', 'user_id' => auth()->id(), 'metadata' => ['measurement_id' => $id, 'after' => $data]]);
        });

        return back()->with('success', __('Outcome measurement saved'));
    }

    private function validateRoundDates(array $data): void
    {
        if (filled($data['opens_at'] ?? null) && filled($data['closes_at'] ?? null) && Carbon::parse($data['closes_at'])->lte($data['opens_at'])) {
            throw ValidationException::withMessages(['closes_at' => __('The end date must be after the start date.')]);
        }
    }
}
