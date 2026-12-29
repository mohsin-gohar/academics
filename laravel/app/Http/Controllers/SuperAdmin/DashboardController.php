<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'You do not have permission to access the Super Admin dashboard.');
        }

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('super-admin.dashboard', compact('user', 'insights'));
    }
}
