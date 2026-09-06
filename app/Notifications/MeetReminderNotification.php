<?php

namespace App\Notifications;

use App\Models\Meet;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MeetReminderNotification extends Notification
{
    public function __construct(public Meet $meet)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $minutesRemaining = max(0, (int) ceil(now()->diffInSeconds($this->meet->scheduled_at, false) / 60));

        return (new MailMessage)
            ->subject('🎓 تذكير بموعد لقاء Orbit')
            ->view('emails.meet-reminder', [
                'studentName' => $notifiable->name,
                'meet' => $this->meet,
                'minutesRemaining' => $minutesRemaining,
            ]);
    }
}