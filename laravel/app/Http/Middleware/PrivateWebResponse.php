<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hostinger/Cloudflare edge safety: dynamic Laravel web responses can contain session data. */
class PrivateWebResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        // Vite/static assets are served by the web server, not this middleware.
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->setVary(['Cookie', 'Authorization'], false);
        return $response;
    }
}
