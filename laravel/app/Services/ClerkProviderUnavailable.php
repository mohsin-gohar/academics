<?php

namespace App\Services;

use RuntimeException;

/** The provider could not verify a session now; this is not proof of revocation. */
final class ClerkProviderUnavailable extends RuntimeException
{
    public function __construct(public readonly int $retryAfter = 10)
    {
        parent::__construct('Clerk session verification is temporarily unavailable.');
    }
}
