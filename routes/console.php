<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Scholarship;
use Illuminate\Support\Facades\Schedule;
Schedule::command('orbit:support-reminders')->hourly()->withoutOverlapping();
Schedule::command('orbit:backup-support --retention=30')->dailyAt('02:00')->withoutOverlapping()->onFailure(function () {
    \App\Services\SupportNotices::managers('finance-settings', __('Backup failed'), __('Review the server backup log.'), route('admin.funds.operations'));
});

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

// إرسال تذكير اللقاء للحاجزين قبل الموعد بعشر دقائق. يتم حفظ وقت الإرسال
// في الحجز حتى لا يتكرر التذكير عند تشغيل المجدول أكثر من مرة.
Schedule::call(function () {
    $meets = \App\Models\Meet::where('status', 'scheduled')
        ->whereBetween('scheduled_at', [now()->addMinutes(9), now()->addMinutes(11)])
        ->with(['reservations' => fn ($query) => $query->whereNull('reminder_sent_at')->with('user')])
        ->get();

    foreach ($meets as $meet) {
        foreach ($meet->reservations as $reservation) {
            if (!$reservation->user || !$reservation->user->email) {
                continue;
            }

            try {
                $reservation->user->notify(new \App\Notifications\MeetReminderNotification($meet));
                $reservation->update(['reminder_sent_at' => now()]);
            } catch (\Throwable $exception) {
                \Log::error("Failed to send meet reminder for reservation #{$reservation->id}: " . $exception->getMessage());
            }
        }
    }
})->everyMinute();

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
