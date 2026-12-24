<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        $context = $request->session()->get('clerk_auth');
        $providerRevoked = true;
        if (is_array($context) && is_string($context['sid'] ?? null) && is_string($context['issuer'] ?? null)) {
            try {
                \App\Models\ClerkSessionGrant::whereKey($context['grant_id'] ?? 0)
                    ->where('clerk_identity_link_id', $context['identity_id'] ?? 0)
                    ->where('session_key', \App\Models\ClerkSessionGrant::keyFor($context['issuer'], $context['sid']))
                    ->update(['revoked_at' => now()]);
                $providerRevoked = app(\App\Services\ClerkAuthentication::class)->revoke($context['sid']);
            } catch (\Throwable) {
                $providerRevoked = false;
            }
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with($providerRevoked ? 'success' : 'error',
            $providerRevoked ? __('You have been logged out.') : __('ERP signed out; Clerk sign-out was not confirmed. Sign out of Clerk before trying again.'));
    }
}
