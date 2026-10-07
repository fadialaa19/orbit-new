<?php

namespace App\Models;

use App\Jobs\ApplyProjectAutomations;
use App\Jobs\DeliverProjectIntegration;
use Illuminate\Database\Eloquent\Model;

class ProjectApplicationEvent extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::created(function (self $event) {
            if (in_array($event->event, ['submitted', 'workflow_updated', 'review_completed'], true)) {
                ApplyProjectAutomations::dispatch($event->id)->onConnection('database');
                foreach (ProjectIntegration::where('is_active', true)->pluck('id') as $id) {
                    DeliverProjectIntegration::dispatch($event->id, $id)->onConnection('database');
                }
            }
        });
    }

    protected $casts = ['metadata' => 'array'];
}
