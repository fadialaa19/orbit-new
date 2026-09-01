<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meet extends Model
{
    use HasFactory, ResolvesImageUrl;

    protected $fillable = [
        'title',
        'description',
        'cover_image',
        'meet_link',
        'scheduled_at',
        'xp_reward',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'xp_reward' => 'integer',
        ];
    }

    public function getCoverImageAttribute(?string $value): ?string
    {
        return $this->resolveImageUrl($value);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(MeetReservation::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'scheduled')->orderBy('scheduled_at');
    }

    public function reservationFor(?User $user): ?MeetReservation
    {
        if (!$user) {
            return null;
        }

        return $this->relationLoaded('reservations')
            ? $this->reservations->firstWhere('user_id', $user->id)
            : $this->reservations()->where('user_id', $user->id)->first();
    }

    /**
     * رابط الانضمام ما بيظهر إلا قبل موعد اللقاء بـ 10 دقائق كحد أقصى.
     */
    public function isJoinable(): bool
    {
        return now()->greaterThanOrEqualTo($this->scheduled_at->copy()->subMinutes(10));
    }
}
