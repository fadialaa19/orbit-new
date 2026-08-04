<?php

namespace Tests\Feature\Api\Mobile;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsMobileUser;
use Tests\TestCase;

class ScholarshipTest extends TestCase
{
    use RefreshDatabase, ActsAsMobileUser;

    private function makeScholarship(array $overrides = []): Scholarship
    {
        return Scholarship::create(array_merge([
            'title_ar' => 'منحة تجريبية',
            'title_en' => 'Test Scholarship',
            'country' => 'Turkey',
            'university' => 'Test University',
            'deadline' => now()->addMonth(),
            'description' => 'وصف تجريبي',
            'coverage' => ['full_tuition' => true],
            'category' => 'Bachelor',
            'status' => 'active',
        ], $overrides));
    }

    public function test_can_list_active_scholarships(): void
    {
        $user = User::factory()->create();
        $this->makeScholarship();
        $this->makeScholarship(['status' => 'closed']);

        $response = $this->withMobileAuth($user)->getJson('/api/v1/scholarships');

        $response->assertOk();
        $this->assertCount(1, $response->json('scholarships'));
    }

    public function test_can_view_scholarship_detail(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship();

        $response = $this->withMobileAuth($user)->getJson("/api/v1/scholarships/{$scholarship->id}");

        $response->assertOk()->assertJsonPath('scholarship.id', $scholarship->id);
    }

    public function test_expired_scholarship_returns_404(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship(['status' => 'closed']);

        $response = $this->withMobileAuth($user)->getJson("/api/v1/scholarships/{$scholarship->id}");

        $response->assertStatus(404);
    }

    public function test_can_toggle_favorite(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship();

        $add = $this->withMobileAuth($user)->postJson("/api/v1/scholarships/{$scholarship->id}/favorite");
        $add->assertOk()->assertJsonPath('favorited', true);

        $remove = $this->withMobileAuth($user)->postJson("/api/v1/scholarships/{$scholarship->id}/favorite");
        $remove->assertOk()->assertJsonPath('favorited', false);
    }

    public function test_favorites_list_only_contains_favorited_scholarships(): void
    {
        $user = User::factory()->create();
        $favorited = $this->makeScholarship(['title_ar' => 'مفضلة']);
        $this->makeScholarship(['title_ar' => 'غير مفضلة']);

        $user->favoriteScholarships()->attach($favorited->id);

        $response = $this->withMobileAuth($user)->getJson('/api/v1/favorites');

        $response->assertOk();
        $ids = collect($response->json('scholarships'))->pluck('id')->all();
        $this->assertEquals([$favorited->id], $ids);
    }
}
