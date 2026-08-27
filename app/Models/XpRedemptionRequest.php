<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class XpRedemptionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_id',
        'service_name_snapshot',
        'title',
        'xp_cost_snapshot',
        'status',
        'student_notes',
        'admin_notes',
        'handled_by',
    ];

    protected function casts(): array
    {
        return [
            'xp_cost_snapshot' => 'integer',
        ];
    }

    // رقم طلب ثابت قائم على auto-increment id (نفس منطق ServiceTicket::reference) -
    // مفيد لتوثيق "أنجزنا كذا طلب مجاني" بدون ما يتكرر أو يترجع لطلب تاني.
    protected function reference(): Attribute
    {
        return Attribute::make(
            get: fn () => 'REQ-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(XpRedemptionService::class, 'service_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function messages(): MorphMany
    {
        return $this->morphMany(Message::class, 'messageable')
            ->where('is_removed', false)
            ->oldest();
    }
}
