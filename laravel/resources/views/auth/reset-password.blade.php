<x-guest-layout title="Set New Password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token ?? request()->route('token') }}">
        <div>
            <h1 class="text-2xl font-extrabold text-[#14243B]">Set New Password</h1>
            <p class="mt-1 text-sm text-[#667085]">Choose a strong password of at least 10 characters.</p>
        </div>
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        <div>
            <label for="reset-email" class="ac-label">Email Address</label>
            <input id="reset-email" type="email" name="email" value="{{ old('email', $email ?? request('email')) }}" required autocomplete="email" class="ac-input">
        </div>
        <div>
            <label for="reset-password" class="ac-label">New Password</label>
            <div class="ac-pw">
                <input id="reset-password" type="password" name="password" required minlength="10" autocomplete="new-password" class="ac-input">
                <button type="button" class="ac-pw-toggle" data-pw-toggle="reset-password" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
            </div>
        </div>
        <div>
            <label for="reset-password-confirmation" class="ac-label">Confirm New Password</label>
            <div class="ac-pw">
                <input id="reset-password-confirmation" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" class="ac-input">
                <button type="button" class="ac-pw-toggle" data-pw-toggle="reset-password-confirmation" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
            </div>
        </div>
        <button type="submit" class="ac-submit"><i class="fas fa-key"></i> Update Password</button>
    </form>
</x-guest-layout>
