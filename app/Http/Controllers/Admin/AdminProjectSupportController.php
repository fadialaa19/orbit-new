<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectApplication;
use App\Models\ProjectApplicationAttachment;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use App\Services\PrivateSupportStorage;
use App\Services\SpreadsheetExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProjectSupportController extends Controller
{
    public const STATUSES = ['new', 'under_review', 'needs_information', 'contacted', 'on_hold', 'accepted', 'rejected', 'archived'];

    private function manager(): bool
    {
        return auth()->user()->isSuperAdmin() || in_array('project-support', auth()->user()->permissions ?? [], true);
    }

    private function authorizeApplication(ProjectApplication $application): void
    {
        abort_unless($this->manager() || (int) $application->assigned_to === (int) auth()->id(), 403);
    }

    private function query(Request $request)
    {
        return ProjectApplication::with('reviewer')->where('status', '!=', 'draft')
            ->when(! $this->manager(), fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                foreach (['reference', 'project_name', 'applicant_name', 'email', 'phone', 'description'] as $field) {
                    $q->orWhere($field, 'like', '%'.$request->input('q').'%');
                }
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when(! $request->filled('status'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('sector'), fn ($q) => $q->where('sector', $request->sector))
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
        $statuses = self::STATUSES;
        $stats = $this->query(new Request)->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $rounds = DB::table('project_application_rounds')->latest('id')->get();
        $visibleIds = ProjectApplication::whereNotIn('status', ['draft', 'merged'])->when(! $this->manager(), fn ($q) => $q->where('assigned_to', auth()->id()))->select('id');
        $supportedQuery = DB::table('supported_projects')->whereIn('application_id', $visibleIds);
        $impactStats = ['supported' => (clone $supportedQuery)->count(), 'completed' => (clone $supportedQuery)->whereIn('status', ['completed', 'closed'])->count(), 'activities' => DB::table('supported_project_activities')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->count(), 'milestones' => DB::table('supported_project_milestones')->whereIn('supported_project_id', (clone $supportedQuery)->select('id'))->where('status', 'completed')->count()];

        return view('support.projects.admin-index', compact('applications', 'options', 'statuses', 'stats', 'rounds', 'impactStats'));
    }

    public function show(ProjectApplication $application)
    {
        $this->authorizeApplication($application);
        $application->events()->create(['user_id' => auth()->id(), 'event' => 'viewed']);
        $application->load(['notes.author', 'attachments', 'events']);
        $reviewers = User::admins()->where('status', 'active')->get(['id', 'name']);
        $statuses = self::STATUSES;
        $duplicates = ProjectApplication::whereKeyNot($application->id)->where('status', '!=', 'draft')
            ->where(fn ($q) => $q->where('email', $application->email)->orWhere('phone', $application->phone)->orWhere('project_name', $application->project_name))->get(['id', 'reference']);
        $reviews = DB::table('project_application_reviews')->where('application_id', $application->id)->get();
        $contacts = DB::table('project_contact_logs')->where('application_id', $application->id)->latest('contacted_at')->get();
        $supported = DB::table('supported_projects')->where('application_id', $application->id)->first();
        $milestones = $supported ? DB::table('supported_project_milestones')->where('supported_project_id', $supported->id)->get() : collect();
        $activities = $supported ? DB::table('supported_project_activities')->where('supported_project_id', $supported->id)->latest('activity_date')->get() : collect();

        return view('support.projects.admin-show', compact('application', 'reviewers', 'statuses', 'duplicates', 'reviews', 'contacts', 'supported', 'milestones', 'activities'));
    }

    public function update(Request $request, ProjectApplication $application)
    {
        abort_unless($this->manager(), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)], 'priority' => 'required|in:low,normal,high,urgent',
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin', 'admin'])->where('status', 'active')],
            'follow_up_at' => 'nullable|date', 'decision_reason' => 'nullable|string|max:3000', 'tags_text' => 'nullable|string|max:1000',
        ]);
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
        foreach (User::admins()->where('status', 'active')->whereIn('id', $mentions[1])->get() as $user) {
            if (! $user->isSuperAdmin() && ! in_array('project-support', $user->permissions ?? []) && ((int) $application->assigned_to !== (int) $user->id || ! in_array('project-review', $user->permissions ?? []))) {
                continue;
            }
            $user->notify(new SupportWorkflowNotification('Project mention', $application->reference, route('admin.projects.show', $application)));
        }

        return back()->with('success', __('تم إضافة الملاحظة الداخلية'));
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
        ]);
        if (filled($data['opens_at'] ?? null) && filled($data['closes_at'] ?? null) && Carbon::parse($data['closes_at'])->lte($data['opens_at'])) {
            throw ValidationException::withMessages(['closes_at' => __('The end date must be after the start date.')]);
        }
        foreach (['sectors', 'stages', 'support_types'] as $key) {
            $data[$key] = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r?\n/', $data[$key.'_text'])))));
            unset($data[$key.'_text']);
        }
        $data['enabled'] = $request->boolean('enabled');
        $data['applications_open'] = $request->boolean('applications_open');
        $data['notification_email'] = $request->boolean('notification_email');
        SupportModuleSetting::updateOrCreate(['module' => 'projects'], ['options' => $data]);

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

    public function round(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date|after:opens_at']);
        DB::table('project_application_rounds')->insert($data + ['is_active' => $request->boolean('is_active'), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', __('Application round saved'));
    }

    public function updateRound(Request $request, int $round)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $data = $request->validate(['name' => 'required|string|max:255', 'opens_at' => 'nullable|date', 'closes_at' => 'nullable|date|after:opens_at']);
        DB::table('project_application_rounds')->where('id', $round)->firstOrFail();
        DB::table('project_application_rounds')->where('id', $round)->update($data + ['is_active' => $request->boolean('is_active'), 'updated_at' => now()]);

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
        $data = $request->validate(['type' => 'required|in:mentoring,introduction,partnership,marketing,technical,funding,other', 'description' => 'required|string|max:5000', 'related_organization' => 'nullable|string|max:255', 'result' => 'nullable|string|max:3000', 'activity_date' => 'required|date|before_or_equal:today']);
        DB::table('supported_project_activities')->insert($data + ['supported_project_id' => $supported->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        $application->events()->create(['event' => 'support_activity_recorded', 'user_id' => auth()->id()]);

        return back()->with('success', __('Support activity saved'));
    }
}
