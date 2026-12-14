<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rolcontrole op de server (OWASP A01). Gebruik: ->middleware('role:manager').
 * 'manager' laat ook admins toe (admin = leidinggevende + accountbeheer). Standaard dicht: anders 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = $user && collect($roles)->contains(fn (string $role) => $user->hasRole($role));

        if (! $allowed) {
            if ($user) {
                Audit::log('access_denied', 'Geen toegang tot '.$request->path());
            }

            abort(403);
        }

        return $next($request);
    }
}
