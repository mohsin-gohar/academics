<x-app-layout title="My Profile">
    <div class="max-w-2xl bg-white rounded-xl border border-[#E5E8ED] shadow-sm p-6">
        <h2 class="text-lg font-bold text-[#14243B] mb-1">Account Profile & Security</h2>
        <p class="text-sm text-[#667085] mb-5">Update your display name, email address, or rotate your password.</p>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input type="text" name="full_name" value="{{ old('full_name', $user->full_name) }}" required
                    class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                    class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm">
            </div>

            <div class="pt-3 border-t border-gray-100">
                <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" maxlength="72" class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm">
                <p class="text-sm text-gray-600 mt-1">Required to change your email or password. Credential changes sign you out and revoke previous sessions.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-gray-100">
                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">New Password (optional)</label>
                    <input id="new_password" type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" placeholder="Leave blank to keep current"
                        class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="new_password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="10" maxlength="72"
                        class="w-full rounded-lg border border-gray-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-[#14243B] hover:bg-[#315EAA] transition">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
