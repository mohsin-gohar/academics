<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as FrameworkTrustProxies;

/**
 * TrustProxies configured from config/security.php at request time.
 *
 * The framework's default middleware only supports a static list set at
 * bootstrap (before config is loaded), so the deployment-specific proxy list
 * is resolved lazily from the config repository instead. With
 * TRUSTED_PROXIES unset (the default) no forwarded header is ever trusted.
 */
class TrustProxies extends FrameworkTrustProxies
{
    protected function proxies(): array|string|null
    {
        $proxies = config('security.trusted_proxies');

        return is_array($proxies) && $proxies === [] ? null : $proxies;
    }
}
