<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundCampaignMilestone extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['achieved_at' => 'datetime'];
}
