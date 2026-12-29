<x-guest-layout :title="$connect ? 'Connect Clerk' : 'Clerk Sign In'">
    <div class="space-y-4">
        <h1 class="text-2xl font-extrabold text-[#14243B]">{{ $connect ? 'Connect your existing ERP account' : 'Sign in with Clerk' }}</h1>
        <p class="text-sm text-[#667085]">
            @if($connect)
                Sign in with Clerk using your verified primary email, then confirm your existing ERP password. Your school, role and records stay unchanged.
            @else
                Only an explicitly connected Academics account can access the ERP. Existing password sign-in is still available.
            @endif
        </p>
        @if(session('success'))<div role="status" class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
        @if($connect && $linked)
            <div class="alert alert-success">Your Clerk identity is connected.</div>
            <form method="POST" action="{{ route('clerk.disconnect') }}" class="space-y-2">
                @csrf
                <label for="disconnect-password" class="ac-label">Confirm existing ERP password to disconnect</label>
                <input type="password" name="password" id="disconnect-password" required maxlength="1024" autocomplete="current-password" class="ac-input">
                <button type="submit" class="btn btn-outline-danger">Disconnect Clerk</button>
            </form>
        @else
            @if($connect && $revoked)<div class="alert alert-info">Reconnect the same previously linked Clerk account using your current ERP password.</div>@endif
            <div data-clerk-root data-key="{{ config('clerk.publishable_key') }}" data-csrf="{{ csrf_token() }}"
                data-endpoint="{{ $connect ? route('clerk.connect', [], false) : route('clerk.exchange', [], false) }}"
                data-mode="{{ $connect ? 'connect' : 'sign-in' }}">
                <p data-clerk-status role="status" class="text-sm">Loading secure sign-in…</p>
                <div data-clerk-mount></div>
                @if($connect)
                    <div data-clerk-password hidden class="mt-3">
                        <label for="clerk-local-password" class="ac-label">Existing ERP password</label>
                        <input type="password" id="clerk-local-password" class="ac-input" required maxlength="1024" autocomplete="current-password">
                    </div>
                @endif
                <button data-clerk-continue type="button" class="ac-submit mt-3" hidden>{{ $connect ? 'Connect this account' : 'Continue to Academics' }}</button>
                <button data-clerk-signout type="button" class="btn btn-outline-secondary mt-2" hidden>Sign out of Clerk / switch account</button>
            </div>
            @vite('resources/js/clerk.js')
        @endif
        <a href="{{ $connect ? route('dashboard') : route('login') }}" class="text-sm font-semibold">{{ $connect ? 'Back to ERP' : 'Use existing ERP password instead' }}</a>
    </div>
</x-guest-layout>
