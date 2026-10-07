<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'xp_interval_seconds', 'xp_interval_reward', 'document_whatsapp_number',
        'verification_min_seconds', 'verification_min_completion', 'verification_extra_requirements',
        'site_name',
        'logo_path',
        'favicon_path',
        'primary_color',
        'payment_gateways',
        'ai_api_key',
        'maintenance_mode',
        'maintenance_message',
        'contact_email',
        'contact_phone',
        'facebook_url',
        'instagram_url',
        'whatsapp_url',
        'telegram_url',
        'document_service_enabled',
        'communities_enabled',
        'ai_chat_enabled',
        'admin_chat_enabled',
        'communications_enabled',
        'xp_enabled',
        'dark_mode_enabled',
        'language_switch_enabled',
        'announcements_enabled',
        'meets_enabled',
        'qr_login_enabled',
        'campaign_banner_headline',
        'campaign_banner_target_at',
        'campaign_banner_expired_title',
        'campaign_banner_expired_text',
        'campaign_banner_button_text',
        'campaign_banner_button_url',
        'campaign_banner_xp_gift',
        'campaign_banner_enabled',
    ];

    protected $casts = [
        'payment_gateways' => 'array',
        'maintenance_mode' => 'boolean',
        'document_service_enabled' => 'boolean',
        'communities_enabled' => 'boolean',
        'ai_chat_enabled' => 'boolean',
        'admin_chat_enabled' => 'boolean',
        'communications_enabled' => 'boolean',
        'xp_enabled' => 'boolean',
        'dark_mode_enabled' => 'boolean',
        'language_switch_enabled' => 'boolean',
        'announcements_enabled' => 'boolean',
        'meets_enabled' => 'boolean',
        'qr_login_enabled' => 'boolean',
        'campaign_banner_target_at' => 'datetime',
        'campaign_banner_enabled' => 'boolean',
    ];

    public static function get($key, $default = null)
    {
        return Cache::remember('setting_' . $key, 3600, function () use ($key, $default) {
            return self::first()?->$key ?? $default;
        });
    }

    public static function set($key, $value)
    {
        Cache::forget('setting_' . $key);
        self::updateOrCreate(['id' => 1], [$key => $value]);
    }
}
