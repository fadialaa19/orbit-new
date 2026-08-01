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

        if (!in_array($member->staff_role, $roles)) {
            abort(403, 'عذراً، لا تمتلك صلاحية للوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
