<?php

namespace Tests\Feature;

use App\Models\PrivacyPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_editor_starts_with_current_policy_and_has_both_languages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']));
        $this->get('/admin/privacy-policy')->assertOk()->assertSee('content_ar', false)
            ->assertSee('content_en', false)->assertSee('OrbitRichText', false)->assertSee('Information we collect');
    }

    public function test_saved_policy_is_shared_by_public_page_and_registration_in_both_languages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']));
        $data = ['content_ar' => '<h2>سياسات جديدة للطالب</h2><p><strong>حماية البيانات</strong> <a href="https://example.com/privacy">تفاصيل السياسات</a></p>',
            'content_en' => '<h2>Updated student policies</h2><p><strong>Data protection</strong></p>'];
        $this->put('/admin/privacy-policy', $data)->assertRedirect('/admin/privacy-policy')->assertSessionHas('success');
        $this->assertSame(1, PrivacyPolicy::count());
        auth()->logout();
        foreach (['/privacy-policy', '/register'] as $path) {
            $this->withSession(['locale' => 'ar'])->get($path)->assertOk()->assertSee('سياسات جديدة للطالب')
                ->assertSee('<strong>حماية البيانات</strong>', false)->assertSee('https://example.com/privacy');
            $this->withSession(['locale' => 'en'])->get($path)->assertOk()->assertSee('Updated student policies')
                ->assertDontSee('سياسات جديدة للطالب')->assertSee('Last updated:');
        }
    }

    public function test_policy_edit_requires_administration_permission(): void
    {
        $this->get('/admin/privacy-policy')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'student', 'status' => 'active', 'permissions' => []]));
        $this->get('/admin/privacy-policy')->assertForbidden();
        $this->put('/admin/privacy-policy', ['content_ar' => 'x', 'content_en' => 'y'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active', 'permissions' => ['admins']]));
        $this->get('/admin/privacy-policy')->assertOk();
    }

    public function test_empty_and_unsafe_markup_cannot_replace_policy(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']));
        $this->put('/admin/privacy-policy', ['content_ar' => '<p>&nbsp;</p>', 'content_en' => '<p>Policy</p>'])->assertSessionHasErrors('content_ar');
        $this->assertSame(0, PrivacyPolicy::count());
        $this->put('/admin/privacy-policy', [
            'content_ar' => '<p onclick="alert(1)" style="color:red;background-image:url(x)">نص صالح</p><script>alert(1)</script><a href="javascript:alert(1)">رابط</a>',
            'content_en' => '<p>Safe policy</p>',
        ])->assertRedirect('/admin/privacy-policy');
        $html = PrivacyPolicy::first()->content_ar;
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('background-image', $html);
        $this->assertStringContainsString('color:red', $html);
    }
}
