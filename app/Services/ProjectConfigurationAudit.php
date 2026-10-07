<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ProjectConfigurationAudit
{
    public static function record(string $action, string $type, ?int $id, ?array $before, ?array $after): void
    {
        foreach (['password', 'secret', 'totp_code'] as $key) {
            if ($before) {
                unset($before[$key]);
            }
            if ($after) {
                unset($after[$key]);
            }
        }
        DB::table('project_configuration_events')->insert(['user_id' => auth()->id(), 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'before' => $before === null ? null : json_encode($before), 'after' => $after === null ? null : json_encode($after), 'ip_address' => app()->runningInConsole() ? null : request()->ip(), 'created_at' => now()]);
    }
}
