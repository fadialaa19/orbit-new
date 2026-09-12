<?php

namespace App\Notifications;

use App\Models\StaffTask;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffTaskReminder extends Notification
{
    public function __construct(public StaffTask $task) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تذكير بالمهمة: ' . $this->task->title)
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('هذا تذكير بالمهمة المسندة إليك على منصة Orbit.')
            ->line('المهمة: ' . $this->task->title)
            ->line('الموعد النهائي: ' . $this->task->deadline_at->format('Y-m-d H:i'))
            ->action('فتح المهمة', route('staff.tasks.show', $this->task));
    }
}
