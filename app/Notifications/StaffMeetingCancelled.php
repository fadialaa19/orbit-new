<?php

namespace App\Notifications;

use App\Models\StaffMeeting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffMeetingCancelled extends Notification
{
    public function __construct(public StaffMeeting $meeting)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('❌ تم إلغاء اجتماع: ' . $this->meeting->title)
            ->greeting('مرحباً ' . $notifiable->name)
            ->line('تم إلغاء الاجتماع التالي، وما بعاد في داعي تحضر إله:')
            ->line('**العنوان:** ' . $this->meeting->title)
            ->line('**كان مجدول ليوم:** ' . $this->meeting->scheduled_at->format('Y-m-d H:i'));
    }
}
