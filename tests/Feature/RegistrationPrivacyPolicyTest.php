<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationPrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_explicit_privacy_consent(): void
    {
        foreach ([null, '0'] as $consent) {
            $data = $this->registrationData();
            if ($consent !== null) {
                $data['privacy_policy_accepted'] = $consent;
            }

            $this->from('/register')->post('/register', $data)
                ->assertRedirect('/register')
                ->assertSessionHasErrors('privacy_policy_accepted');

            $this->assertDatabaseMissing('users', ['email' => $data['email']]);
        }
    }

    public function test_registration_with_consent_continues_to_email_verification(): void
    {
        Notification::fake();

        $this->post('/register', $this->registrationData() + ['privacy_policy_accepted' => '1'])
            ->assertRedirect(route('verification.code.form'))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'privacy-student@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->verification_code_hash);
        $this->assertGuest();
    }

    public function test_registration_page_contains_consent_and_inline_policy(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/register')->assertOk()
            ->assertSee('name="privacy_policy_accepted"', false)
            ->assertSee('<dialog', false)
            ->assertSee('privacyPolicy.showModal()', false)
            ->assertSee('1. المعلومات التي نجمعها');
        $this->withSession(['locale' => 'en'])->get('/register')->assertOk()
            ->assertSee('I agree to the privacy policy and terms of use.')
            ->assertSee('1. Information we collect');
    }

    private function registrationData(): array
    {
        return [
            'name' => 'Privacy Student',
            'email' => 'privacy-student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }
}