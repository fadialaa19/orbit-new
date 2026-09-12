<?php

namespace Tests\Feature;

use App\Models\ServiceTicket;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ServiceTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_submit_without_a_file_and_undo_within_five_seconds(): void
    {
        $staff = StaffMember::create([
            'name' => 'Ticket Employee',
            'email' => 'ticket.employee@example.com',
            'password' => Hash::make('password'),
            'staff_role' => 'employee',
            'status' => 'active',
            'can_access_tickets' => true,
        ]);

        $ticket = ServiceTicket::create([
            'title' => 'CV service',
            'student_site_id' => 'ORB-100',
            'status' => 'claimed',
            'claimed_by' => $staff->id,
        ]);

        $this->actingAs($staff, 'staff')
            ->post(route('staff.tickets.submit', $ticket), ['submission_note' => 'Finished without a file'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('submitted', $ticket->status);
        $this->assertNotNull($ticket->undo_until);
        $this->assertNull($ticket->deliverable_paths);

        $this->actingAs($staff, 'staff')
            ->post(route('staff.tickets.submit.undo', $ticket))
            ->assertRedirect();

        $this->assertSame('claimed', $ticket->fresh()->status);
    }

    public function test_admin_must_add_a_reason_when_returning_a_submitted_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $ticket = ServiceTicket::create([
            'title' => 'Application service',
            'student_site_id' => 'ORB-101',
            'status' => 'submitted',
            'submitted_at' => now()->subMinute(),
            'undo_until' => now()->subSeconds(55),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.service-tickets.show', $ticket))
            ->post(route('admin.service-tickets.reject', $ticket), ['rejection_reason' => 'Please correct the dates'])
            ->assertRedirect(route('admin.service-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('claimed', $ticket->status);
        $this->assertSame('Please correct the dates', $ticket->rejection_reason);
    }

    public function test_admin_students_page_renders_profile_completion_column(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        User::factory()->create(['role' => 'student', 'status' => 'active']);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('اكتمال الملف');
    }
}
