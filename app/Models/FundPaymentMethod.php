<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundPaymentMethod extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['currencies' => 'array', 'is_active' => 'boolean'];
}
