<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG = 'Sterk-Wachtwoord-42!';

    public function test_login_screen_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welkom terug');
    }

    public function test_employee_can_log_in_and_lands_on_dashboard(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'login']);
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'fout'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_user_with_open_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->forceFill(['active' => false])->save();

        $this->get('/portaal')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_brute_force_is_locked_out_after_five_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $user->email, 'password' => 'fout-'.$i]);
        }

        // Zelfs het juiste wachtwoord werkt nu tijdelijk niet.
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'lockout']);
    }

    public function test_public_registration_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.nl', 'password' => self::STRONG, 'password_confirmation' => self::STRONG])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_forgot_password_gives_same_answer_for_unknown_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post(route('password.email'), ['email' => $user->email]);
        $unknown = $this->post(route('password.email'), ['email' => 'bestaat-niet@voorbeeld.nl']);

        $known->assertSessionHas('status');
        $unknown->assertSessionHas('status');
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        $unknown->assertSessionHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_token_and_weak_passwords_are_refused(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->get(route('password.reset', $notification->token))->assertOk();

            $this->post(route('password.store'), [
                'token' => $notification->token, 'email' => $user->email,
                'password' => 'password123', 'password_confirmation' => 'password123',
            ])->assertSessionHasErrors('password');

            $this->post(route('password.store'), [
                'token' => $notification->token, 'email' => $user->email,
                'password' => self::STRONG, 'password_confirmation' => self::STRONG,
            ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check(self::STRONG, $user->fresh()->password));
    }

    public function test_password_can_be_changed_from_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))->put(route('password.update'), [
            'current_password' => 'password',
            'password' => self::STRONG,
            'password_confirmation' => self::STRONG,
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check(self::STRONG, $user->fresh()->password));
        $this->assertTrue(AuditLog::where('action', 'password_changed')->exists());
    }

    public function test_wrong_current_password_blocks_password_change(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))->put(route('password.update'), [
            'current_password' => 'niet-goed',
            'password' => self::STRONG,
            'password_confirmation' => self::STRONG,
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }
}
