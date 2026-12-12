<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $user = Auth::user();

        return match ($user->role) {
            'super_admin' => redirect()->route('super-admin.dashboard'),
            'school_admin', 'admin' => redirect()->route('school-admin.dashboard'),
            'principal' => redirect()->route('principal.dashboard'),
            'accountant' => redirect()->route('accountant.dashboard'),
            'hr_manager' => redirect()->route('hr.dashboard'),
            'librarian' => redirect()->route('library.dashboard'),
            'transport_manager' => redirect()->route('transport.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            'parent' => redirect()->route('parent.dashboard'),
            default => view('dashboard', compact('user')),
        };
    }
}
