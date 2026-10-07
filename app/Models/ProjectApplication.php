<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectApplication extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['draft_token_hash', 'submission_key'];

    protected $casts = [
        'links' => 'array', 'traction' => 'array', 'requested_support' => 'array', 'tags' => 'array',
        'showcase_contact_consent' => 'boolean', 'consented_at' => 'datetime', 'submitted_at' => 'datetime',
        'follow_up_at' => 'datetime', 'archived_at' => 'datetime', 'decision_at' => 'datetime', 'draft_expires_at' => 'datetime',
    ];

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function notes()
    {
        return $this->hasMany(ProjectApplicationNote::class, 'application_id');
    }

    public function attachments()
    {
        return $this->hasMany(ProjectApplicationAttachment::class, 'application_id');
    }

    public function events()
    {
        return $this->hasMany(ProjectApplicationEvent::class, 'application_id');
    }

    public function reviews()
    {
        return $this->hasMany(ProjectApplicationReview::class, 'application_id');
    }
}
