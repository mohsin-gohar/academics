<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if (! in_array($user->role, ['school_admin', 'admin'], true)) {
            abort(403, 'You do not have permission to access the School Admin dashboard.');
        }

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('school-admin.dashboard', compact('user', 'insights'));
    }
}
