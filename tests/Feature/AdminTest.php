<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_reach_account_management(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs(User::factory()->manager()->create())->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_admin_can_also_do_everything_a_manager_can(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['manager.schedule.index', 'manager.schedule.day', 'manager.employees.index', 'manager.leave.index', 'manager.locations.index', 'manager.outbox.create'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_admin_creates_and_promotes_accounts(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'name' => 'Nieuwe Planner', 'email' => 'planner@voorbeeld.nl', 'role' => 'manager',
        ])->assertRedirect(route('admin.accounts.index'));

        $planner = User::where('email', 'planner@voorbeeld.nl')->firstOrFail();
        $this->assertSame(Role::Manager, $planner->role);

        $this->actingAs($admin)->put(route('admin.accounts.update', $planner), [
            'name' => 'Nieuwe Planner', 'email' => 'planner@voorbeeld.nl', 'role' => 'admin', 'active' => 1,
        ])->assertRedirect();

        $this->assertTrue($planner->fresh()->isAdmin());
        $this->assertDatabaseHas('audit_logs', ['action' => 'role_changed']);
    }

    public function test_admin_cannot_change_own_role_and_last_admin_is_protected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.accounts.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'employee', 'active' => 1,
        ])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());

        // Andere admin degraderen mag, zolang er één overblijft.
        $other = User::factory()->admin()->create();
        $this->actingAs($admin)->put(route('admin.accounts.update', $other), [
            'name' => $other->name, 'email' => $other->email, 'role' => 'manager', 'active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->isAdmin());
    }

    public function test_deleting_an_account_needs_password_confirmation_and_typed_name(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['name' => 'Te Verwijderen']);
        $shift = Shift::factory()->create(['user_id' => $employee->id]);

        // Zonder recente wachtwoordbevestiging: eerst bevestigen.
        $this->actingAs($admin)->delete(route('admin.accounts.destroy', $employee), ['confirm_name' => 'Te Verwijderen'])
            ->assertRedirect(route('password.confirm'));

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('admin.accounts.destroy', $employee), ['confirm_name' => 'verkeerd'])
            ->assertSessionHasErrors('confirm_name');
        $this->assertModelExists($employee);

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('admin.accounts.destroy', $employee), ['confirm_name' => 'Te Verwijderen'])
            ->assertRedirect(route('admin.accounts.index'));

        $this->assertModelMissing($employee);
        $this->assertNull($shift->fresh()->user_id); // dienst wordt open dienst
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_deleted']);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('admin.accounts.destroy', $admin), ['confirm_name' => $admin->name])
            ->assertStatus(422);
        $this->assertModelExists($admin);
    }

    public function test_location_delete_is_admin_only_and_blocked_when_in_use(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $empty = Location::factory()->create();
        $used = Location::factory()->create();
        Shift::factory()->create(['location_id' => $used->id]);

        $this->actingAs($manager)->delete(route('admin.locations.destroy', $empty))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.locations.destroy', $used))->assertSessionHasErrors('location');
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete(route('admin.locations.destroy', $empty))->assertRedirect(route('manager.locations.index'));
        $this->assertModelMissing($empty);
    }
}
