<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundReceivingAccount extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['campaign_ids' => 'array', 'is_active' => 'boolean'];

    public function method()
    {
        return $this->belongsTo(FundPaymentMethod::class, 'payment_method_id');
    }
}
