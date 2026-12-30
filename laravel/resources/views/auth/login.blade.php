<x-guest-layout title="Sign In">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf
        <div>
            <h1 class="text-2xl font-extrabold text-[#14243B]">Welcome back</h1>
            <p class="mt-1 text-sm text-[#667085]">Sign in to your school or platform workspace.</p>
        </div>

        @if (session('success'))<div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

        <div>
            <label for="email" class="ac-label">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@school.edu.pk" class="ac-input">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="ac-label !mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#315EAA] hover:underline">Forgot password?</a>
            </div>
            <div class="ac-pw">
                <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password" class="ac-input">
                <button type="button" class="ac-pw-toggle" data-pw-toggle="password" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-[#667085] cursor-pointer select-none">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300 text-[#315EAA]"> Keep me signed in
        </label>

        <x-turnstile action="login" />
        <button type="submit" class="ac-submit"><i class="fas fa-right-to-bracket"></i> Sign In</button>

        <p class="pt-4 text-center text-sm text-[#667085] border-t border-[#E5E8ED]">
            Launching a new school? <a href="{{ route('register') }}" class="font-semibold text-[#315EAA] hover:underline">Start your 30-day free trial</a>
        </p>
    </form>
    <div class="mt-4 p-3 rounded-lg border border-[#DDE5E9] text-center">
        <p class="text-xs text-[#667085] mb-1">Synthetic demo dashboards — visual previews only</p>
        <a href="{{ url('/qa-dashboard-preview/index.html') }}" class="font-semibold text-[#315EAA] hover:underline">Explore demo school &amp; role dashboards</a>
    </div>
    @if(app(\App\Services\ClerkAuthentication::class)->configured())
        <a href="{{ route('clerk.sign-in') }}" class="btn btn-outline-secondary w-100 mt-3">Sign in with Clerk</a>
    @endif
</x-guest-layout>
