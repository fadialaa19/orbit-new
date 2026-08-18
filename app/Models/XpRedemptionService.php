<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class XpRedemptionService extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'description',
        'xp_cost',
        'icon',
        'is_active',
        'sort_order',
    ];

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
