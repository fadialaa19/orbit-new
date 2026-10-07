<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundCampaign extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['visibility' => 'array', 'private_documents' => 'array', 'risk_flags' => 'array', 'consent' => 'array', 'is_visible' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'approved_at' => 'datetime'];

    protected $hidden = ['private_documents', 'risk_flags'];

    public const CATEGORIES = ['general_education', 'application_fees', 'university_fees', 'translation_certification', 'language_test', 'device', 'scholarship_application', 'other'];

    public const VISIBILITY = ['progress', 'amounts', 'donors', 'donor_amounts', 'messages', 'beneficiaries', 'transparency', 'impact', 'partners', 'updates'];

    public function shows(string $field): bool
    {
        return (bool) ($this->visibility[$field] ?? true);
    }

    public function milestones()
    {
        return $this->hasMany(FundCampaignMilestone::class, 'campaign_id')->orderBy('sort_order');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'active')->where('is_visible', true)->whereNotNull('approved_at')->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function totals(): array
    {
        $entries = \DB::table('fund_ledger_entries')->where('campaign_id', $this->id);
        $raised = (clone $entries)->whereIn('kind', ['donation', 'transfer_in', 'transfer_out'])->sum('delta_minor');
        $refunded = -(clone $entries)->where('kind', 'refund')->sum('delta_minor');
        $allocated = -(clone $entries)->where('kind', 'allocation')->sum('delta_minor');
        $spent = \DB::table('fund_allocations')->where('campaign_id', $this->id)->sum('spent_minor');

        return ['raised' => (int) $raised - (int) $refunded, 'allocated' => (int) $allocated, 'spent' => (int) $spent, 'available' => (int) (clone $entries)->sum('delta_minor')];
    }
}
