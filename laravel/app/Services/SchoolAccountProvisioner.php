<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolAccountProvisioner
{
    // No temporary password is exposed or sent. The account holder chooses a
    // password through the existing expiring, email-based reset flow.
    public static function create(int $school, string $name, string $email, string $role): User
    {
        abort_unless(in_array($role, User::TENANT_SCOPED_ROLES, true), 403);
        // The demo has no delivery transport: never create an unreachable
        // account whose sole password setup mechanism is disabled.
        if (config('app.academics_demo') === true) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'New email-based accounts are unavailable in this demo until email delivery is configured. Existing accounts can sign in.',
            ]);
        }
        return User::create(['school_id'=>$school,'full_name'=>$name,'email'=>Str::lower($email),
            'role'=>$role,'password'=>Hash::make(Str::random(64)), 'is_active'=>true,
            'session_version'=>Str::random(20)]);
    }
}
