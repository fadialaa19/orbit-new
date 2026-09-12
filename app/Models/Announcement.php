<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use ResolvesImageUrl;

    protected $fillable = ['icon', 'image', 'title', 'body', 'content', 'link_url', 'link_label', 'registration_deadline', 'type', 'sort_order', 'views_count', 'is_active', 'show_in_banner'];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_banner' => 'boolean',
        'registration_deadline' => 'datetime',
    ];

    public function getImageAttribute(?string $value): ?string
    {
        return $this->resolveImageUrl($value);
    }

    public function localized(string $field): mixed
    {
        $value = $this->getAttribute($field);
        return app()->getLocale() === 'en' && is_string($value) && filled($value)
            ? app(\App\Services\TranslationService::class)->translate($value)
            : $value;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($deadline) => $deadline
                ->whereNull('registration_deadline')
                ->orWhere('registration_deadline', '>', now()));
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }
}
