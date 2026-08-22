<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// ملاحظة مهمة: هاد الإشعار عمداً غير مؤجّل (لا ShouldQueue) لأنه على
// الاستضافة الحية ما في queue worker دائم يشتغل بالخلفية - أي إشعار Queue
// بيضل عالق بجدول jobs بدون ما يترسل أبداً. لو احتجت لاحقاً تأجيله، لازم
// أولاً تضيف Schedule::command('queue:work --stop-when-empty') لملف
// routes/console.php وإلا رح يتكرر نفس مشكلة عدم وصول الإيميلات.
//
// يستبدل إشعار Reset Password الافتراضي من Laravel لأن ذاك بيبني عنوان
// ومحتوى الإيميل بالإنجليزي دايماً (نصوص إنجليزية مكتوبة مباشرة كمفتاح
// ترجمة Lang::get() بدون أي ملف ترجمة عربي مطابق لها)، بغض النظر عن لغة
// الموقع - هون بنبني الإيميل بقالب Blade عربي مخصص زي verify-email بالضبط.
class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور - Orbit')
            ->view('emails.reset-password', [
                'resetUrl' => $resetUrl,
                'name' => $notifiable->name,
                'expireMinutes' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire'),
            ]);
    }
}
