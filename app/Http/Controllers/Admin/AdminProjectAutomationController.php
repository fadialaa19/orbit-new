<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportModuleSetting;
use App\Models\User;
use App\Services\ProjectConfigurationAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProjectAutomationController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $options = SupportModuleSetting::options('projects');
        $data = $request->validate(['name' => 'required|string|max:255', 'trigger' => 'required|in:submitted,workflow_updated,review_completed', 'sector' => ['nullable', Rule::in($options['sectors'])], 'stage' => ['nullable', Rule::in($options['stages'])], 'status' => ['nullable', Rule::in($options['statuses'])], 'priority' => ['nullable', Rule::in($options['priorities'])], 'tag' => 'nullable|string|max:100', 'assigned_to' => 'nullable|integer|exists:users,id', 'follow_up_days' => 'nullable|integer|min:0|max:365']);
        if (filled($data['assigned_to'] ?? null)) {
            $user = User::admins()->where('status', 'active')->find($data['assigned_to']);
            abort_unless($user && ($user->isSuperAdmin() || array_intersect(['project-support', 'project-review'], $user->permissions ?? [])), 422);
        }
        $conditions = array_filter(array_intersect_key($data, array_flip(['sector', 'stage', 'status'])), fn ($value) => $value !== null && $value !== '');
        $actions = array_filter(array_intersect_key($data, array_flip(['priority', 'tag', 'assigned_to', 'follow_up_days'])), fn ($value) => $value !== null && $value !== '');
        if (! $actions) {
            throw ValidationException::withMessages(['priority' => __('Choose at least one automation action.')]);
        }
        $actions['notify_reviewer'] = $request->boolean('notify_reviewer');
        DB::transaction(function () use ($request, $data, $conditions, $actions) {
            $values = ['name' => $data['name'], 'trigger' => $data['trigger'], 'conditions' => json_encode($conditions), 'actions' => json_encode($actions), 'is_active' => $request->boolean('is_active'), 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()];
            $id = DB::table('project_automation_rules')->insertGetId($values);
            ProjectConfigurationAudit::record('automation_created', 'automation', $id, null, $values);
        });

        return back()->with('success', __('Automation rule saved'));
    }

    public function toggle(Request $request, int $rule)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        DB::transaction(function () use ($request, $rule) {
            $before = DB::table('project_automation_rules')->where('id', $rule)->lockForUpdate()->firstOrFail();
            $after = ['is_active' => $request->boolean('is_active'), 'updated_at' => now()];
            DB::table('project_automation_rules')->where('id', $rule)->update($after);
            ProjectConfigurationAudit::record('automation_toggled', 'automation', $rule, (array) $before, $after);
        });

        return back()->with('success', __('Automation rule saved'));
    }
}
