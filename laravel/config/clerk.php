<?php

return [
    // Additive, disabled by default. Existing Laravel accounts and roles remain authoritative.
    'enabled' => env('CLERK_ENABLED', false),
    'publishable_key' => env('CLERK_PUBLISHABLE_KEY'),
    'secret_key' => env('CLERK_SECRET_KEY'),
    'issuer' => env('CLERK_ISSUER'),
    'authorized_origin' => env('CLERK_AUTHORIZED_ORIGIN'),
    'jwt_key' => env('CLERK_JWT_KEY'),
    'require_staff_mfa' => env('CLERK_REQUIRE_STAFF_MFA', true),
];
