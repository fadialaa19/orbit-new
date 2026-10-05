<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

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
            'whatsapp_url' => 'nullable|url|max:255',
        ]);

        // حقول خاصة بسياق نظام مهام الموظفين فقط - ما إلها عمود مقابل بحساب
        // الأدمن، فتبقى دايماً على حساب الموظف بغض النظر عن الربط.
        $ownFields = collect($validated)->only(['location', 'phone', 'backup_phone', 'backup_email'])->all();

        // حقول "السجل المشترك الحي": النبذة، الصورة، وروابط التواصل - لو
        // الحساب مرتبط بأدمن، هذه تُحفظ على حساب الأدمن مباشرة (هو المصدر
        // الوحيد للحقيقة)، وليس على عمود StaffMember الخاص بيها.
        $sharedFields = collect($validated)->only([
            'team_bio', 'whatsapp_url', 'instagram_url', 'facebook_url', 'telegram_url', 'linkedin_url', 'twitter_url',
        ])->all();

        $admin = $member->linked_admin_user_id ? $member->linkedAdmin : null;

        if ($admin) {
            if ($request->hasFile('avatar')) {
                if ($admin->getRawOriginal('avatar')) {
                    Storage::disk('public')->delete($admin->getRawOriginal('avatar'));
                }
                $sharedFields['avatar'] = \App\Services\ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
            }
            $admin->update($sharedFields);
            $member->update($ownFields);
        } else {
            if ($request->hasFile('avatar')) {
                $sharedFields['avatar'] = \App\Services\ImageOptimizer::store($request->file('avatar'), 'staff_avatars', 500);
            }
            $member->update(array_merge($ownFields, $sharedFields));
        }

        return redirect()->route('staff.profile.edit')->with('success', __('تم تحديث ملفك الشخصي.'));
    }

    public function updatePassword(Request $request)
    {
        $member = Auth::guard('staff')->user();

        // الحساب المرتبط بأدمن (linked_admin_user_id) كلمة سره الأصلية عشوائية
        // انولّدت تلقائياً عند إنشائه (StaffMember::create مع Str::random)
        // وما حد بيعرفها أبداً - حتى صاحب الحساب نفسه. فرض current_password
        // عليه كان يمنعه نهائياً من تعيين كلمة مرور يعرفها لحسابه كموظف.
        // الهوية هون أصلاً موثوقة عبر جلسة الأدمن (bridgeToTasks) فمافي داعي
        // أمني لتأكيد كلمة مرور ما حد يقدر يعرفها أصلاً.
        if ($member->linked_admin_user_id) {
            $validated = $request->validate([
                'password' => 'required|min:8|confirmed',
            ]);

            $member->update(['password' => $validated['password']]);

            return redirect()->route('staff.profile.edit')->with('success', __('تم تعيين كلمة مرور لحسابك كموظف بنجاح.'));
        }

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($validated['current_password'], $member->password)) {
            return back()->withErrors(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        $member->update(['password' => $validated['password']]);

        return redirect()->route('staff.profile.edit')->with('success', __('تم تغيير كلمة المرور بنجاح.'));
    }
}
