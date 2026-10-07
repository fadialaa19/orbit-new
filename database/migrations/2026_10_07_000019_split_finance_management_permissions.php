<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin', 'admin'])->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                $before = json_decode($user->permissions ?? '[]', true) ?: [];
                $after = $before;
                foreach (['finance-payments' => 'finance-accounts', 'finance-campaigns' => 'finance-student-campaigns', 'finance-settings' => 'finance-student-limits'] as $existing => $split) {
                    if (in_array($existing, $before, true)) {
                        $after[] = $split;
                    }
                }
                $after = array_values(array_unique($after));
                if ($before === $after) {
                    continue;
                }
                DB::table('users')->where('id', $user->id)->update(['permissions' => json_encode($after)]);
                DB::table('fund_audit_events')->insert(['action' => 'permissions_split_migration', 'entity_type' => 'user', 'entity_id' => $user->id, 'before' => json_encode(['permissions' => $before]), 'after' => json_encode(['permissions' => $after]), 'reason' => 'Preserve existing authorized capabilities while separating finance permissions.', 'created_at' => now()]);
            }
        });
    }

    public function down(): void {}
};
