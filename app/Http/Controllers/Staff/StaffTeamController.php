<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffTeamController extends Controller
{
    // دليل بيانات الفريق - يجمع كل بيانات الموظفين (بما فيها الحسابات
    // المرتبطة بأدمن، عبر الـ accessors بموديل StaffMember) بمكان واحد
    // يقدر مدير المهام ومراقب الأداء يرجع له بدل ما يفتح ملف كل موظف لحاله.
    public function index()
    {
        $members = StaffMember::with('linkedAdmin')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $viewer = Auth::guard('staff')->user();

        return view('staff.team', compact('members', 'viewer'));
    }

    /**
     * تعديل بيانات عضو فريق آخر من صفحة الدليل مباشرة - للمدير فقط. نفس
     * منطق توجيه الحفظ الموجود بـ StaffProfileController (الحقول المشتركة
     * تروح لحساب الأدمن المرتبط لو موجود)، بس بيستهدف عضو الفريق المُختار
     * بدل المستخدم المسجّل دخوله حالياً.
     */
    public function update(Request $request, StaffMember $target)
    {
        abort_unless(Auth::guard('staff')->user()->isManager(), 403);

        $validated = $request->validate([
            'job_title' => 'nullable|string|max:255',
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

        $ownFields = collect($validated)->only(['job_title', 'location', 'phone', 'backup_phone', 'backup_email'])->all();
        $sharedFields = collect($validated)->only([
            'team_bio', 'whatsapp_url', 'instagram_url', 'facebook_url', 'telegram_url', 'linkedin_url', 'twitter_url',
        ])->all();

        $admin = $target->linked_admin_user_id ? $target->linkedAdmin : null;

        if ($admin) {
            $admin->update($sharedFields);
            $target->update($ownFields);
        } else {
            $target->update(array_merge($ownFields, $sharedFields));
        }

        return redirect()->route('staff.team.index')->with('success', __('تم تحديث بيانات ') . $target->name . '.');
    }
}
