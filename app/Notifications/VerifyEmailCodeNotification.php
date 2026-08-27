<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// ملاحظة مهمة: هاد الإشعار عمداً غير مؤجّل (لا ShouldQueue) لأنه على
// الاستضافة الحية ما في queue worker دائم يشتغل بالخلفية - أي إشعار
// Queue بيضل عالق بجدول jobs بدون ما يترسل أبداً.
class VerifyEmailCodeNotification extends Notification
{
    public function __construct(public string $code)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)->view('emails.verify-email', [
            'code' => $this->code,
            'name' => $notifiable->name,
        ]);
    }
}
