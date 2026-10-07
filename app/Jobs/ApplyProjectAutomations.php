<?php

namespace App\Jobs;

use App\Models\ProjectApplication;
use App\Models\ProjectApplicationEvent;
use App\Models\User;
use App\Notifications\SupportWorkflowNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ApplyProjectAutomations implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $eventId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $event = ProjectApplicationEvent::find($this->eventId);
        if (! $event || ! in_array($event->event, ['submitted', 'workflow_updated', 'review_completed'], true)) {
            return;
        }
        foreach (DB::table('project_automation_rules')->where('is_active', true)->where('trigger', $event->event)->orderBy('id')->get() as $rule) {
            DB::transaction(function () use ($rule, $event) {
                $application = ProjectApplication::whereKey($event->application_id)->lockForUpdate()->first();
                if (! $application || in_array($application->status, ['draft', 'merged', 'archived'], true)) {
                    return;
                }
                foreach (json_decode($rule->conditions, true) as $field => $value) {
                    if ((string) $application->$field !== (string) $value) {
                        return;
                    }
                }
                if (! DB::table('project_automation_runs')->insertOrIgnore(['rule_id' => $rule->id, 'event_id' => $event->id, 'created_at' => now()])) {
                    return;
                }
                $actions = json_decode($rule->actions, true);
                $before = $application->only(['assigned_to', 'priority', 'tags', 'follow_up_at']);
                $values = [];
                if (isset($actions['priority'])) {
                    $values['priority'] = $actions['priority'];
                }
                if (isset($actions['tag'])) {
                    $values['tags'] = array_values(array_unique([...($application->tags ?? []), $actions['tag']]));
                }
                if (isset($actions['follow_up_days'])) {
                    $values['follow_up_at'] = now()->addDays($actions['follow_up_days']);
                }
                $reviewer = isset($actions['assigned_to']) ? User::admins()->where('status', 'active')->find($actions['assigned_to']) : null;
                if ($reviewer && ($reviewer->isSuperAdmin() || array_intersect(['project-support', 'project-review'], $reviewer->permissions ?? []))) {
                    $values['assigned_to'] = $reviewer->id;
                }
                if ($values) {
                    $application->update($values);
                }
                $application->events()->create(['event' => 'automation_applied', 'metadata' => ['rule_id' => $rule->id, 'source_event_id' => $event->id, 'before' => $before, 'after' => $application->only(array_keys($before))]]);
                if ($reviewer && ($before['assigned_to'] !== $reviewer->id || ($actions['notify_reviewer'] ?? false))) {
                    $reviewer->notify(new SupportWorkflowNotification(__('Project assigned'), $application->reference, route('admin.projects.show', $application)));
                }
            }, 3);
        }
    }
}
