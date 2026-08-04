<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Setting;

/**
 * Public feature-flag surface so the mobile app can show/hide whole sections
 * (community tab, document-request tab, AI chat) exactly like the Blade
 * views do via Setting::get() checks - no auth required, same as those
 * settings being baked into publicly-served pages today.
 */
class SettingsController extends Controller
{
    public function index()
    {
        return response()->json([
            'communities_enabled' => Setting::get('communities_enabled', true),
            'document_service_enabled' => Setting::get('document_service_enabled', true),
            'ai_chat_enabled' => Setting::get('ai_chat_enabled', true),
            'admin_chat_enabled' => Setting::get('admin_chat_enabled', true),
            'maintenance_mode' => Setting::get('maintenance_mode', false),
            'maintenance_message' => Setting::get('maintenance_message'),
            'campaign_banner' => [
                'headline' => Setting::get('campaign_banner_headline'),
                'target_at' => Setting::get('campaign_banner_target_at'),
                'expired_title' => Setting::get('campaign_banner_expired_title'),
                'expired_text' => Setting::get('campaign_banner_expired_text'),
                'button_text' => Setting::get('campaign_banner_button_text'),
                'button_url' => Setting::get('campaign_banner_button_url'),
                'xp_gift' => Setting::get('campaign_banner_xp_gift'),
            ],
            'contact' => [
                'email' => Setting::get('contact_email'),
                'phone' => Setting::get('contact_phone'),
                'facebook_url' => Setting::get('facebook_url'),
                'instagram_url' => Setting::get('instagram_url'),
                'whatsapp_url' => Setting::get('whatsapp_url'),
                'telegram_url' => Setting::get('telegram_url'),
            ],
        ]);
    }
}
