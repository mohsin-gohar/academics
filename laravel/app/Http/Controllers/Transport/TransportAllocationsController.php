<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportAllocation;
use App\Models\Student;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class TransportAllocationsController extends Controller
{
    public function index(Request $request): View
    {
        return $this->__invoke($request);
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $status = (string) $request->query('status', 'all');

        $allocations = TransportAllocation::where('school_id', $schoolId)
            ->with(['student' => fn ($q) => $q->where('school_id', $schoolId), 'route' => fn ($q) => $q->where('school_id', $schoolId), 'stop' => fn ($q) => $q->where('school_id', $schoolId)])
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('academic_session')
            ->paginate(20)
            ->withQueryString();

        return view('transport.allocations.index', compact('user', 'allocations', 'status'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $students = Student::where('school_id', $schoolId)
            ->with('user')
            ->orderBy('full_name')
            ->get();

        $routes = TransportRoute::where('school_id', $schoolId)->orderBy('route_name')->get();
        $stops = TransportStop::where('school_id', $schoolId)->orderBy('stop_name')->get();

        return view('transport.allocations.create', compact('user', 'students', 'routes', 'stops'));
    }

    public function store(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $data = $this->validated($request);
        DB::transaction(function () use ($schoolId, $data) {
            $student = Student::where('school_id', $schoolId)->whereKey($data['student_id'])->lockForUpdate()->firstOrFail();
            if (TransportAllocation::where('school_id', $schoolId)->where('student_id', $student->id)->where('academic_session', $data['academic_session'])->exists()) {
                throw ValidationException::withMessages(['student_id' => 'This student already has an allocation for that session.']);
            }
            $this->checkRoute($schoolId, $data, null);
            TransportAllocation::create(array_merge($data, ['school_id' => $schoolId]));
        }, 3);

        return back()->with('success', 'Transport allocation created successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'integer'],
            'route_id' => ['required', 'integer'],
            'stop_id' => ['required', 'integer'],
            'academic_session' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }

    private function checkRoute(int $schoolId, array $data, ?int $excludeId): void
    {
        $route = TransportRoute::where('school_id', $schoolId)->whereKey($data['route_id'])->lockForUpdate()->first();
        if (! $route || ! TransportStop::where('school_id', $schoolId)->where('route_id', $route->id)->whereKey($data['stop_id'])->exists()) {
            throw ValidationException::withMessages(['stop_id' => 'Choose a stop on an existing route within your school.']);
        }

        if ($data['status'] === 'active') {
            $vehicle = TransportVehicle::where('school_id', $schoolId)->where('status', 'active')->whereKey($route->vehicle_id)->lockForUpdate()->first();
            if (! $vehicle || $vehicle->capacity < 1) {
                throw ValidationException::withMessages(['route_id' => 'An active vehicle with seat capacity must be assigned first.']);
            }
            $used = TransportAllocation::where('school_id', $schoolId)->where('route_id', $route->id)
                ->where('academic_session', $data['academic_session'])->active()
                ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))->count();
            if ($used >= $vehicle->capacity) {
                throw ValidationException::withMessages(['route_id' => 'This route has no seats remaining for the session.']);
            }
        }
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocation = TransportAllocation::where('school_id', $schoolId)
            ->where('id', $id)
            ->with(['student' => fn ($q) => $q->where('school_id', $schoolId), 'route' => fn ($q) => $q->where('school_id', $schoolId), 'stop' => fn ($q) => $q->where('school_id', $schoolId)])
            ->firstOrFail();

        $students = Student::where('school_id', $schoolId)
            ->with('user')
            ->orderBy('full_name')
            ->get();

        $routes = TransportRoute::where('school_id', $schoolId)->orderBy('route_name')->get();
        $stops = TransportStop::where('school_id', $schoolId)->orderBy('stop_name')->get();

        return view('transport.allocations.edit', compact('user', 'allocation', 'students', 'routes', 'stops'));
    }

    public function update(Request $request, string $id)
    {
        $schoolId = Auth::user()->school_id;
        $data = $this->validated($request);
        DB::transaction(function () use ($schoolId, $data, $id) {
            $student = Student::where('school_id', $schoolId)->whereKey($data['student_id'])->lockForUpdate()->firstOrFail();
            $allocation = TransportAllocation::where('school_id', $schoolId)->whereKey($id)->lockForUpdate()->firstOrFail();
            if (TransportAllocation::where('school_id', $schoolId)->where('student_id', $student->id)
                ->where('academic_session', $data['academic_session'])->whereKeyNot($allocation->id)->exists()) {
                throw ValidationException::withMessages(['student_id' => 'This student already has an allocation for that session.']);
            }
            $this->checkRoute($schoolId, $data, $allocation->id);
            $allocation->update($data);
        }, 3);

        return back()->with('success', 'Transport allocation updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocation = TransportAllocation::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $allocation->update(['status' => 'inactive']);

        return back()->with('success', 'Transport allocation deactivated; history retained.');
    }
}