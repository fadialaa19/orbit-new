<?php

namespace App\Models;

use App\Services\TranslationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'university',
        'university_url',
        'content',
        'rating',
        'avatar',
        'is_active',
        'status',
        'admin_note',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'rating' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function localized(string $field): mixed
    {
        $value = $this->getAttribute($field);

        return app()->getLocale() === 'en' && is_string($value) && filled($value)
            ? app(TranslationService::class)->translate($value)
            : $value;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}

