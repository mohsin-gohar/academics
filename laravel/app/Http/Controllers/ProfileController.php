<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
            'password' => ['nullable', 'confirmed', Password::min(10)],
        ]);

        $payload = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
            // Invalidate every OTHER session while keeping this one alive.
            $newVersion = (int) ($user->session_version ?? 0) + 1;
            $payload['session_version'] = $newVersion;
        }

        $user->update($payload);

        if (isset($newVersion)) {
            $request->session()->put('session_version', $newVersion);
        }

        return back()->with('success', 'Profile updated successfully.');
    }
}
