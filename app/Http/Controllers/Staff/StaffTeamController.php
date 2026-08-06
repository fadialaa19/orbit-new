<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;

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

        return view('staff.team', compact('members'));
    }
}
