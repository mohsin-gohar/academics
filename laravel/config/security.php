<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | Inline scripts carry a per-request nonce and inline styles keep a
    | documented 'unsafe-inline' exception for style attributes, so the policy
    | ships enforcing by default. Set CSP_ENFORCE=false to fall back to
    | report-only mode while debugging a violation report.
    |
    */

    'csp_enforce' => (bool) env('CSP_ENFORCE', true),

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Empty by default: forwarded headers are NEVER trusted unless this
    | deployment actually sits behind the listed proxies. Accepts a comma
    | separated list of IPs or CIDR ranges, or the keyword "cloudflare" to
    | trust Cloudflare's published network ranges. Never set this on a host
    | that is directly reachable by clients: a trusted X-Forwarded-For from
    | an untrusted client spoofs every IP-based control (login throttle,
    | rate limits, audit logs).
    |
    */

    'trusted_proxies' => (static function (): array {
        $raw = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        // Resolve the documented "cloudflare" keyword to Cloudflare's
        // published network ranges (https://www.cloudflare.com/ips/). These
        // are the ranges Cloudflare itself documents for origin servers.
        $resolved = [];
        foreach ($raw as $entry) {
            if (strcasecmp($entry, 'cloudflare') === 0) {
                $resolved = array_merge($resolved, [
                    // IPv4
                    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22',
                    '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
                    '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22',
                    '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
                    '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
                    // IPv6
                    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32',
                    '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29',
                    '2c0f:f248::/32',
                ]);
                continue;
            }

            $resolved[] = $entry;
        }

        return array_values(array_unique($resolved));
    })(),

    /*
    |--------------------------------------------------------------------------
    | Malware Scanning (uploads)
    |--------------------------------------------------------------------------
    |
    | Optional ClamAV (clamd) INSTREAM scanning for user uploads.
    |
    | enabled=false : uploads proceed without scanning (nothing is ever
    |                 claimed to be scanned).
    | required=false: if the scanner is unreachable, uploads still proceed and
    |                 the failure is logged.
    | required=true : if the scanner is unreachable, the upload is REJECTED
    |                 (fail safe). Use on deployments where a scanner is
    |                 mandatory.
    |
    */

    'malware_scan' => [
        'enabled' => (bool) env('MALWARE_SCAN_ENABLED', false),
        'required' => (bool) env('MALWARE_SCAN_REQUIRED', false),
        'driver' => env('MALWARE_SCAN_DRIVER', 'clamav'),
        'host' => env('CLAMAV_HOST', '127.0.0.1'),
        'port' => (int) env('CLAMAV_PORT', 3310),
        'timeout_seconds' => (float) env('CLAMAV_TIMEOUT', 10.0),
        'max_chunk_bytes' => (int) env('CLAMAV_CHUNK', 1024 * 1024),
    ],
];

