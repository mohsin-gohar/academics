<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, ClerkIdentityLink, ClerkSessionGrant, School, User};
use App\Services\ClerkAuthentication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash};
use Illuminate\Support\Carbon;
use RuntimeException;

class ClerkAuthenticationController extends Controller
{
    public function page(ClerkAuthentication $clerk)
    {
        abort_unless($clerk->configured(), 503);
        return view('auth.clerk', ['connect' => false, 'linked' => false, 'revoked' => false]);
    }

    public function connectPage(Request $request, ClerkAuthentication $clerk)
    {
        abort_unless($clerk->configured(), 503);
        abort_if($request->session()->has('clerk_auth'), 403, 'Sign in using your existing ERP password to manage the connection.');
        $link = ClerkIdentityLink::where('user_id', $request->user()->id)->first();
        return view('auth.clerk', ['connect' => true, 'linked' => $link && ! $link->revoked_at, 'revoked' => $link && $link->revoked_at]);
    }

    public function exchange(Request $request, ClerkAuthentication $clerk)
    {
        abort_unless($clerk->configured(), 503);
        abort_if(Auth::check(), 409);
        try {
            $claims = $clerk->verify($request);
            $identity = ClerkIdentityLink::where('identity_key', ClerkIdentityLink::keyFor($claims['issuer'], $claims['subject']))
                ->whereNull('revoked_at')->firstOrFail();
            $this->assertIdentity($identity, $claims);
            $before = User::findOrFail($identity->user_id);
            $this->assertEligible($before);
            $clerk->requireFactor($before, $claims);
            $clerk->requireVerifiedEmail($claims['subject'], $before->email);
            $expires = $clerk->sessionExpiry($claims['sid'], $claims['subject']);
            [$user, $grant] = DB::transaction(function () use ($before, $identity, $claims, $expires, $clerk) {
                $user = $this->lockUser($before);
                $locked = ClerkIdentityLink::whereKey($identity->id)->where('user_id', $user->id)->whereNull('revoked_at')->lockForUpdate()->firstOrFail();
                $this->assertIdentity($locked, $claims);
                $clerk->requireFactor($user, $claims);
                $sessionKey = ClerkSessionGrant::keyFor($claims['issuer'], $claims['sid']);
                if (ClerkSessionGrant::where('session_key', $sessionKey)->exists()) {
                    throw new RuntimeException('This provider session has already been used.');
                }
                $grant = ClerkSessionGrant::create(['clerk_identity_link_id' => $locked->id,
                    'session_key' => $sessionKey, 'expires_at' => Carbon::createFromTimestamp($expires)]);
                $this->audit($user, $locked, 'clerk.signed_in');
                return [$user, $grant];
            });
        } catch (\Throwable) {
            // Do not flash or log provider tokens, identity details or exceptions.
            return response()->json(['message' => 'Clerk sign-in could not be verified. Use a freshly signed-in, linked account or your existing ERP login.'], 401);
        }
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->put(['auth_version' => (string) $user->session_version, 'user_role' => $user->role,
            'school_id' => $user->school_id, 'clerk_auth' => ['grant_id' => $grant->id, 'identity_id' => $identity->id,
                'sid' => $claims['sid'], 'issuer' => $claims['issuer'], 'subject' => $claims['subject'],
                'school_id' => $user->school_id, 'role' => $user->role]]);
        return response()->json(['redirect' => route('dashboard', [], false)]);
    }

    public function connect(Request $request, ClerkAuthentication $clerk)
    {
        abort_unless($clerk->configured(), 503);
        abort_if($request->session()->has('clerk_auth'), 403);
        $password = $request->validate(['password' => 'required|string|max:1024'])['password'];
        $before = $request->user();
        // Existing account password plus Clerk verified identity: email is
        // an additional check, never an independent account-linking authority.
        if (! Hash::check($password, $before->password)) {
            return response()->json(['message' => 'Existing ERP password is incorrect.'], 422);
        }
        try {
            $this->assertEligible($before);
            $claims = $clerk->verify($request);
            $clerk->requireFactor($before, $claims);
            $clerk->requireVerifiedEmail($claims['subject'], $before->email);
            $expiry = $clerk->sessionExpiry($claims['sid'], $claims['subject']);
            DB::transaction(function () use ($before, $claims, $clerk, $password, $expiry) {
                $user = $this->lockUser($before);
                if (! Hash::check($password, $user->password)) {
                    throw new RuntimeException('Account credentials changed.');
                }
                $clerk->requireFactor($user, $claims);
                $identity = ClerkIdentityLink::where('user_id', $user->id)->lockForUpdate()->first();
                $key = ClerkIdentityLink::keyFor($claims['issuer'], $claims['subject']);
                if ($identity) {
                    // An account's identity cannot be repointed to a different
                    // subject even after disconnect. Reviewed migration is required.
                    $this->assertIdentity($identity, $claims);
                    if ($identity->revoked_at) {
                        $identity->update(['revoked_at' => null]);
                        $this->audit($user, $identity, 'clerk.reconnected');
                    }
                } else {
                    $identity = ClerkIdentityLink::create(['user_id' => $user->id, 'issuer' => $claims['issuer'],
                        'subject' => $claims['subject'], 'identity_key' => $key]);
                    $this->audit($user, $identity, 'clerk.connected');
                }
                // Consume this provider session for account-linking only. It
                // cannot also be used to exchange a new Laravel login.
                $sessionKey = ClerkSessionGrant::keyFor($claims['issuer'], $claims['sid']);
                $prior = ClerkSessionGrant::where('session_key', $sessionKey)->first();
                if ($prior) {
                    if ($prior->clerk_identity_link_id !== $identity->id) {
                        throw new RuntimeException('Provider session already used.');
                    }
                    $prior->update(['revoked_at' => now()]);
                } else {
                    ClerkSessionGrant::create(['clerk_identity_link_id' => $identity->id, 'session_key' => $sessionKey,
                        'expires_at' => Carbon::createFromTimestamp($expiry), 'revoked_at' => now()]);
                }
            });
        } catch (\Throwable) {
            return response()->json(['message' => 'Could not connect this Clerk identity to your existing ERP account. No new account or role was created.'], 422);
        }
        return response()->json(['message' => 'Clerk connected. Sign out of Clerk and ERP, then use a fresh Clerk sign-in.']);
    }

    public function disconnect(Request $request, ClerkAuthentication $clerk)
    {
        abort_unless($clerk->configured(), 503);
        abort_if($request->session()->has('clerk_auth'), 403);
        $password = $request->validate(['password' => 'required|string|max:1024'])['password'];
        $before = $request->user();
        if (! Hash::check($password, $before->password)) {
            return back()->withErrors(['password' => 'Existing ERP password is incorrect.']);
        }
        try {
            DB::transaction(function () use ($before, $password) {
                $user = $this->lockUser($before);
                if (! Hash::check($password, $user->password)) {
                    throw new RuntimeException('Account credentials changed.');
                }
                $identity = ClerkIdentityLink::where('user_id', $user->id)->lockForUpdate()->first();
                if ($identity && ! $identity->revoked_at) {
                    $identity->update(['revoked_at' => now()]);
                    ClerkSessionGrant::where('clerk_identity_link_id', $identity->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                    $this->audit($user, $identity, 'clerk.disconnected');
                }
            });
        } catch (\Throwable) {
            return back()->withErrors(['clerk' => 'Connection could not be revoked safely.']);
        }
        return back()->with('success', 'Clerk connection revoked. Your existing ERP password remains available.');
    }

    private function assertIdentity(ClerkIdentityLink $link, array $claims): void
    {
        if ($link->issuer !== $claims['issuer'] || $link->subject !== $claims['subject']) {
            throw new RuntimeException('Identity is not linked.');
        }
    }

    private function assertEligible(User $user): void
    {
        if (! $user->is_active || ! $user->hasAnyRole(User::ROLES)
            || (! $user->isSuperAdmin() && ! $user->school?->isAccessible())) {
            throw new RuntimeException('Account is not eligible.');
        }
    }

    private function lockUser(User $before): User
    {
        if ($before->school_id) {
            School::whereKey($before->school_id)->lockForUpdate()->firstOrFail();
        }
        $user = User::whereKey($before->id)->lockForUpdate()->firstOrFail();
        $this->assertEligible($user);
        if ($user->school_id !== $before->school_id || $user->role !== $before->role
            || $user->email !== $before->email || $user->session_version !== $before->session_version) {
            throw new RuntimeException('Account changed during authentication.');
        }
        return $user;
    }

    private function audit(User $user, ClerkIdentityLink $link, string $action): void
    {
        ActivityLog::create(['user_id' => $user->id, 'action' => $action, 'entity_type' => 'clerk_identity_link',
            'entity_id' => $link->id, 'description' => 'Clerk connection lifecycle updated.']);
    }
}
