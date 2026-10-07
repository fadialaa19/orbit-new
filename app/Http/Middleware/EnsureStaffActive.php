<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStaffActive
{
    public function handle(Request $request, Closure $next)
    {
        $staff = Auth::guard('staff')->user();
        if ($staff?->linked_admin_user_id) {
            $staff->load('linkedAdmin');
        }
        if (! $staff || $staff->status !== 'active' || ($staff->linked_admin_user_id && (! $staff->linkedAdmin || $staff->linkedAdmin->status !== 'active'))) {
            Auth::guard('staff')->logout();

            return redirect()->route('staff.login')->withErrors(['email' => __('هذا الحساب معطل أو البيانات غير صحيحة.')]);
        }

        return $next($request);
    }
}
