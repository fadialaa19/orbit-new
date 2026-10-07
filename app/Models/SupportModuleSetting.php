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
            'statuses' => ['new', 'under_review', 'needs_information', 'contacted', 'on_hold', 'accepted', 'rejected', 'archived'],
            'priorities' => ['low', 'normal', 'high', 'urgent'],
            'required_fields' => ['applicant_name', 'phone', 'country', 'project_name', 'sector', 'stage', 'description', 'problem', 'target_audience', 'requested_support', 'why_orbit', 'desired_outcome', 'success_metric', 'main_challenge'],
            'upload_extensions' => ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'],
            'max_upload_kb' => 3072,
            'tags' => [],
        ] : [];

        return array_replace($defaults, self::where('module', $module)->value('options') ?? []);
    }
}
