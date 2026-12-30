<x-guest-layout title="Register Your Institution">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf
        <div>
            <h1 class="text-2xl font-extrabold text-[#14243B]">Register Your Institution</h1>
            <p class="mt-1 text-sm text-[#667085]">Launch your school, college, university, or training center workspace with a 30-day free trial.</p>
        </div>

        @if ($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

        <fieldset class="space-y-3">
            <legend class="text-xs font-bold uppercase tracking-wider text-[#315EAA] mb-1">Institution Details</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="institution_type" class="ac-label">Institution Type</label>
                    <select id="institution_type" name="institution_type" class="ac-input">
                        @foreach(\App\Services\InstitutionProfile::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('institution_type', 'school') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="currency_code" class="ac-label">Currency</label>
                    <select id="currency_code" name="currency_code" class="ac-input">
                        @foreach(\App\Services\InstitutionProfile::CURRENCIES as $code)
                            <option value="{{ $code }}" @selected(old('currency_code', 'PKR') === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="school_name" class="ac-label">School Name *</label>
                    <input id="school_name" type="text" name="school_name" value="{{ old('school_name') }}" required placeholder="e.g. Oxford Grammar" class="ac-input">
                </div>
                <div>
                    <label for="school_code" class="ac-label">School Code *</label>
                    <input id="school_code" type="text" name="school_code" value="{{ old('school_code') }}" required maxlength="20" placeholder="e.g. OGS-LHR" class="ac-input uppercase">
                </div>
                <div>
                    <label for="school_email" class="ac-label">Official School Email *</label>
                    <input id="school_email" type="email" name="school_email" value="{{ old('school_email') }}" required placeholder="e.g. info@school.edu.pk" class="ac-input">
                </div>
                <div>
                    <label for="school_phone" class="ac-label">Phone</label>
                    <input id="school_phone" type="tel" name="school_phone" value="{{ old('school_phone') }}" placeholder="e.g. +92 42 3576 0000" class="ac-input">
                </div>
            </div>
            <div>
                <label for="school_address" class="ac-label">Campus Address</label>
                <input id="school_address" type="text" name="school_address" value="{{ old('school_address') }}" placeholder="e.g. 12 Main Boulevard, Lahore" class="ac-input">
            </div>
        </fieldset>

        <fieldset class="space-y-3 pt-4 border-t border-[#E5E8ED]">
            <legend class="text-xs font-bold uppercase tracking-wider text-[#315EAA] mb-1 pt-4">Administrator Account</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="owner_name" class="ac-label">Administrator Name *</label>
                    <input id="owner_name" type="text" name="owner_name" value="{{ old('owner_name') }}" required autocomplete="name" placeholder="e.g. Ayesha Khan" class="ac-input">
                </div>
                <div>
                    <label for="admin_email" class="ac-label">Admin Login Email *</label>
                    <input id="admin_email" type="email" name="admin_email" value="{{ old('admin_email') }}" required autocomplete="email" placeholder="e.g. admin@school.edu.pk" class="ac-input">
                </div>
                <div>
                    <label for="password" class="ac-label">Password *</label>
                    <div class="ac-pw">
                        <input id="password" type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="Min. 10 characters" class="ac-input">
                        <button type="button" class="ac-pw-toggle" data-pw-toggle="password" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div>
                    <label for="password_confirmation" class="ac-label">Confirm Password *</label>
                    <div class="ac-pw">
                        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" placeholder="Re-enter password" class="ac-input">
                        <button type="button" class="ac-pw-toggle" data-pw-toggle="password_confirmation" aria-label="Show password" aria-pressed="false"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
            </div>
        </fieldset>

        <x-turnstile action="register" />
        <button type="submit" class="ac-submit"><i class="fas fa-rocket"></i> Create Institution Workspace</button>

        <p class="text-center text-sm text-[#667085]">
            Already registered? <a href="{{ route('login') }}" class="font-semibold text-[#315EAA] hover:underline">Sign in</a>
        </p>
    </form>
</x-guest-layout>
