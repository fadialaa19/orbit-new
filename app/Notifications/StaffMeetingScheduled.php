<?php

namespace App\Notifications;

use App\Models\StaffMeeting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffMeetingScheduled extends Notification
{
    // بدون ShouldQueue عمداً - نفس سبب باقي إشعارات البريد بهذا التطبيق:
    // الاستضافة الحية بدون queue worker شغال.

    public function __construct(public StaffMeeting $meeting)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('📅 اجتماع جديد: ' . $this->meeting->title)
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تمت جدولة اجتماع جديد على Orbit من طرف ' . $this->meeting->creator->name . '.')
            ->line('**العنوان:** ' . $this->meeting->title)
            ->line('**الموعد:** ' . $this->meeting->scheduled_at->format('Y-m-d H:i'));

        if ($this->meeting->description) {
            $message->line('**التفاصيل:** ' . $this->meeting->description);
        }

        return $message
            ->action('الانضمام عبر Google Meet', $this->meeting->meet_url)
            ->line('احفظ هذا الرابط - رح تحتاجه بوقت الاجتماع.');
    }
}
