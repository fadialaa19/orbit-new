<?php

namespace Tests\Feature\Api\Mobile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsMobileUser;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase, ActsAsMobileUser;

    public function test_can_view_own_profile(): void
    {
        $user = User::factory()->create(['name' => 'Original Name']);

        $response = $this->withMobileAuth($user)->getJson('/api/v1/profile');

        $response->assertOk()->assertJsonPath('user.name', 'Original Name');
    }

    public function test_can_update_profile_and_recomputes_completion(): void
    {
        $user = User::factory()->create();

        $response = $this->withMobileAuth($user)->putJson('/api/v1/profile', [
            'name' => 'Updated Name',
            'phone' => '0999999999',
            'country' => 'Syria',
            'city' => 'Damascus',
            'national_id' => '12345',
            'passport_number' => '987654',
            'high_school_name' => 'Al Furat',
            'high_school_country' => 'Syria',
            'high_school_year' => 2020,
        ]);

        $response->assertOk();
        $user->refresh();
        $this->assertEquals('Updated Name', $user->name);
        $this->assertGreaterThan(0, $user->profile_completion);
    }

    public function test_update_rejects_invalid_gender(): void
    {
        $user = User::factory()->create();

        $response = $this->withMobileAuth($user)->putJson('/api/v1/profile', [
            'name' => 'Still Valid Name',
            'gender' => 'not-a-real-option',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('gender');
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/profile');

        $response->assertStatus(401);
    }
}
