<?php

namespace App\Models;

use App\Services\TranslationService;
use App\Traits\ResolvesImageUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scholarship extends Model
{
    use HasFactory, ResolvesImageUrl, SoftDeletes;

    protected $fillable = [
        'process_enabled', 'process_price', 'process_locked_message',
'created_by',
        'title_ar',
'title_en',
'main_image',
        'main_image_en',
        'main_image_mobile',
        'main_image_mobile_en',
        'logo_image',
        'country',
        'university',
        'university_url',
        'deadline',
        'description',
        'overview',
        'conditions',
        'documents',
        'features',
        'application_process',
        'financial_value',
        'min_gpa',
        'applicants_count',
        'recommended_tags',
        'coverage',
        'is_fully_funded',
        'category',
        'categories',
        'tags',
        'status',
        'priority',
        'students_notified_at',
        'price',
        'application_url',
        'apply_via_us_link',
    ];

    protected $casts = [
        'coverage' => 'array',
        'tags' => 'array',
        'recommended_tags' => 'array',
        'categories' => 'array',
        'deadline' => 'date',
        'price' => 'decimal:2',
        'min_gpa' => 'decimal:2',
        'is_fully_funded' => 'boolean',
        'students_notified_at' => 'datetime',
    ];

    protected $appends = ['formatted_deadline'];

    private const CATEGORY_LABELS = [
        'Bachelor' => 'بكالوريوس',
        'Master' => 'ماجستير',
        'PhD' => 'دكتوراه',
        'Short Course' => 'كورس قصير',
    ];

    private const CATEGORY_LABELS_EN = [
        'Bachelor' => 'Bachelor',
        'Master' => 'Master',
        'PhD' => 'PhD',
        'Short Course' => 'Short Course',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canReadApplicationProcess(): bool
    {
        $user = auth()->user();
        if ($user?->isAdmin() && $user->status === 'active' && ($user->isSuperAdmin() || in_array('scholarships-process', $user->permissions ?? [], true))) return true;
        return $this->process_enabled && $user && $user->status === 'active'
            && \DB::table('scholarship_process_access')->where('scholarship_id', $this->id)->where('user_id', $user->id)->where('status', 'granted')->exists();
    }

    public function getApplicationProcessAttribute(?string $value): ?string
    {
        return $this->canReadApplicationProcess() ? $value : null;
    }

    public static function categoryLabelFor(string $category): string
    {
        $labels = app()->getLocale() === 'en' ? self::CATEGORY_LABELS_EN : self::CATEGORY_LABELS;

        if (isset($labels[$category])) {
            return $labels[$category];
        }

        return app()->getLocale() === 'en'
            ? app(TranslationService::class)->translate($category)
            : $category;
    }

    /**
     * نسخة إنجليزية مترجمة آلياً بالذكاء الاصطناعي لأي حقل نصي/HTML بالمنحة،
     * تُستخدم بالـ Blade بدل الوصول المباشر للحقل عشان يشتغل التبديل بين
     * العربي والإنجليزي على محتوى الأدمن تلقائياً بدون أي إدخال يدوي إضافي.
     * لو اللغة الحالية عربي (أو الحقل فاضي) بيرجع القيمة الأصلية زي ما هي.
     */
    public function localized(string $field): ?string
    {
        $value = $this->{$field};

        if (app()->getLocale() !== 'en' || blank($value)) {
            return $value;
        }

        if ($field === 'title_ar' && filled($this->title_en) && !preg_match('/\\p{Arabic}/u', $this->title_en)) {
            return $this->title_en;
        }

        return app(TranslationService::class)->translate($value);
    }

    /**
     * نسخة إنجليزية من مصفوفة نصية (وسوم/تصنيفات مقترحة)، بنفس منطق localized().
     */
    public function localizedList(string $field): array
    {
        $value = $this->{$field} ?? [];

        if (app()->getLocale() !== 'en' || empty($value)) {
            return $value;
        }

        return app(TranslationService::class)->translateList($value);
    }

public function getFormattedDeadlineAttribute()
    {
        return $this->deadline->format('Y-m-d');
    }

    /**
     * قائمة المراحل الدراسية للمنحة - بترجع دايماً مصفوفة حتى لو المنحة
     * قديمة ولسا بس عندها category مفرد (توافق رجعي).
     */
    public function getCategoriesListAttribute(): array
    {
        return !empty($this->categories) ? $this->categories : array_filter([$this->category]);
    }

    /**
     * نص عربي جاهز للعرض يجمع كل المراحل الدراسية للمنحة، مثلاً "بكالوريوس، ماجستير".
     */
    public function getCategoryLabelAttribute(): string
    {
        $separator = app()->getLocale() === 'en' ? ', ' : '، ';

        return collect($this->categories_list)
            ->map(fn ($c) => self::categoryLabelFor($c))
            ->implode($separator);
    }

    public function getLogoImageAttribute($value)
    {
        return $this->resolveImageUrl($value);
    }

    public function getMainImageAttribute($value)
    {
        return $this->resolveImageUrl($value);
    }

    public function getMainImageMobileAttribute($value)
    {
        return $this->resolveImageUrl($value);
    }

    public function getMainImageEnAttribute($value)
    {
        return $this->resolveImageUrl($value);
    }

    public function getMainImageMobileEnAttribute($value)
    {
        return $this->resolveImageUrl($value);
    }

    /**
     * غلاف الغلاف المناسب للغة الواجهة الحالية: يرجع النسخة الإنجليزية لو
     * موجودة ولغة الموقع إنجليزي، وإلا يرجع للنسخة العربية/الافتراضية حتى
     * ما يظهر مكان فاضي لمنحة لسا ما انرفعلها غلاف إنجليزي مخصص.
     */
    public function getLocalizedMainImageAttribute(): ?string
    {
        return (app()->getLocale() === 'en' && $this->main_image_en) ? $this->main_image_en : $this->main_image;
    }

    public function getLocalizedMainImageMobileAttribute(): ?string
    {
        return (app()->getLocale() === 'en' && $this->main_image_mobile_en) ? $this->main_image_mobile_en : $this->main_image_mobile;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeMatchScore($query, $minScore = 0)
    {
        $user = auth()->user();
        if (!$user) return $query;

        $profile = $user->profile_data ?? [];
        
        // Simple match logic - extend as needed
        return $query->where(function($q) use ($profile) {
            $q->whereJsonContains('tags', $profile['category'] ?? '')
              ->orWhere('country', $profile['country'] ?? '');
        })->orderByRaw('
            CASE 
                WHEN JSON_CONTAINS(tags, ?,  "$") THEN 100
                WHEN country = ? THEN 80
                ELSE 50 
            END DESC', [$profile['category'] ?? '', $profile['country'] ?? '']);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'scholarship_favorites');
    }
}
