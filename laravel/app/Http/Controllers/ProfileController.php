<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rules\Password;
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
        $user = Auth::user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'confirmed', Password::min(10)],
        ]);

        $payload = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
        ];

        if (isset($data['password']) || $data['email'] !== $user->email) {
            $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);
            if (isset($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }
            DB::transaction(function () use ($user, $payload) {
                // The broker indexes tokens by the original email.
                PasswordBroker::deleteToken($user);
                $user->fill($payload);
                $user->setRememberToken(null);
                $user->session_version = (int) $user->session_version + 1;
                $user->save();
            });
            $request->session()->regenerate();
            $request->session()->put('session_version', $user->session_version);
        } else {
            $user->update($payload);
        }

        return back()->with('success', 'Profile updated successfully.');
    }
}
