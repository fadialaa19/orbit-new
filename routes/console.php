<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Scholarship;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::call(function () {
    // تحديث حالة أي منحة نشطة وتجاوزت تاريخ الانتهاء ليصبح 'closed'
    $updatedCount = Scholarship::where('status', 'active')
        ->whereNotNull('deadline')
        ->where('deadline', '<', now()->startOfDay())
        ->update(['status' => 'closed']);

    \Log::info("تم تحديث حالة المنح المنتهية تلقائياً. العدد المحدث: {$updatedCount}");
})->daily();

// إشعار الطلاب بالمنح المنشورة حديثاً (داخل الموقع + إيميل) - مفصولة عن طلب
// الأدمن مباشرة حتى ما تعلّق صفحة نشر المنحة بانتظار إرسال كل الإيميلات.
Schedule::command('app:notify-new-scholarships')->everyMinute();

// تذكير الموظفين بمهامهم اللي قربت على موعدها النهائي (خلال ساعتين) وما
// انبعث لهم تذكير عنها قبل هيك - reminder_sent_at بيمنع تكرار نفس التذكير.
Schedule::call(function () {
    $tasks = \App\Models\StaffTask::whereNotIn('status', ['submitted', 'approved'])
        ->whereNull('reminder_sent_at')
        ->whereBetween('deadline_at', [now(), now()->addHours(2)])
        ->get();

    foreach ($tasks as $task) {
        \App\Models\StaffNotification::notify(
            $task->assigned_to,
            'deadline_reminder',
            'موعد مهمة قريب: ' . $task->title,
            'الموعد النهائي خلال أقل من ساعتين (' . $task->deadline_at->format('Y-m-d H:i') . ')',
            $task->id
        );
        $task->update(['reminder_sent_at' => now()]);
    }
})->everyFifteenMinutes();