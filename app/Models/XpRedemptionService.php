<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class XpRedemptionService extends Model
{
    use HasFactory, ResolvesImageUrl;

    protected $fillable = [
        'key',
        'name',
        'description',
        'xp_cost',
        'icon',
        'icon_image',
        'is_active',
        'sort_order',
    ];

    public function getIconImageAttribute(?string $value): ?string
    {
        return $this->resolveImageUrl($value);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'xp_cost' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(XpRedemptionRequest::class, 'service_id');
    }
}
