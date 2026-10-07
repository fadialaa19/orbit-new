<?php

namespace App\Notifications;

use App\Models\SupportModuleSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SupportWorkflowNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $title, public string $body, public string $link) {}

    public function via($notifiable): array
    {
        $module = str_contains($this->link, 'project-support') ? 'projects' : 'finance';

        return (SupportModuleSetting::options($module)['notification_email'] ?? true) ? ['database', 'mail'] : ['database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title)->line($this->body)->action(__('View details'), $this->link);
    }

    public function viaConnections(): array
    {
        return ['database' => 'sync', 'mail' => 'database'];
    }

    public function toArray($notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'link' => $this->link];
    }
}
