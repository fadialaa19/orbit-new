<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SiteLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_button_persists_selection_and_can_switch_back(): void
    {
        $this->from('/register')->post('/locale/en')->assertRedirect('/register')->assertSessionHas('locale', 'en');
        $this->get('/register')->assertOk()->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)
            ->assertSee('Create a new account')->assertSee('Read the policy');
        $this->get('/login')->assertOk()->assertSee('lang="en"', false)->assertSee('Log in');
        $this->from('/login')->post('/locale/ar')->assertRedirect('/login')->assertSessionHas('locale', 'ar');
        $this->get('/login')->assertOk()->assertSee('lang="ar"', false)->assertSee('تسجيل الدخول');
    }

    public function test_public_pages_render_in_english_without_raw_arabic_ui(): void
    {
        foreach (['/', '/about', '/services', '/contact', '/scholarships', '/announcements', '/privacy-policy', '/login', '/register'] as $path) {
            $response = $this->withSession(['locale' => 'en'])->get($path)->assertOk()->assertSee('dir="ltr"', false);
            $html = preg_replace('~<script\b[^>]*>.*?</script>|<style\b[^>]*>.*?</style>~si', '', $response->getContent());
            $visible = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertDoesNotMatchRegularExpression('/[\x{0621}-\x{064A}]/u', $visible, 'Untranslated UI on '.$path);
        }
    }

    public function test_student_and_admin_pages_use_selected_language(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $this->actingAs($student);
        foreach (['/dashboard/student', '/dashboard/profile', '/dashboard/settings', '/dashboard/scholarships', '/dashboard/announcements', '/dashboard/document-requests', '/dashboard/xp'] as $path) {
            $this->withSession(['locale' => 'en'])->get($path)->assertOk()
                ->assertSee('lang="en"', false)->assertSee('assets/js/localization.js', false);
        }
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']));
        foreach (['/admin/announcements', '/admin/scholarships', '/admin/settings'] as $path) {
            $this->withSession(['locale' => 'en'])->get($path)->assertOk()
                ->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)->assertSee('/locale/ar', false);
        }
    }

    public function test_disabled_switch_and_invalid_locale_safely_use_arabic(): void
    {
        Setting::set('language_switch_enabled', false);
        $this->withSession(['locale' => 'en'])->get('/login')->assertOk()->assertSee('lang="ar"', false);
        $this->post('/locale/en')->assertSessionMissing('locale');
        Setting::set('language_switch_enabled', true);
        $this->withSession(['locale' => 'invalid'])->get('/login')->assertOk()->assertSee('lang="ar"', false);
    }

    public function test_maintenance_page_uses_locale_before_short_circuiting_request(): void
    {
        Setting::set('maintenance_mode', true);
        $this->withSession(['locale' => 'en'])->get('/')->assertStatus(503)
            ->assertSee('lang="en"', false)->assertSee(__('تحسينات جارية', [], 'en'));
    }
}
