<?php

namespace App\Models;

use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialTransaction extends Model
{
    use HasFactory, ResolvesImageUrl;

    public const REVENUE_CATEGORIES = [
        'ad_network' => 'أرباح شبكات الإعلانات (AdSense / Ezoic)',
        'subscriptions' => 'اشتراكات خدمات مدفوعة مباشرة',
        'sponsorships' => 'رعايات خارجية',
        'commissions' => 'عمولات منح / شراكات',
        'other_revenue' => 'إيرادات أخرى',
    ];

    public const EXPENSE_CATEGORIES = [
        'ad_campaigns' => 'حملات إعلانية (Meta / Google / TikTok Ads)',
        'salaries' => 'رواتب ومكافآت الموظفين وحصة المطورين',
        'infrastructure' => 'بنية تحتية (سيرفرات، دومين، API، خدمات إيميل)',
        'admin_costs' => 'مصاريف إدارية وتشغيلية عامة',
        'other_expense' => 'مصاريف أخرى',
    ];

    public const CURRENCIES = ['USD', 'EUR', 'ILS', 'SAR'];

    protected $fillable = [
        'type',
        'amount',
        'currency',
        'category',
        'reference_number',
        'recipient',
        'notes',
        'attachment_path',
        'occurred_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_at' => 'date',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeRevenue($query)
    {
        return $query->where('type', 'revenue');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }

    public function getCategoryLabelAttribute(): string
    {
        $map = $this->type === 'revenue' ? self::REVENUE_CATEGORIES : self::EXPENSE_CATEGORIES;

        return $map[$this->category] ?? $this->category;
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment_path ? $this->resolveImageUrl($this->attachment_path) : null;
    }
}
