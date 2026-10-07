<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStaffRole
{
    /**
     * مثال استخدام: ->middleware('staff.role:manager') أو
     * ->middleware('staff.role:manager,monitor') للسماح لأكثر من دور.
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $member = Auth::guard('staff')->user();

        if (!$member) {
            return redirect()->route('staff.login');
        }

        $allowed = (in_array('manager', $roles) && $member->isManager())
            || (in_array('monitor', $roles) && $member->isMonitor())
            || (in_array('employee', $roles) && $member->staff_role === 'employee');
        if (!$allowed) {
            abort(403, 'عذراً، لا تمتلك صلاحية للوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
