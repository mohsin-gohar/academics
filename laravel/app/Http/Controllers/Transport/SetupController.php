<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SetupController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $drivers = TransportDriver::where('school_id', $schoolId)->orderBy('full_name')->get();
        $vehicles = TransportVehicle::where('school_id', $schoolId)->orderBy('registration_no')->get();
        $routes = TransportRoute::where('school_id', $schoolId)->with([
            'vehicle' => fn ($q) => $q->where('school_id', $schoolId),
            'driver' => fn ($q) => $q->where('school_id', $schoolId),
            'stops' => fn ($q) => $q->where('school_id', $schoolId)->orderBy('sequence_no'),
        ])->orderBy('route_name')->get();
        return view('transport.setup', compact('drivers', 'vehicles', 'routes'));
    }

    public function driver(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:50', Rule::unique('transport_drivers', 'license_no')->where('school_id', $schoolId)],
            'license_expiry' => ['nullable', 'date_format:Y-m-d'],
        ]);
        TransportDriver::create($data + ['school_id' => $schoolId, 'status' => 'active']);
        return back()->with('success', 'Driver registered.');
    }

    public function vehicle(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'registration_no' => ['required', 'string', 'max:30', Rule::unique('transport_vehicles', 'registration_no')->where('school_id', $schoolId)],
            'model' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'insurance_expiry' => ['nullable', 'date_format:Y-m-d'],
        ]);
        TransportVehicle::create($data + ['school_id' => $schoolId, 'status' => 'active']);
        return back()->with('success', 'Vehicle registered.');
    }

    public function route(Request $request)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'route_name' => ['required', 'string', 'max:100', Rule::unique('transport_routes', 'route_name')->where('school_id', $schoolId)],
            'start_point' => ['nullable', 'string', 'max:120'],
            'end_point' => ['nullable', 'string', 'max:120'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('transport_vehicles', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'fee_amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);
        TransportRoute::create($data + ['school_id' => $schoolId]);
        return back()->with('success', 'Route created. Fee is informational; no charge has been made.');
    }

    public function assignVehicle(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer', Rule::exists('transport_vehicles', 'id')->where('school_id', $schoolId)->where('status', 'active')],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('school_id', $schoolId)->where('status', 'active')],
        ]);
        DB::transaction(function () use ($schoolId, $id, $data) {
            $route = TransportRoute::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            $vehicle = TransportVehicle::where('school_id', $schoolId)->where('status', 'active')->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();
            $maxAllocated = (int) $route->allocations()->where('school_id', $schoolId)->active()
                ->selectRaw('count(*) as seats')->groupBy('academic_session')->get()->max('seats');
            if ($vehicle->capacity < max(1, $maxAllocated)) {
                throw ValidationException::withMessages(['vehicle_id' => 'The vehicle cannot hold the existing active route allocations.']);
            }
            $route->update(['vehicle_id' => $vehicle->id, 'driver_id' => $data['driver_id'] ?? null]);
        });
        return back()->with('success', 'Route assignment saved.');
    }

    public function stop(Request $request, int $id)
    {
        $schoolId = $request->user()->school_id;
        $data = $request->validate([
            'stop_name' => ['required', 'string', 'max:120'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'sequence_no' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        DB::transaction(function () use ($schoolId, $id, $data) {
            $route = TransportRoute::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($route->stops()->where('school_id', $schoolId)->where('sequence_no', $data['sequence_no'])->exists()) {
                throw ValidationException::withMessages(['sequence_no' => 'This route already has a stop with that sequence.']);
            }
            TransportStop::create($data + ['school_id' => $schoolId, 'route_id' => $route->id]);
        });
        return back()->with('success', 'Stop created on selected route.');
    }
}
