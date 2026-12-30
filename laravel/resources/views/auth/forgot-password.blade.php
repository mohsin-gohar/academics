<x-guest-layout title="Reset Password">
    @if ($demoMode ?? false)
        <div class="space-y-4">
            <h1 class="text-2xl font-extrabold text-[#14243B]">Forgot Password</h1>
            <p class="text-sm text-[#667085]">Email password recovery is unavailable in this demo. Existing accounts can sign in with their current password.</p>
            <a href="{{ route('login') }}" class="font-semibold text-[#315EAA] hover:underline">Back to Sign In</a>
        </div>
    @else
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <h1 class="text-2xl font-extrabold text-[#14243B]">Forgot Password</h1>
            <p class="mt-1 text-sm text-[#667085]">Enter your account email address and we will send you a password reset link.</p>
        </div>
        @if (session('success') || session('status'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">{{ session('success') ?? session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        <div>
            <label for="forgot-email" class="ac-label">Email Address</label>
            <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="ac-input">
        </div>
        <x-turnstile action="password-recovery" />
        <button type="submit" class="ac-submit"><i class="fas fa-paper-plane"></i> Send Password Reset Link</button>
        <p class="text-center text-sm text-[#667085]">
            <a href="{{ route('login') }}" class="font-semibold text-[#315EAA] hover:underline">Back to Sign In</a>
        </p>
    </form>
    @endif
</x-guest-layout>
