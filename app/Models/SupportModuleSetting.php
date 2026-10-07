<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportModuleSetting extends Model
{
    protected $fillable = ['module', 'options'];

    protected $casts = ['options' => 'array'];

    public static function options(string $module): array
    {
        $defaults = $module === 'projects' ? [
            'enabled' => false, 'applications_open' => false, 'closed_message' => 'طلبات دعم المشاريع مغلقة حالياً.',
            'opens_at' => null, 'closes_at' => null, 'sectors' => ['Technology', 'Education', 'Health', 'Social', 'Environment', 'Business', 'Media', 'AI', 'Other'],
            'stages' => ['Idea', 'Prototype', 'MVP', 'Operating', 'Established', 'Revenue', 'Scaling'],
            'support_types' => ['Marketing', 'Content', 'Partnerships', 'Mentorship', 'Technical', 'Branding', 'UI/UX', 'Funding', 'Other'],
            'warning_days' => 3, 'overdue_days' => 7,
        ] : [];

        return array_replace($defaults, self::where('module', $module)->value('options') ?? []);
    }
}
