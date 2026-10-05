<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminProfileController extends Controller
{
    public function edit()
    {
        $admin = Auth::guard('web')->user();
        $linkedStaff = StaffMember::where('linked_admin_user_id', $admin->id)->first();

        return view('admin.profile', compact('admin', 'linkedStaff'));
    }

    // البيانات الشخصية (الاسم، الصورة، اللقب الوظيفي، النبذة، روابط التواصل) -
    // مقصودة على حسابه هو بس، بعكس صفحة "المدراء والصلاحيات" اللي بتعدّل
    // حسابات الآخرين. عمداً ما بنسمح بتعديل role/permissions/status هون حتى
    // ما يقدر أي أدمن يرفّع صلاحياته أو يفعّل حسابه بنفسه.
    public function update(Request $request)
    {
        $admin = Auth::guard('web')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $admin->id,
            'job_title' => 'nullable|string|max:255',
            'team_bio' => 'nullable|string|max:1000',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'instagram_url' => 'nullable|url|max:500',
            'facebook_url' => 'nullable|url|max:500',
            'telegram_url' => 'nullable|url|max:500',
            'linkedin_url' => 'nullable|url|max:500',
            'whatsapp_url' => 'nullable|url|max:500',
            'twitter_url' => 'nullable|url|max:500',
        ]);

        if ($request->hasFile('avatar')) {
            if ($admin->getRawOriginal('avatar')) {
                Storage::disk('public')->delete($admin->getRawOriginal('avatar'));
            }
            $validated['avatar'] = ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
        }

        $admin->update($validated);

        return redirect()->route('admin.profile.edit')->with('success', __('تم تحديث ملفك الشخصي بنجاح.'));
    }

    public function updatePassword(Request $request)
    {
        $admin = Auth::guard('web')->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        $admin->update(['password' => $validated['password']]);

        return redirect()->route('admin.profile.edit')->with('success', __('تم تغيير كلمة المرور بنجاح.'));
    }
}
