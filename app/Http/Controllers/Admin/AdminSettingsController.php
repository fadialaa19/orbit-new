<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class AdminSettingsController extends Controller
{
    /**
     * عرض صفحة الإعدادات
     */
    public function index()
    {
        // جلب الإعدادات أو إنشاء سجل افتراضي إذا لم يوجد
        $setting = Setting::firstOrCreate(['id' => 1]);
        
        return view('admin.settings', compact('setting'));
    }

    /**
     * تحديث الإعدادات
     */
    /**
     * تحديث الإعدادات
     */
    public function update(Request $request)
    {
        // 1. جلب السجل أولاً أو إنشاؤه لضمان الأمان
        $setting = \App\Models\Setting::firstOrCreate(['id' => 1]);

        // 2. معالجة وضع الصيانة والتوقيت
        $setting->maintenance_mode = $request->has('maintenance_mode');
        $setting->document_service_enabled = $request->has('document_service_enabled');
        $setting->communities_enabled = $request->has('communities_enabled');
        $setting->ai_chat_enabled = $request->has('ai_chat_enabled');
        $setting->communications_enabled = $request->has('communications_enabled');
        $setting->xp_enabled = $request->has('xp_enabled');
        $setting->dark_mode_enabled = $request->has('dark_mode_enabled');
        $setting->language_switch_enabled = $request->has('language_switch_enabled');
        $setting->announcements_enabled = $request->has('announcements_enabled');
        $setting->meets_enabled = $request->has('meets_enabled');
        $setting->qr_login_enabled = $request->has('qr_login_enabled');

        // شات المدراء الداخلي: التفعيل/الإيقاف محصور بالمدير العام فقط، حتى
        // لو أدمن آخر عنده صلاحية "admins" الأشمل ما يقدر يلمسه من هون.
        if (auth()->user()->role === 'super_admin') {
            $setting->admin_chat_enabled = $request->has('admin_chat_enabled');
        }
        
        if ($setting->maintenance_mode && $request->filled('maintenance_until')) {
            $setting->maintenance_until = $request->maintenance_until;
        } else {
            // إذا تم إغلاق وضع الصيانة أو ترك الحقل فارغاً، نلغي المؤقت
            $setting->maintenance_until = null;
        }

        // 3. تحديث النصوص والبيانات الأساسية
        $setting->site_name = $request->site_name ?? $setting->site_name ?? 'Orbit';
        $setting->primary_color = $request->primary_color ?? $setting->primary_color ?? '#6366f1';
        $setting->ai_api_key = $request->ai_api_key;
        $setting->maintenance_message = $request->maintenance_message;

        // بيانات التواصل والروابط الاجتماعية (تظهر بالفوتر وصفحة "تواصل معنا")
        $request->validate([
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'facebook_url' => 'nullable|url|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'whatsapp_url' => 'nullable|url|max:500',
            'telegram_url' => 'nullable|url|max:500',
        ]);
        $setting->contact_email = $request->contact_email;
        $setting->contact_phone = $request->contact_phone;
        $setting->facebook_url = $request->facebook_url;
        $setting->instagram_url = $request->instagram_url;
        $setting->whatsapp_url = $request->whatsapp_url;
        $setting->telegram_url = $request->telegram_url;

        // بانر الحملة بالصفحة الرئيسية: يظهر تلقائياً إذا عبّى الأدمن العنوان
        // فقط، ويختفي تلقائياً إذا تركه فاضي - بدون مفتاح تفعيل/إيقاف منفصل.
        $request->validate([
            'campaign_banner_headline' => 'nullable|string|max:255',
            'campaign_banner_target_at' => 'nullable|date',
            'campaign_banner_expired_title' => 'nullable|string|max:255',
            'campaign_banner_expired_text' => 'nullable|string|max:1000',
            'campaign_banner_button_text' => 'nullable|string|max:100',
            'campaign_banner_button_url' => 'nullable|string|max:500',
            'campaign_banner_xp_gift' => 'nullable|integer|min:1|max:100000',
            'campaign_banner_enabled' => 'nullable|boolean',
        ]);
        $setting->campaign_banner_headline = $request->campaign_banner_headline;
        $setting->campaign_banner_target_at = $request->campaign_banner_target_at;
        $setting->campaign_banner_expired_title = $request->campaign_banner_expired_title;
        $setting->campaign_banner_expired_text = $request->campaign_banner_expired_text;
        $setting->campaign_banner_button_text = $request->campaign_banner_button_text;
        $setting->campaign_banner_button_url = $request->campaign_banner_button_url;
        $setting->campaign_banner_xp_gift = $request->campaign_banner_xp_gift;
        $setting->campaign_banner_enabled = $request->boolean('campaign_banner_enabled');

        // 4. تحديث مصفوفة بوابات الدفع بشكل آمن ودقيق
        $gateways = $request->payment_gateways ?? [];
        foreach ($gateways as $index => $gateway) {
            // التحقق مما إذا كان حقل الـ active قادماً في الـ request ومحدد كـ checkbox
            // يقبل الحالات: موجود، أو قيمته تساوي 'on' أو 1
            $isActive = isset($gateway['active']) && ($gateway['active'] == 'on' || $gateway['active'] == 1 || $gateway['active'] == true);
            
            $gateways[$index]['name'] = $gateway['name'] ?? 'بوابة دفع';
            $gateways[$index]['account_number'] = $gateway['account_number'] ?? '';
            $gateways[$index]['active'] = $isActive;
        }
        $setting->payment_gateways = $gateways;

        // 5. رفع الصور والشعارات (Logos)
        if ($request->hasFile('logo')) {
            $logoName = 'logo.png';
            // Best-effort cleanup: some S3-compatible backends (e.g. Cloudflare R2)
            // return 403 instead of 404 for a HeadObject on a missing key, which
            // makes exists() throw rather than return false. Just attempt the
            // delete directly and ignore failures.
            try {
                \Storage::disk('public')->delete('logos/'.$logoName);
            } catch (\Throwable $e) {
            }
            $request->file('logo')->storeAs('logos', $logoName, 'public');
            $setting->logo_path = 'logos/' . $logoName;
        }

        if ($request->hasFile('favicon')) {
            $favName = 'favicon.png';
            try {
                \Storage::disk('public')->delete('favicons/'.$favName);
            } catch (\Throwable $e) {
            }
            $request->file('favicon')->storeAs('favicons', $favName, 'public');
            $setting->favicon_path = 'favicons/' . $favName;
        }

        // 6. حفظ التعديلات في قاعدة البيانات ومسح الكاش فوراً
        $setting->save();
        \Illuminate\Support\Facades\Cache::flush();

        return back()->with('success', __('تم تحديث الإعدادات بنجاح وحفظ بوابات الدفع ✨'));
    }
}