<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClerkIdentityLink extends Model
{
    protected $fillable = ['user_id', 'issuer', 'subject', 'identity_key', 'revoked_at'];
    protected $casts = ['revoked_at' => 'datetime'];

    public static function keyFor(string $issuer, string $subject): string
    {
        return hash('sha256', $issuer."\0".$subject);
    }
}
