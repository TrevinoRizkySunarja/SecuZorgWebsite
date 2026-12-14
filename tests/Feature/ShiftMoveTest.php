<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftMoveTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $employee;

    private Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 10:00');
        $this->manager = User::factory()->manager()->create();
        $this->employee = User::factory()->create(['name' => 'Sanne de Vries']);
        $this->shift = Shift::factory()->create([
            'user_id' => $this->employee->id,
            'location_id' => Location::factory(),
            'starts_at' => '2026-12-16 07:00',
            'ends_at' => '2026-12-16 15:00',
            'break_minutes' => 30,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function move(array $data, ?User $as = null, ?Shift $shift = null)
    {
        $shift ??= $this->shift->fresh();

        return $this->actingAs($as ?? $this->manager)->patchJson(route('manager.shifts.move', $shift), array_merge([
            'starts_at' => $shift->starts_at->format('Y-m-d H:i'),
            'ends_at' => $shift->ends_at->format('Y-m-d H:i'),
            'user_id' => $shift->user_id,
            'version' => (string) $shift->updated_at->getTimestamp(),
        ], $data));
    }

    public function test_move_half_an_hour_later(): void
    {
        $this->move(['starts_at' => '2026-12-16 07:30', 'ends_at' => '2026-12-16 15:30'])
            ->assertOk()
            ->assertJsonPath('shift.time', '07:30 – 15:30')
            ->assertJsonPath('undo.starts_at', '2026-12-16 07:00');

        $this->assertSame('2026-12-16 07:30', $this->shift->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'shift_moved']);
    }

    public function test_extend_and_shorten_by_half_hour(): void
    {
        $this->move(['ends_at' => '2026-12-16 15:30'])->assertOk()->assertJsonPath('shift.hours', '8');
        $this->move(['starts_at' => '2026-12-16 08:00'])->assertOk()->assertJsonPath('shift.time', '08:00 – 15:30');
    }

    public function test_move_to_other_day_and_other_employee_and_unassign(): void
    {
        $colleague = User::factory()->create();

        $this->move(['starts_at' => '2026-12-23 07:00', 'ends_at' => '2026-12-23 15:00'])->assertOk(); // week verder
        $this->move(['user_id' => $colleague->id])->assertOk()->assertJsonPath('shift.user_id', $colleague->id);
        $this->move(['user_id' => null])->assertOk()->assertJsonPath('shift.user_id', null);

        $this->assertNull($this->shift->fresh()->user_id);
    }

    public function test_times_off_the_half_hour_grid_are_refused(): void
    {
        $this->move(['starts_at' => '2026-12-16 07:15'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'half uur'));
        $this->assertSame('07:00', $this->shift->fresh()->starts_at->format('H:i'));
    }

    public function test_overlap_leave_and_inactive_are_refused(): void
    {
        $colleague = User::factory()->create();
        Shift::factory()->create(['user_id' => $colleague->id, 'location_id' => $this->shift->location_id, 'starts_at' => '2026-12-16 12:00', 'ends_at' => '2026-12-16 20:00']);
        $this->move(['user_id' => $colleague->id])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'al ingeroosterd'));

        $onLeave = User::factory()->create();
        LeaveRequest::factory()->approved()->create(['user_id' => $onLeave->id, 'starts_at' => '2026-12-16 00:00', 'ends_at' => '2026-12-17 00:00']);
        $this->move(['user_id' => $onLeave->id])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'verlof'));

        $inactive = User::factory()->inactive()->create();
        $this->move(['user_id' => $inactive->id])->assertStatus(422);

        $manager2 = User::factory()->manager()->create();
        $this->move(['user_id' => $manager2->id])->assertStatus(422);

        $this->move(['ends_at' => '2026-12-17 00:00'])->assertStatus(422); // > 16 uur
        $this->assertSame($this->employee->id, $this->shift->fresh()->user_id);
    }

    public function test_shortening_below_break_reduces_break_and_undo_restores_it(): void
    {
        $response = $this->move(['starts_at' => '2026-12-16 07:00', 'ends_at' => '2026-12-16 07:30'])->assertOk();
        $this->assertSame(15, $this->shift->fresh()->break_minutes);

        $undo = $response->json('undo');
        $this->move(['starts_at' => $undo['starts_at'], 'ends_at' => $undo['ends_at'], 'user_id' => $undo['user_id'], 'break_minutes' => $undo['break_minutes']])->assertOk();
        $this->assertSame(30, $this->shift->fresh()->break_minutes);
        $this->assertSame('15:00', $this->shift->fresh()->ends_at->format('H:i'));
    }

    public function test_stale_version_gives_conflict(): void
    {
        $this->move(['version' => '12345', 'starts_at' => '2026-12-16 08:00', 'ends_at' => '2026-12-16 16:00'])
            ->assertStatus(409)
            ->assertJsonPath('shift.starts_at', '2026-12-16 07:00');
    }

    public function test_employees_cannot_move_shifts(): void
    {
        $this->move(['starts_at' => '2026-12-16 08:00', 'ends_at' => '2026-12-16 16:00'], $this->employee)->assertForbidden();
        $this->assertSame('07:00', $this->shift->fresh()->starts_at->format('H:i'));
    }

    public function test_day_timeline_renders_shift_bars(): void
    {
        $this->actingAs($this->manager)->get(route('manager.schedule.day', ['datum' => '2026-12-16']))
            ->assertOk()
            ->assertSee('data-roster="timeline"', false)
            ->assertSee('data-shift-id="'.$this->shift->id.'"', false)
            ->assertSee('Sanne de Vries');

        $this->actingAs($this->manager)->get(route('manager.schedule.day', ['datum' => 'onzin']))->assertOk();
        $this->actingAs($this->manager)->get(route('manager.schedule.day', ['datum' => '2026-02-31']))->assertOk();
        $this->actingAs($this->manager)->get(route('manager.shifts.create', ['datum' => 'onzin']))->assertOk();
    }

    public function test_shift_form_requires_half_hour_times(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), [
            'location_id' => $this->shift->location_id, 'date' => '2026-12-18',
            'start_time' => '07:10', 'end_time' => '15:00', 'break_minutes' => 30,
        ])->assertSessionHasErrors('start_time');
    }
}
