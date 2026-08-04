<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// قناة الأدمن
Broadcast::channel('admin.support', function ($user) {
    return in_array($user->role, ['super_admin', 'support_admin']); // تأكد من مسمى الـ role عندك
});

// قناة المجتمعات - أي مستخدم مسجّل دخول (طالب أو أدمن) يقدر ينضم
Broadcast::channel('community.{communityId}', function ($user, $communityId) {
    return true;
});

// قناة شات المدراء الداخلي - أي حساب أدمن فقط (مش طلاب)
Broadcast::channel('admin.team-chat', function ($user) {
    return $user->isAdmin();
});

// قنوات نظام مهام الموظفين (guard منفصل 'staff') - ملاحظة: مصادقة القنوات
// الخاصة (private channels) بتتحقق افتراضياً عبر الحارس الافتراضي 'web'،
// فحسابات الموظفين (StaffMember) يلي ما إلها جلسة web أصلاً ممكن ما
// تنجح بمصادقة هاي القنوات تحديداً - الرسائل بتوصل برضه عن طريق الـ
// polling الاحتياطي كل ٥-٨ ثواني بكل صفحات الشات عندنا كخط دفاع ثانٍ.
Broadcast::channel('staff.team-chat', function ($user) {
    return $user instanceof \App\Models\StaffMember;
}, ['guards' => ['staff']]);

Broadcast::channel('staff.member.{id}', function ($user, $id) {
    return $user instanceof \App\Models\StaffMember && (int) $user->id === (int) $id;
}, ['guards' => ['staff']]);