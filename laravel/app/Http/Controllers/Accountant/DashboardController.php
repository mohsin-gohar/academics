<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        // Aligned with the route-level role.only allowlist (audit B11).
        if (! in_array($user->role, ['accountant', 'school_admin', 'admin', 'principal'], true)) {
            abort(403, 'You do not have permission to access the Accountant dashboard.');
        }

        return view('accountant.dashboard', compact('user'));
    }
}
