<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use ResolvesImageUrl;

    protected $fillable = ['icon', 'image', 'title', 'body', 'content', 'link_url', 'link_label', 'type', 'sort_order', 'views_count', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getImageAttribute(?string $value): ?string
    {
        return $this->resolveImageUrl($value);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }
}
