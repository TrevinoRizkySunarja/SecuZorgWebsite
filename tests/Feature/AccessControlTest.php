<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Location;
use App\Models\Payslip;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/portaal', '/portaal/mijn-rooster', '/portaal/beheer/medewerkers', '/portaal/beheer/rooster'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_employee_gets_403_on_every_manager_page(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $shift = Shift::factory()->create();

        $this->actingAs($employee);

        $this->get(route('manager.employees.index'))->assertForbidden();
        $this->get(route('manager.employees.show', $other))->assertForbidden();
        $this->get(route('manager.employees.import'))->assertForbidden();
        $this->get(route('manager.schedule.index'))->assertForbidden();
        $this->get(route('manager.shifts.edit', $shift))->assertForbidden();
        $this->put(route('manager.shifts.update', $shift), [])->assertForbidden();
        $this->delete(route('manager.shifts.destroy', $shift))->assertForbidden();
        $this->post(route('manager.schedule.publish'))->assertForbidden();
        $this->get(route('manager.payslips.index'))->assertForbidden();
        $this->post(route('manager.payslips.store'))->assertForbidden();
        $this->get(route('manager.audit.index'))->assertForbidden();
        $this->patch(route('manager.employees.toggle', $other))->assertForbidden();

        $this->assertDatabaseHas('shifts', ['id' => $shift->id]);
        $this->assertTrue($other->fresh()->active);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $employee->id, 'action' => 'access_denied']);
    }

    public function test_manager_cannot_use_employee_only_pages(): void
    {
        $this->actingAs(User::factory()->manager()->create())
            ->get(route('employee.schedule'))->assertForbidden();
    }

    public function test_manager_cannot_edit_other_managers_via_employee_screens(): void
    {
        $manager = User::factory()->manager()->create();
        $otherManager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('manager.employees.edit', $otherManager))->assertNotFound();
        $this->actingAs($manager)->patch(route('manager.employees.toggle', $otherManager))->assertNotFound();
        $this->assertTrue($otherManager->fresh()->active);
    }

    public function test_role_cannot_be_escalated_via_mass_assignment(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->actingAs($manager)->put(route('manager.employees.update', $employee), [
            'name' => $employee->name,
            'email' => $employee->email,
            'role' => 'manager',
            'active' => 0,
        ])->assertRedirect();

        $this->assertTrue($employee->fresh()->isEmployee());
        $this->assertTrue($employee->fresh()->active);
    }

    /** Rookttest: alle pagina's renderen zonder fouten met realistische demo-data. */
    public function test_every_page_renders_with_demo_data(): void
    {
        Storage::fake('local'); // de seeder schrijft PDF's; niet in de echte storage-map
        $this->seed(DatabaseSeeder::class);

        $manager = User::where('email', 'leidinggevende@secuzorg.test')->firstOrFail();
        $employee = User::where('email', 'medewerker@secuzorg.test')->firstOrFail();

        $managerUrls = [
            route('dashboard'),
            route('profile.edit'),
            route('manager.employees.index'),
            route('manager.employees.index', ['sorteer' => 'uren', 'status' => 'alle', 'zoek' => 'van']),
            route('manager.employees.index', ['sorteer' => 'naam']),
            route('manager.employees.create'),
            route('manager.employees.show', $employee),
            route('manager.employees.edit', $employee),
            route('manager.employees.import'),
            route('manager.schedule.index'),
            route('manager.schedule.index', ['week' => now()->addWeek()->format('o-\WW')]),
            route('manager.schedule.index', ['week' => 'onzin']),
            route('manager.shifts.create'),
            route('manager.shifts.edit', Shift::first()),
            route('manager.locations.index'),
            route('manager.locations.edit', Location::first()),
            route('manager.payslips.index'),
            route('manager.payslips.create'),
            route('manager.messages.index'),
            route('manager.messages.show', ContactMessage::first()),
            route('manager.audit.index'),
            route('manager.audit.index', ['filter' => 'beveiliging']),
            route('manager.leave.index'),
            route('manager.schedule.day'),
            route('manager.schedule.day', ['datum' => now()->addDays(2)->format('Y-m-d')]),
            route('inbox.index'),
            route('manager.outbox.index'),
            route('manager.outbox.create'),
            route('manager.outbox.show', \App\Models\Message::where('sender_id', $manager->id)->firstOrFail()),
            route('inbox.show', \App\Models\Message::whereNotNull('parent_id')->where('sender_id', '!=', $manager->id)->firstOrFail()),
            route('manager.leave.index', ['status' => 'alle', 'soort' => 'vakantie']),
            route('manager.leave.show', \App\Models\LeaveRequest::pending()->firstOrFail()),
            route('manager.leave.show', \App\Models\LeaveRequest::approved()->firstOrFail()),
        ];

        foreach ($managerUrls as $url) {
            $this->actingAs($manager)->get($url)->assertOk();
        }

        foreach ([route('dashboard'), route('employee.schedule'), route('employee.schedule', ['week' => now()->subWeek()->format('o-\WW')]), route('employee.payslips'), route('profile.edit'), route('employee.leave.index'), route('employee.leave.create'), route('inbox.index'), route('inbox.show', $employee->receivedMessages()->firstOrFail())] as $url) {
            $this->actingAs($employee)->get($url)->assertOk();
        }

        foreach ([route('home'), route('services'), route('about'), route('careers'), route('contact'), route('privacy')] as $url) {
            $this->get($url)->assertOk();
        }

        $admin = User::where('email', 'admin@secuzorg.test')->firstOrFail();
        foreach ([route('admin.accounts.index'), route('admin.accounts.create'), route('admin.accounts.edit', $employee), route('admin.accounts.edit', $admin), route('manager.locations.edit', Location::first()), route('dashboard')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->assertGreaterThan(0, Payslip::count());
    }
}
