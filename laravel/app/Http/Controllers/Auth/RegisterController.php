<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $type = \App\Services\InstitutionProfile::normalizeType($data['institution_type'] ?? 'school');
            $defaults = \App\Services\InstitutionProfile::defaultsForType($type);
            $school = School::create([
                'school_name' => $data['school_name'],
                'school_code' => Str::upper(Str::substr($data['school_code'], 0, 20)),
                'institution_type' => $type,
                'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'PKR')),
                'grading_mode' => $defaults['grading_mode'],
                'attendance_mode' => $defaults['attendance_mode'],
                'subdomain' => ! empty($data['subdomain']) ? Str::lower($data['subdomain']) : null,
                'school_email' => $data['school_email'],
                'school_phone' => $data['school_phone'] ?? null,
                'school_address' => $data['school_address'] ?? null,
                'owner_name' => $data['owner_name'],
                'status' => 'trial',
                'plan' => 'basic',
                'subscription_plan' => 'basic',
                'trial_ends_at' => now()->addDays(30),
                'is_active' => 1,
            ]);

            return User::create([
                'school_id' => $school->id,
                'full_name' => $data['owner_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['password']),
                'role' => 'school_admin',
                'is_active' => 1,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $user->session_version);
        $request->session()->put('user_role', $user->role);
        $request->session()->put('school_id', $user->school_id);

        return redirect()->route('dashboard')
            ->with('success', __('School registered successfully. Your trial is active for 30 days.'));
    }
}
