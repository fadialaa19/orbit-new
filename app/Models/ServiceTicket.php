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
        'student_site_id',
        'service_price',
        'student_data_path',
        'extra_link',
        'admin_notes',
        'status',
        'claimed_by',
        'deliverable_paths',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'service_price' => 'integer',
            'deliverable_paths' => 'array',
        ];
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
