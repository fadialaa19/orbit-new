<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Room;
use App\Models\ScholarshipApplication;
use App\Traits\ResolvesImageUrl;
use Laravel\Sanctum\HasApiTokens;


class User extends Authenticatable
{
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('phone')) $user->phone_verified_at = null;
        });
    }
    use ResolvesImageUrl, HasApiTokens;

    /**
     * Required by Laravel's verification logic.
     */
    public function getEmailForVerification(): string
    {
        return (string) $this->email;
    }

    /**
     * إشعار Reset Password الافتراضي من Laravel بيبني الإيميل بالإنجليزي
     * دايماً (نصوص مكتوبة مباشرة كمفتاح ترجمة بدون ملف ترجمة عربي مطابق)،
     * بغض النظر عن لغة الموقع - هون بنستخدم إشعار مخصص بقالب Blade عربي.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Resolve the stored avatar path to a usable URL, built fresh against the
     * current storage disk every time (rather than trusting a pre-baked URL),
     * same approach as Scholarship::resolveImageUrl().
     */
    public function getAvatarAttribute(?string $value): ?string
    {
        return $this->resolveImageUrl($value);
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
protected $fillable = [
        'name',
        'name_en',
        'gender',
        'email',
        'password',
        'role',
        'job_title',
        'team_bio',
        'show_on_team',
        'is_hidden',
        'instagram_url',
        'facebook_url',
        'telegram_url',
        'linkedin_url',
        'whatsapp_url',
        'twitter_url',
        'xp',          // 👈 أضف هذا السطر
        'referred_by',
        'referral_reward_granted',
        'total_time_spent_seconds',
        'permissions',
        'preferences',
        'status',
        'phone',
        'birthdate',
        'country',
        'city',
        'degree',
        'field_of_study',
        'university',
        'graduation_year',
        'bio',
        'avatar',
        'languages',
        'achievements',
        'documents',
        'profile_completion',
        'profile_completion_override',
        'xp',
        'xp_active_seconds',
        'xp_last_heartbeat_at',
        'level',
        // Education - High School (Required)
        'high_school_name',
        'high_school_country',
        'high_school_gpa',
        'high_school_certificate',
        'high_school_year',
        'high_school_branch',
        // Education - Diploma (Optional)
        'diploma_institute',
        'diploma_country',
        'diploma_year',
        'diploma_degree',
        'diploma_gpa',
        // Education - Bachelor's (Optional)
        'bachelor_university',
        'bachelor_country',
        'bachelor_year',
        'bachelor_degree',
        'bachelor_gpa',
        // Education - Master's (Optional)
        'master_university',
        'master_country',
        'master_year',
        'master_degree',
        'master_gpa',
        'master_certificate',
        // Personal IDs
        'national_id',
        'passport_number',
        'passport_expiry',
        'passport_country',
        // Documents
        'required_documents',
        'optional_documents',
    ];

    protected $casts = [
        'permissions' => 'array', // هاد السطر سيعامل الحقل كمصفوفة PHP طبيعية
        'xp_last_heartbeat_at' => 'datetime',
        'referral_reward_granted' => 'boolean',
        'show_on_team' => 'boolean',
        'verification_code_expires_at' => 'datetime',
    ];

    public function xpTransactions()
    {
        return $this->hasMany(\App\Models\XpTransaction::class);
    }


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'finance_totp_secret', 'finance_totp_confirmed_at',
        'password',
        'remember_token',
        'verification_code_hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'finance_totp_secret' => 'encrypted',
            'finance_totp_confirmed_at' => 'datetime',
            'account_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthdate' => 'date',
            'passport_expiry' => 'date',
            'languages' => 'array',
            'achievements' => 'array',
            'documents' => 'array',
            'required_documents' => 'array',
            'optional_documents' => 'array',
            'education_summary' => 'array',
            'preferences' => 'array',
            'is_hidden' => 'boolean',
        ];
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function scopeStudents($query)
    {
        return $query->where('role', 'student');
    }

    public function scopeAdmins($query)
    {
        return $query->whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin', 'admin']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'scholarship_admin', 'support_admin', 'admin'], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function favoriteScholarships()
    {
        return $this->belongsToMany(Scholarship::class, 'scholarship_favorites');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function scholarshipApplications()
    {
        return $this->hasMany(ScholarshipApplication::class);
    }

    public function documents()
    {
        return $this->hasMany(StudentDocument::class);
    }


    /**
     * Calculate profile completion percentage
     */
    public function calculateProfileCompletion(): int
    {
        if ($this->profile_completion_override !== null) {
            return min(100, max(0, (int) $this->profile_completion_override));
        }

        // A fully completed profile without its photo is worth 40%. The photo
        // is worth 9%, and the five required documents complete the last 51%.
        $profileFields = [
            'name', 'name_en', 'gender', 'phone', 'birthdate', 'country', 'city',
            'national_id', 'passport_number', 'passport_country', 'passport_expiry',
            'high_school_name', 'high_school_country', 'high_school_branch',
            'high_school_year', 'high_school_gpa',
        ];
        $filledProfileFields = collect($profileFields)->filter(
            fn (string $field) => filled($this->{$field})
        )->count();

        $completion = (int) round(($filledProfileFields / count($profileFields)) * 40);
        $completion += filled($this->getRawOriginal('avatar')) ? 9 : 0;

        $requiredDocKeys = ['passport', 'national_id', 'high_school_cert', 'birth_cert', 'cv'];
        $uploadedCategories = $this->documents()->pluck('category');
        $requiredDocsFilled = $uploadedCategories->intersect($requiredDocKeys)->unique()->count();
        $completion += (int) round(($requiredDocsFilled / count($requiredDocKeys)) * 51);

        return min(100, $completion);
    }

    /**
     * Get education summary for view consistency
     */
    public function getEducationSummaryAttribute()
    {
        return [
            'high_school' => !empty($this->high_school_name),
            'diploma' => !empty($this->diploma_institute),
            'bachelor' => !empty($this->bachelor_university),
            'master' => !empty($this->master_university),
        ];
    }

    /**
     * Get the initials of the user's name
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';
        foreach ($words as $word) {
            $initials .= mb_substr($word, 0, 1);
        }
        return mb_strtoupper(mb_substr($initials, 0, 2));
    }
}
