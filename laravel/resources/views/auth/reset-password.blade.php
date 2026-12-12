<x-guest-layout title="Set New Password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token ?? request()->route('token') }}">
        <div>
            <h1 class="text-2xl font-extrabold text-[#14243B]">Set New Password</h1>
            <p class="mt-1 text-sm text-[#667085]">Choose a strong password of at least 10 characters.</p>
        </div>
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        <div>
            <label class="block text-sm font-medium text-[#182230] mb-1">Email Address</label>
            <input type="email" name="email" value="{{ old('email', $email ?? request('email')) }}" required
                class="w-full rounded-lg border border-[#E5E8ED] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#182230] mb-1">New Password</label>
            <input type="password" name="password" required minlength="10"
                class="w-full rounded-lg border border-[#E5E8ED] px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-[#182230] mb-1">Confirm New Password</label>
            <input type="password" name="password_confirmation" required minlength="10"
                class="w-full rounded-lg border border-[#E5E8ED] px-3.5 py-2 text-sm">
        </div>
        <button type="submit" class="w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-white bg-[#14243B] hover:bg-[#315EAA] transition">
            Update Password
        </button>
    </form>
</x-guest-layout>
