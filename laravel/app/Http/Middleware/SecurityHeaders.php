<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline hardening headers for every web response.
 *
 * The Content Security Policy enforces by default (config/security.php):
 * inline scripts require the per-request nonce emitted here (use
 * \App\Support\Csp::nonce() in Blade); inline style attributes keep a
 * documented 'unsafe-inline' exception under style-src because the Tailwind
 * CDN runtime and helper classes write style attributes. Set CSP_ENFORCE=false
 * to fall back to report-only mode while debugging a violation report.
 */
class SecurityHeaders
{
    private const SCRIPT_SOURCES = "'self' https://cdn.jsdelivr.net https://cdn.tailwindcss.com";

    private const STYLE_SOURCES = "'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com";

    public function handle(Request $request, Closure $next): Response
    {
        // Per-request nonce for inline scripts. Generated BEFORE the response
        // is built so Blade views can read it via \App\Support\Csp::nonce().
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        $cspHeader = config('security.csp_enforce')
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';
        $response->headers->set($cspHeader, $this->csp($nonce));

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function csp(string $nonce): string
    {
        return "default-src 'self'; "
            . "script-src " . self::SCRIPT_SOURCES . " 'nonce-" . $nonce . "'; "
            . "style-src " . self::STYLE_SOURCES . "; "
            . "font-src 'self' data: https://cdnjs.cloudflare.com https://fonts.gstatic.com; "
            . "img-src 'self' data: https: blob:; "
            . "connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
    }
}
