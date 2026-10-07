<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundDonation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['receiving_account_snapshot' => 'array', 'consent' => 'array', 'approved_at' => 'datetime', 'transfer_date' => 'date', 'duplicate_resolved' => 'boolean'];

    protected $hidden = ['receiving_account_snapshot', 'last_update_key', 'evidence_path', 'evidence_hash', 'sender_account', 'account_holder', 'idempotency_key'];

    public function campaign()
    {
        return $this->belongsTo(FundCampaign::class, 'campaign_id');
    }

    public function donor()
    {
        return $this->belongsTo(FundDonor::class, 'donor_id');
    }

    public function account()
    {
        return $this->belongsTo(FundReceivingAccount::class, 'receiving_account_id');
    }
}
