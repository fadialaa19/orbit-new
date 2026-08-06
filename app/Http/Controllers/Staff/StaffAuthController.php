<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StaffAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('staff')->check()) {
            return redirect()->route('staff.tasks.index');
        }

        return view('staff.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $member = StaffMember::where('email', $credentials['email'])->first();
        if (!$member || $member->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => ['هذا الحساب معطل أو البيانات غير صحيحة.'],
            ]);
        }

        // الجلسة تبقى محفوظة دايماً بدون ما يحتاج الموظف يسجّل دخول من
        // جديد كل مرة (تجربة استخدام أسهل).
        if (!Auth::guard('staff')->attempt($credentials, true)) {
            throw ValidationException::withMessages([
                'email' => ['البيانات المدخلة غير صحيحة.'],
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('staff.tasks.index'));
    }

    public function logout(Request $request)
    {
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login');
    }
}
