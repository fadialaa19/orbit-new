<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'student_site_id',
        'service_price',
        'student_data_path',
        'extra_link',
        'admin_notes',
        'deadline_at',
        'status',
        'claimed_by',
        'deliverable_paths',
        'submission_note',
        'rejection_reason',
        'submitted_at',
        'undo_until',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'service_price' => 'integer',
            'deliverable_paths' => 'array',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'undo_until' => 'datetime',
        ];
    }

    public function canUndoSubmission(): bool
    {
        return $this->status === 'submitted'
            && $this->undo_until !== null
            && now()->lessThanOrEqualTo($this->undo_until);
    }

    // رقم تذكرة فريد قائم على الـ id نفسه، عشان يميّز تذاكر نفس الطالب عن بعضها.
    protected function reference(): Attribute
    {
        return Attribute::make(
            get: fn () => 'ORB-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
        );
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'claimed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
