<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use App\Support\Week;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private User $employee;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = User::factory()->manager()->create();
        $this->employee = User::factory()->create(['name' => 'Sanne de Vries']);
        $this->location = Location::factory()->create(['name' => 'Spoedeisende Hulp']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'user_id' => $this->employee->id,
            'location_id' => $this->location->id,
            'date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '07:00',
            'end_time' => '15:00',
            'break_minutes' => 30,
            'post' => 'Receptie',
        ], $overrides);
    }

    public function test_manager_can_create_a_draft_shift(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect();

        $shift = Shift::sole();
        $this->assertNull($shift->published_at);
        $this->assertSame(450, $shift->netMinutes());
    }

    public function test_night_shift_ends_the_next_day(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload(['start_time' => '23:00', 'end_time' => '07:00']))
            ->assertSessionHasNoErrors();

        $shift = Shift::sole();
        $this->assertTrue($shift->crossesMidnight());
        $this->assertSame(8 * 60, (int) $shift->starts_at->diffInMinutes($shift->ends_at));
    }

    public function test_double_booking_is_refused(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload());

        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload(['start_time' => '14:00', 'end_time' => '20:00']))
            ->assertSessionHasErrors('user_id');

        $this->assertSame(1, Shift::count());
    }

    public function test_back_to_back_shifts_are_allowed(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload());
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload(['start_time' => '15:00', 'end_time' => '19:00', 'break_minutes' => 0]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Shift::count());
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload([
            'location_id' => 99999, 'start_time' => '25:99', 'break_minutes' => -5,
        ]))->assertSessionHasErrors(['location_id', 'start_time', 'break_minutes']);

        $inactive = User::factory()->inactive()->create();
        $this->actingAs($this->manager)->post(route('manager.shifts.store'), $this->payload(['user_id' => $inactive->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, Shift::count());
    }

    public function test_employee_only_sees_own_published_shifts(): void
    {
        $date = now()->startOfWeek()->addDays(2);
        Shift::factory()->published()->create(['user_id' => $this->employee->id, 'location_id' => $this->location->id, 'starts_at' => $date->copy()->setTime(7, 0), 'ends_at' => $date->copy()->setTime(15, 0), 'post' => 'ZICHTBAAR']);
        Shift::factory()->create(['user_id' => $this->employee->id, 'location_id' => $this->location->id, 'starts_at' => $date->copy()->setTime(16, 0), 'ends_at' => $date->copy()->setTime(20, 0), 'post' => 'CONCEPT']);
        Shift::factory()->published()->create(['location_id' => $this->location->id, 'starts_at' => $date->copy()->setTime(8, 0), 'ends_at' => $date->copy()->setTime(12, 0), 'post' => 'COLLEGA']);

        $this->actingAs($this->employee)->get(route('employee.schedule'))
            ->assertOk()
            ->assertSee('ZICHTBAAR')
            ->assertDontSee('CONCEPT')
            ->assertDontSee('COLLEGA');
    }

    public function test_publishing_a_week_makes_drafts_visible(): void
    {
        $week = Week::current()->next();
        Shift::factory()->count(3)->create(['location_id' => $this->location->id, 'starts_at' => $week->start->setTime(9, 0), 'ends_at' => $week->start->setTime(17, 0)]);

        $this->actingAs($this->manager)->post(route('manager.schedule.publish'), ['week' => $week->key()])->assertRedirect();

        $this->assertSame(0, Shift::whereNull('published_at')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'schedule_published']);
    }

    public function test_copy_previous_week_creates_drafts_without_overlap(): void
    {
        $week = Week::current()->next();
        $prev = $week->previous();

        Shift::factory()->published()->create(['user_id' => $this->employee->id, 'location_id' => $this->location->id, 'starts_at' => $prev->start->setTime(7, 0), 'ends_at' => $prev->start->setTime(15, 0)]);

        $this->actingAs($this->manager)->post(route('manager.schedule.copy'), ['week' => $week->key()]);
        $this->actingAs($this->manager)->post(route('manager.schedule.copy'), ['week' => $week->key()]); // tweede keer: overlap → overgeslagen

        $copies = Shift::between($week->start, $week->end())->get();
        $this->assertCount(1, $copies);
        $this->assertNull($copies->first()->published_at);
    }

    public function test_deactivating_employee_opens_their_future_shifts(): void
    {
        $shift = Shift::factory()->create(['user_id' => $this->employee->id, 'location_id' => $this->location->id]);

        $this->actingAs($this->manager)->patch(route('manager.employees.toggle', $this->employee))->assertRedirect();

        $this->assertFalse($this->employee->fresh()->active);
        $this->assertNull($shift->fresh()->user_id);
    }

    public function test_employee_list_sorts_on_current_roster(): void
    {
        $now = User::factory()->create(['name' => 'Zara Nu']);
        $later = User::factory()->create(['name' => 'Anna Later']);
        $nothing = User::factory()->create(['name' => 'Bram Niets']);

        Shift::factory()->create(['user_id' => $now->id, 'location_id' => $this->location->id, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(3)]);
        Shift::factory()->create(['user_id' => $later->id, 'location_id' => $this->location->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(8)]);

        $this->actingAs($this->manager)->get(route('manager.employees.index', ['sorteer' => 'rooster']))
            ->assertOk()
            ->assertSeeInOrder(['Zara Nu', 'Anna Later', 'Bram Niets']);

        $this->actingAs($this->manager)->get(route('manager.employees.index', ['sorteer' => 'naam']))
            ->assertSeeInOrder(['Anna Later', 'Bram Niets', 'Zara Nu']);
    }
}
