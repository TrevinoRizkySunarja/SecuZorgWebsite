<?php

namespace Tests\Feature;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\LeaveRequestDecided;
use App\Notifications\LeaveRequestSubmitted;
use App\Support\LeaveBalance;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LeaveTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 10:00'); // maandag
        Notification::fake();
        $this->manager = User::factory()->manager()->create();
        $this->employee = User::factory()->create(['contract_hours' => 32]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function request(array $data = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->employee)->post(route('employee.leave.store'), array_merge([
            'type' => 'vakantie',
            'all_day' => '1',
            'start_date' => '2027-01-04', // ma
            'end_date' => '2027-01-08',   // vr
            'reason' => 'Wintersport',
        ], $data));
    }

    public function test_employee_can_request_full_days_and_managers_are_notified(): void
    {
        $this->request()->assertSessionHasNoErrors()->assertRedirect(route('employee.leave.index'));

        $leave = LeaveRequest::sole();
        $this->assertSame(LeaveStatus::Pending, $leave->status);
        $this->assertSame('2027-01-09 00:00', $leave->ends_at->format('Y-m-d H:i'));
        $this->assertEquals(32.0, (float) $leave->hours); // 5 werkdagen × 6,4 uur
        $this->assertSame('Wintersport', $leave->reason);
        $this->assertStringNotContainsString('Wintersport', (string) $leave->getRawOriginal('reason'), 'Reden moet versleuteld zijn');

        Notification::assertSentTo($this->manager, LeaveRequestSubmitted::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave_requested']);
    }

    public function test_partial_day_uses_actual_hours(): void
    {
        $this->request(['type' => 'arts', 'all_day' => '0', 'start_date' => '2026-12-17', 'start_time' => '09:00', 'end_time' => '11:30', 'reason' => null])
            ->assertSessionHasNoErrors();

        $leave = LeaveRequest::sole();
        $this->assertFalse($leave->all_day);
        $this->assertEquals(2.5, (float) $leave->hours);
        $this->assertTrue($leave->starts_at->isSameDay($leave->ends_at));
    }

    public function test_hours_follow_the_roster_when_shifts_exist(): void
    {
        $location = Location::factory()->create();
        Shift::factory()->create(['user_id' => $this->employee->id, 'location_id' => $location->id, 'starts_at' => '2026-12-19 07:00', 'ends_at' => '2026-12-19 19:00', 'break_minutes' => 60]);

        $this->request(['start_date' => '2026-12-19', 'end_date' => '2026-12-20'])->assertSessionHasNoErrors(); // weekend

        $this->assertEquals(11.0, (float) LeaveRequest::sole()->hours);
    }

    public function test_invalid_requests_are_refused(): void
    {
        $this->request(['end_date' => '2027-01-01'])->assertSessionHasErrors('end_date');                  // eind vóór begin
        $this->request(['start_date' => '2026-10-01', 'end_date' => '2026-10-02'])->assertSessionHasErrors('start_date'); // te ver terug
        $this->request(['type' => 'bijzonder', 'reason' => ''])->assertSessionHasErrors('reason');          // reden verplicht
        $this->request(['type' => 'hack'])->assertSessionHasErrors('type');
        $this->request(['all_day' => '0', 'start_date' => '2026-12-17', 'start_time' => '12:00', 'end_time' => '09:00'])->assertSessionHasErrors('end_time');
        $this->request(['end_date' => '2027-06-01'])->assertSessionHasErrors('end_date');                  // > 90 dagen

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_overlapping_own_request_is_refused(): void
    {
        $this->request();
        $this->request(['start_date' => '2027-01-07', 'end_date' => '2027-01-12'])->assertSessionHasErrors('start_date');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_employee_can_cancel_pending_but_not_approved_or_others(): void
    {
        $this->request();
        $leave = LeaveRequest::sole();
        $other = LeaveRequest::factory()->create();

        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $other))->assertNotFound();
        $this->assertSame(LeaveStatus::Pending, $other->fresh()->status);

        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $leave))->assertRedirect();
        $this->assertSame(LeaveStatus::Cancelled, $leave->fresh()->status);

        $approved = LeaveRequest::factory()->approved()->create(['user_id' => $this->employee->id, 'starts_at' => '2027-03-01', 'ends_at' => '2027-03-02']);
        $this->actingAs($this->employee)->post(route('employee.leave.cancel', $approved))->assertForbidden();
    }

    public function test_employee_cannot_review_or_see_manager_screens(): void
    {
        $leave = LeaveRequest::factory()->create(['user_id' => $this->employee->id]);

        $this->actingAs($this->employee)->get(route('manager.leave.index'))->assertForbidden();
        $this->actingAs($this->employee)->post(route('manager.leave.approve', $leave), ['hours' => 0])->assertForbidden();
        $this->assertSame(LeaveStatus::Pending, $leave->fresh()->status);
    }

    public function test_status_cannot_be_set_by_employee_via_mass_assignment(): void
    {
        $this->request(['status' => 'approved', 'hours' => 0, 'reviewed_by' => $this->manager->id]);

        $leave = LeaveRequest::sole();
        $this->assertSame(LeaveStatus::Pending, $leave->status);
        $this->assertNull($leave->reviewed_by);
        $this->assertEquals(32.0, (float) $leave->hours);
    }

    public function test_manager_approves_opens_shifts_and_balance_is_updated(): void
    {
        $location = Location::factory()->create();
        $shift = Shift::factory()->create(['user_id' => $this->employee->id, 'location_id' => $location->id, 'starts_at' => '2027-01-05 07:00', 'ends_at' => '2027-01-05 15:00']);
        $this->request();
        $leave = LeaveRequest::sole();

        $this->actingAs($this->manager)->get(route('manager.leave.show', $leave))->assertOk()->assertSee('Goedkeuren');

        $this->actingAs($this->manager)->post(route('manager.leave.approve', $leave), ['hours' => 30, 'open_shifts' => 1, 'review_note' => 'Veel plezier'])
            ->assertRedirect(route('manager.leave.index'));

        $leave->refresh();
        $this->assertSame(LeaveStatus::Approved, $leave->status);
        $this->assertSame($this->manager->id, $leave->reviewed_by);
        $this->assertEquals(30.0, (float) $leave->hours);
        $this->assertNull($shift->fresh()->user_id);

        $balance = LeaveBalance::for($this->employee, 2027);
        $this->assertEquals(128.0, $balance->entitlement); // 4 × 32
        $this->assertEquals(30.0, $balance->used);
        $this->assertEquals(98.0, $balance->remaining());

        Notification::assertSentTo($this->employee, LeaveRequestDecided::class);

        // Tweede keer beoordelen kan niet.
        $this->actingAs($this->manager)->post(route('manager.leave.reject', $leave), ['review_note' => 'Toch niet'])->assertForbidden();
    }

    public function test_reject_requires_a_note(): void
    {
        $this->request();
        $leave = LeaveRequest::sole();

        $this->actingAs($this->manager)->post(route('manager.leave.reject', $leave), ['review_note' => ''])->assertSessionHasErrors('review_note');
        $this->actingAs($this->manager)->post(route('manager.leave.reject', $leave), ['review_note' => 'Te weinig bezetting'])->assertRedirect();

        $this->assertSame(LeaveStatus::Rejected, $leave->fresh()->status);
        Notification::assertSentTo($this->employee, LeaveRequestDecided::class);
    }

    public function test_shift_cannot_be_planned_during_approved_leave(): void
    {
        LeaveRequest::factory()->approved()->create(['user_id' => $this->employee->id, 'starts_at' => '2027-01-04 00:00', 'ends_at' => '2027-01-09 00:00']);
        $location = Location::factory()->create();

        $this->actingAs($this->manager)->post(route('manager.shifts.store'), [
            'user_id' => $this->employee->id, 'location_id' => $location->id, 'date' => '2027-01-06',
            'start_time' => '07:00', 'end_time' => '15:00', 'break_minutes' => 30,
        ])->assertSessionHasErrors('user_id');

        $this->assertSame(0, Shift::count());
    }

    public function test_leave_is_visible_in_both_rosters(): void
    {
        LeaveRequest::factory()->approved()->create(['user_id' => $this->employee->id, 'starts_at' => '2026-12-15 00:00', 'ends_at' => '2026-12-17 00:00', 'type' => 'bijzonder']);

        $this->actingAs($this->manager)->get(route('manager.schedule.index'))->assertOk()->assertSee('Verlof');
        $this->actingAs($this->employee)->get(route('employee.schedule'))->assertOk()->assertSee('Bijzonder verlof');
        $this->actingAs($this->employee)->get(route('employee.leave.index'))->assertOk()->assertSee('Bijzonder verlof');
        $this->actingAs($this->employee)->get(route('employee.leave.create'))->assertOk();
        $this->actingAs($this->manager)->get(route('manager.leave.index', ['status' => 'alle']))->assertOk()->assertSee($this->employee->name);
    }
}
