<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundDonor extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent' => 'array', 'anonymous' => 'boolean', 'is_public' => 'boolean'];
}
