<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'transport_manager') {
            abort(403, 'You do not have permission to access the Transport dashboard.');
        }

        $sid = $user->school_id;
        $vehicles = \App\Models\TransportVehicle::where('school_id', $sid)->active()->count();
        $routes = \App\Models\TransportRoute::where('school_id', $sid)->count();
        $drivers = \App\Models\TransportDriver::where('school_id', $sid)->active()->count();
        $allocations = \App\Models\TransportAllocation::where('school_id', $sid)->where('status', 'active')->count();
        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('transport.dashboard', compact('user', 'insights', 'vehicles', 'routes', 'drivers', 'allocations'));
    }
}
