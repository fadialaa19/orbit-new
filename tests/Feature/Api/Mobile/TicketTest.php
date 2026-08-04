<?php

namespace Tests\Feature\Api\Mobile;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsMobileUser;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase, ActsAsMobileUser;

    public function test_student_can_reply_to_own_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => 'مشكلة تسجيل',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $response = $this->withMobileAuth($user)->postJson("/api/v1/tickets/{$ticket->id}/reply", [
            'message' => 'هل من تحديث؟',
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('chat_messages', [
            'messageable_id' => $ticket->id,
            'messageable_type' => SupportTicket::class,
            'sender_id' => $user->id,
            'sender_type' => 'user',
        ]);
    }

    public function test_student_cannot_reply_to_another_students_ticket(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = SupportTicket::create([
            'user_id' => $owner->id,
            'subject' => 'خاص',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $response = $this->withMobileAuth($intruder)->postJson("/api/v1/tickets/{$ticket->id}/reply", [
            'message' => 'محاولة تطفل',
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_reply_to_closed_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => 'تذكرة مغلقة',
            'priority' => 'medium',
            'status' => 'closed',
        ]);

        $response = $this->withMobileAuth($user)->postJson("/api/v1/tickets/{$ticket->id}/reply", [
            'message' => 'رسالة',
        ]);

        $response->assertStatus(400);
    }

    public function test_can_list_own_tickets(): void
    {
        $user = User::factory()->create();
        SupportTicket::create(['user_id' => $user->id, 'subject' => 'تذكرة 1', 'priority' => 'medium', 'status' => 'pending']);

        $response = $this->withMobileAuth($user)->getJson('/api/v1/tickets');

        $response->assertOk();
        $this->assertCount(1, $response->json('tickets'));
    }
}
