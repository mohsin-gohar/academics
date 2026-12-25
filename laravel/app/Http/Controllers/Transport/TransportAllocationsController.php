<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportAllocation;
use App\Models\Student;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class TransportAllocationsController extends Controller
{
    public function index(): View
    {
        return $this->__invoke();
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocations = TransportAllocation::where('school_id', $schoolId)
            ->with(['student', 'route', 'stop'])
            ->orderBy('academic_session', 'desc')
            ->get();

        return view('transport.allocations.index', compact('user', 'allocations'));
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
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'student_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('students', 'user_id')->where('school_id', $schoolId)],
            'route_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('transport_routes', 'id')->where('school_id', $schoolId)],
            'stop_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('transport_stops', 'id')->where('school_id', $schoolId)->where('route_id', $request->integer('route_id'))],
            'academic_session' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $student = Student::where('school_id', $schoolId)
            ->where('user_id', $request->student_id)
            ->first();

        TransportAllocation::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'route_id' => $request->route_id,
            'stop_id' => $request->stop_id,
            'academic_session' => $request->academic_session,
            'status' => $request->status,
        ]);

        return back()->with('success', 'Transport allocation created successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocation = TransportAllocation::where('school_id', $schoolId)
            ->where('id', $id)
            ->with(['student', 'route', 'stop'])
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
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocation = TransportAllocation::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'student_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('students', 'user_id')->where('school_id', $schoolId)],
            'route_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('transport_routes', 'id')->where('school_id', $schoolId)],
            'stop_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('transport_stops', 'id')->where('school_id', $schoolId)->where('route_id', $request->integer('route_id'))],
            'academic_session' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $student = Student::where('school_id', $schoolId)
            ->where('user_id', $request->student_id)
            ->first();

        $allocation->update([
            'student_id' => $student->id,
            'route_id' => $request->route_id,
            'stop_id' => $request->stop_id,
            'academic_session' => $request->academic_session,
            'status' => $request->status,
        ]);

        return back()->with('success', 'Transport allocation updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $allocation = TransportAllocation::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $allocation->delete();

        return back()->with('success', 'Transport allocation deleted successfully.');
    }
}