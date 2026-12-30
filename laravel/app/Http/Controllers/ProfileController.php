<?php

namespace App\Http\Controllers;

use App\Models\{ClerkIdentityLink, School, Student, User};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Password as PasswordBroker};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => is_string($request->email) ? Str::lower(trim($request->email)) : $request->email]);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users','email')->ignore($user->id)],
            'current_password' => ['nullable', 'string', 'max:72'],
            'password' => ['nullable', 'string', 'max:72', 'confirmed', Password::min(10)],
        ]);

        $changedCredentials = DB::transaction(function () use ($user, $data) {
            if ($user->school_id) School::whereKey($user->school_id)->lockForUpdate()->firstOrFail();
            $fresh = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($fresh->is_active && $fresh->school_id === $user->school_id && $fresh->role === $user->role
                && (string)$fresh->session_version === (string)$user->session_version, 409);
            $emailChanged = $fresh->email !== $data['email'];
            $passwordChanged = !empty($data['password']);
            if ($emailChanged || $passwordChanged) {
                $current = $data['current_password'] ?? '';
                if ($current === '' || strlen($current) > 72 || !Hash::check($current, $fresh->password)) {
                    throw ValidationException::withMessages(['current_password' => 'Enter your current local password before changing credentials.']);
                }
                if ($passwordChanged && strlen($data['password']) > 72) {
                    throw ValidationException::withMessages(['password' => 'The new password must not exceed 72 bytes.']);
                }
                if ($emailChanged && ClerkIdentityLink::where('user_id', $fresh->id)->exists()) {
                    throw ValidationException::withMessages(['email' => 'Contact your school administrator to reconcile your linked Clerk identity before changing email.']);
                }
            }
            $payload=['full_name'=>$data['full_name']];
            if ($emailChanged) {
                $student = Student::where('user_id',$fresh->id)->lockForUpdate()->get();
                abort_if($student->count() > 1 || ($student->isNotEmpty() && ($fresh->role !== 'student' || $student->first()->school_id !== $fresh->school_id)),409);
                if (Student::where('email',$data['email'])->when($student->isNotEmpty(),fn($q)=>$q->whereKeyNot($student->first()->id))->exists()) {
                    throw ValidationException::withMessages(['email'=>'This email is already used by a student record.']);
                }
                if ($student->isNotEmpty()) $student->first()->update(['email'=>$data['email']]);
                $payload += ['email'=>$data['email'],'email_verified_at'=>null];
            }
            if ($passwordChanged) $payload['password']=Hash::make($data['password']);
            if ($emailChanged || $passwordChanged) {
                PasswordBroker::broker()->deleteToken($fresh);
                $payload += ['session_version'=>Str::random(20),'remember_token'=>Str::random(60)];
            }
            $fresh->forceFill($payload)->save();
            \App\Models\ActivityLog::create([
                'user_id' => $fresh->id,
                'action' => $passwordChanged ? 'profile_password_updated' : 'profile_updated',
                'entity_type' => 'User',
                'entity_id' => $fresh->id,
                'description' => $passwordChanged ? 'Profile and password updated.' : 'Profile updated.',
            ]);
            if ($emailChanged) PasswordBroker::broker()->deleteToken($fresh);
            return $emailChanged || $passwordChanged;
        }, 3);

        if ($changedCredentials) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('success', 'Credentials updated. Sign in again using your updated details.');
        }
        return back()->with('success', 'Profile updated successfully.');
    }
}
