<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClerkSessionGrant extends Model
{
    protected $fillable = ['clerk_identity_link_id', 'session_key', 'expires_at', 'revoked_at'];
    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime'];

    public static function keyFor(string $issuer, string $sessionId): string
    {
        return hash('sha256', $issuer."\0".$sessionId);
    }
}
