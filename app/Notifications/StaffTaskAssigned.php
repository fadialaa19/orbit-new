<?php

namespace App\Notifications;

use App\Models\StaffTask;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffTaskAssigned extends Notification
{
    // بدون ShouldQueue عمداً - نفس سبب NewScholarshipPublished: الاستضافة
    // الحية بدون queue worker شغال، فأي شي بـ ShouldQueue رح يضل عالق.

    public function __construct(public StaffTask $task)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $priorityLabels = [
            'low' => 'منخفضة',
            'medium' => 'متوسطة',
            'high' => 'عالية',
            'urgent' => 'عاجلة',
        ];

        $message = (new MailMessage)
            ->subject('📋 مهمة جديدة: ' . $this->task->title)
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تم تعيين مهمة جديدة لك على Orbit.')
            ->line('**العنوان:** ' . $this->task->title)
            ->line('**الأولوية:** ' . ($priorityLabels[$this->task->priority] ?? $this->task->priority))
            ->line('**الموعد النهائي:** ' . $this->task->deadline_at->format('Y-m-d H:i'));

        if ($this->task->description) {
            $message->line('**التفاصيل:** ' . $this->task->description);
        }

        return $message
            ->action('عرض المهمة', route('staff.tasks.show', $this->task))
            ->line('يمكنك متابعة المهمة وتسليمها من لوحة مهامك.');
    }
}
