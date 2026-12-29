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

        if ($user->role !== 'accountant') {
            abort(403, 'You do not have permission to access the Accountant dashboard.');
        }

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('accountant.dashboard', compact('user', 'insights'));
    }
}
