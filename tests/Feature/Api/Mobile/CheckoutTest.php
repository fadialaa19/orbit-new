<?php

namespace Tests\Feature\Api\Mobile;

use App\Models\Order;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsMobileUser;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase, ActsAsMobileUser;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests target the manual bank-transfer flow specifically;
        // pin free_mode off regardless of the local .env so they're
        // deterministic (FREE_MODE is a real prod/dev toggle, see
        // CheckoutController).
        config(['app.free_mode' => false]);
    }

    private function makeScholarship(): Scholarship
    {
        return Scholarship::create([
            'title_ar' => 'منحة تجريبية',
            'country' => 'Turkey',
            'university' => 'Test University',
            'deadline' => now()->addMonth(),
            'description' => 'وصف',
            'coverage' => [],
            'category' => 'Bachelor',
            'status' => 'active',
            'price' => 100,
        ]);
    }

    public function test_can_submit_manual_bank_transfer_payment(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship();

        $response = $this->withMobileAuth($user)->postJson("/api/v1/scholarships/{$scholarship->id}/pay", [
            'payment_method' => 'bank_transfer',
            'transaction_id' => 'TXN123',
            'bank_name' => 'Test Bank',
            'transfer_from' => 'Test Sender',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'pending',
            'transaction_id' => 'TXN123',
        ]);
    }

    public function test_cannot_submit_second_pending_payment_for_same_scholarship(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship();

        Order::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'amount' => 100,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
            'transaction_id' => 'FIRST',
            'bank_name' => 'Bank',
            'transfer_from' => 'Sender',
        ]);

        $response = $this->withMobileAuth($user)->postJson("/api/v1/scholarships/{$scholarship->id}/pay", [
            'payment_method' => 'bank_transfer',
            'transaction_id' => 'SECOND',
            'bank_name' => 'Test Bank',
            'transfer_from' => 'Test Sender',
        ]);

        $response->assertStatus(409);
    }

    public function test_payment_validation_requires_required_fields(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->makeScholarship();

        $response = $this->withMobileAuth($user)->postJson("/api/v1/scholarships/{$scholarship->id}/pay", []);

        $response->assertStatus(422)->assertJsonValidationErrors(['payment_method', 'transaction_id', 'bank_name', 'transfer_from']);
    }
}
