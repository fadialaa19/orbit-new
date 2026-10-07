<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentShippingDestination extends Model
{
    protected $fillable = ['country', 'price', 'is_active'];

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];
}
