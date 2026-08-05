<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffProfileController extends Controller
{
    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'custom_status' => 'nullable|string|max:100',
        ]);

        Auth::guard('staff')->user()->update(['custom_status' => $validated['custom_status'] ?? null]);

        return response()->json(['success' => true]);
    }

    public function edit()
    {
        $member = Auth::guard('staff')->user();

        return view('staff.profile', compact('member'));
    }

    // بيانات الملف الشخصي (مكان السكن، أرقام التواصل، الوصف، روابط
    // التواصل الاجتماعي) - خاصة بالموظف وحده والأدمن، ما تظهر لأي حدا
    // تاني إلا لو الأدمن فعّل "إظهار على الموقع" له تحديداً.
    public function update(Request $request)
    {
        $member = Auth::guard('staff')->user();

        $validated = $request->validate([
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'location' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'backup_phone' => 'nullable|string|max:30',
            'backup_email' => 'nullable|email|max:255',
            'team_bio' => 'nullable|string|max:1000',
            'instagram_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'telegram_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'linkedin_url' => 'nullable|url|max:255',
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $request->file('avatar')->store('staff_avatars', 'public');
        }

        $member->update($validated);

        return redirect()->route('staff.profile.edit')->with('success', 'تم تحديث ملفك الشخصي.');
    }

    public function updatePassword(Request $request)
    {
        $member = Auth::guard('staff')->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $member->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        $member->update(['password' => $validated['password']]);

        return redirect()->route('staff.profile.edit')->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }
}
