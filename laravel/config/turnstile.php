<?php

return [
    'enabled' => env('TURNSTILE_ENABLED', false),
    'site_key' => env('TURNSTILE_SITE_KEY', ''),
    'secret' => env('TURNSTILE_SECRET', ''),
    'hostname' => env('TURNSTILE_HOSTNAME', ''),
];
