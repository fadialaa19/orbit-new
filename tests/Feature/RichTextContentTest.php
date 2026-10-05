<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RichTextContentTest extends TestCase
{
    use RefreshDatabase;

    private const HTML = '<h2>عنوان</h2><p>عادي <strong>عريض</strong> <a href="https://example.com/apply">رابط</a></p>';

    public function test_all_admin_editor_pages_use_shared_configuration(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']));
        $scholarship = $this->scholarship(self::HTML);

        foreach (['/admin/announcements', '/admin/scholarships', "/admin/scholarships/{$scholarship->id}/edit"] as $path) {
            $response = $this->get($path)->assertOk()
                ->assertSee('assets/js/rich-text-editor.js', false)
                ->assertSee('OrbitRichText.create', false);

            $this->assertSame(1, substr_count($response->getContent(), 'src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"'));
        }
    }

    public function test_announcement_html_survives_save_and_public_display(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'active']))
            ->post('/admin/announcements', [
                'icon' => '📢',
                'title' => 'إعلان تجريبي',
                'body' => 'ملخص الإعلان',
                'type' => 'info',
                'content' => self::HTML,
            ])->assertSessionHasNoErrors()->assertRedirect('/admin/announcements');

        $announcement = Announcement::firstOrFail();
        $this->assertSame(self::HTML, $announcement->content);
        $this->withSession(['locale' => 'ar'])->get("/announcements/{$announcement->id}")
            ->assertOk()->assertSee('rich-text-content', false)->assertSee(self::HTML, false);
    }

    public function test_scholarship_description_preserves_html_and_legacy_plain_text(): void
    {
        $scholarship = $this->scholarship(self::HTML);

        $this->withSession(['locale' => 'ar'])->get("/scholarships/{$scholarship->id}")
            ->assertOk()->assertSee('rich-text-content', false)->assertSee(self::HTML, false)
            ->assertDontSee('&lt;strong&gt;', false);

        $scholarship->update(['description' => "السطر الأول\nالسطر الثاني"]);
        $this->get("/scholarships/{$scholarship->id}")->assertOk()
            ->assertSee("السطر الأول<br />\nالسطر الثاني", false);
    }

    private function scholarship(string $description): Scholarship
    {
        return Scholarship::create([
            'title_ar' => 'منحة تجريبية',
            'title_en' => 'Test Scholarship',
            'country' => 'فلسطين',
            'university' => 'جامعة تجريبية',
            'deadline' => now()->addMonth(),
            'status' => 'active',
            'category' => 'Bachelor',
            'coverage' => [],
            'description' => $description,
        ]);
    }
}
