<?php

namespace App\Providers;

use App\Models\Payslip;
use App\Models\User;
use App\Policies\PayslipPolicy;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('nl');

        // Ontwikkeling: fouten zoals lazy loading en stille mass-assignment direct zichtbaar maken.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Productie: altijd HTTPS-links (OWASP A02).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $this->configurePasswords();
        $this->configureRateLimits();
        $this->configureAuditEvents();

        Gate::policy(Payslip::class, PayslipPolicy::class);
        Gate::policy(\App\Models\LeaveRequest::class, \App\Policies\LeaveRequestPolicy::class);
        Gate::policy(\App\Models\Message::class, \App\Policies\MessagePolicy::class);

        ResetPassword::toMailUsing(function (User $user, string $token) {
            $url = url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

            return (new MailMessage)
                ->subject('Stel je wachtwoord in – SecuZorg portaal')
                ->greeting('Hallo '.$user->firstName().',')
                ->line('Via onderstaande knop stel je (opnieuw) je wachtwoord in voor het SecuZorg medewerkersportaal.')
                ->action('Wachtwoord instellen', $url)
                ->line('Deze link is '.config('auth.passwords.users.expire').' minuten geldig.')
                ->line('Heb je dit niet aangevraagd? Dan hoef je niets te doen.')
                ->salutation('Met vriendelijke groet, SecuZorg Group');
        });
    }

    /** OWASP A07: sterke wachtwoorden en controle op gelekte wachtwoorden (Have I Been Pwned, k-anonymity). */
    private function configurePasswords(): void
    {
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers()->symbols()->max(128);

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /** OWASP A04/A07: misbruik en brute force afremmen. */
    private function configureRateLimits(): void
    {
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(2)->by('contact-min:'.$request->ip()),
            Limit::perHour(5)->by('contact-hour:'.$request->ip()),
        ]);

        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(30)->by('upload:'.($request->user()?->id ?: $request->ip())));

        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute(30)->by('download:'.($request->user()?->id ?: $request->ip())));

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by('reset:'.$request->ip()));
    }

    /** OWASP A09: inloggen, mislukte pogingen en blokkades vastleggen. */
    private function configureAuditEvents(): void
    {
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                Audit::log('login', 'Ingelogd', $event->user, $event->user->id);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            $email = (string) ($event->credentials['email'] ?? '');
            Audit::log('login_failed', 'Mislukte inlogpoging voor '.mb_substr($email, 0, 120), null, $event->user?->getAuthIdentifier());
        });

        Event::listen(Lockout::class, function (Lockout $event) {
            Audit::log('lockout', 'Te veel inlogpogingen voor '.mb_substr((string) $event->request->input('email'), 0, 120));
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                Audit::log('logout', 'Uitgelogd', null, $event->user->getAuthIdentifier());
            }
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            Audit::log('password_reset', 'Wachtwoord opnieuw ingesteld via e-maillink', null, $event->user->getAuthIdentifier());
        });
    }
}
