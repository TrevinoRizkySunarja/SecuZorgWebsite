<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Beveiligingsheaders (OWASP A02/A05 security misconfiguration, A03 XSS-verdediging in de diepte).
 * Strikte Content-Security-Policy met nonce: geen inline scripts of eval mogelijk.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $devServer = $this->viteDevServer();

        $scriptSrc = ["'self'", "'nonce-{$nonce}'"];
        $styleSrc = ["'self'", "'nonce-{$nonce}'"];
        $connectSrc = ["'self'"];
        $fontSrc = ["'self'"];
        $imgSrc = ["'self'", 'data:'];

        if ($devServer) {
            $scriptSrc[] = $devServer;
            $styleSrc[] = $devServer;
            $fontSrc[] = $devServer;
            $imgSrc[] = $devServer;
            $connectSrc[] = $devServer;
            $connectSrc[] = preg_replace('#^http#', 'ws', $devServer);
        }

        $csp = implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $scriptSrc),
            'style-src '.implode(' ', $styleSrc),
            'img-src '.implode(' ', $imgSrc),
            'font-src '.implode(' ', $fontSrc),
            'connect-src '.implode(' ', $connectSrc),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            app()->isProduction() ? 'upgrade-insecure-requests' : null,
        ]);

        $headers = $response->headers;
        $headers->set('Content-Security-Policy', rtrim($csp, '; '));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Ingelogde pagina's bevatten persoonsgegevens: nooit laten cachen door browser of proxy.
        if ($request->user()) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        return $response;
    }

    /** In lokale ontwikkeling (npm run dev) staat de Vite-server in public/hot. */
    private function viteDevServer(): ?string
    {
        if (app()->isProduction() || ! is_file(public_path('hot'))) {
            return null;
        }

        $url = trim((string) file_get_contents(public_path('hot')));

        return preg_match('#^https?://[^\s;\'"]+$#', $url) ? $url : null;
    }
}
