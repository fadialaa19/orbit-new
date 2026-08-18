<?php

namespace App\Notifications;

use App\Models\XpRedemptionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewXpRedemptionRequestNotification extends Notification
{
    use Queueable;

    public function __construct(public XpRedemptionRequest $request)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'طلب استبدال نقاط XP جديد',
            'body' => $this->request->user->name . ' طلب "' . $this->request->service_name_snapshot . '" مقابل ' . $this->request->xp_cost_snapshot . ' XP',
            'request_id' => $this->request->id,
            'link' => route('admin.xp-redemptions.index', ['open' => $this->request->id]),
        ];
    }
}
