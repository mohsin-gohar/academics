@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Edit Transport Allocation</h2>

    <div class="card mb-4">
        <div class="card-header">Allocation Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('transport.allocations.update', $allocation->id) }}">
                @csrf @method('PUT')

                <input type="hidden" name="student_id" value="{{ $allocation->student_id }}">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="student_id">Student <span class="text-danger">*</span></label>
                            <select name="student_id" id="student_id" class="form-control" required>
                                <option value="">Select Student</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}" {{ $allocation->student_id == $student->id ? 'selected' : '' }}>
                                        {{ $student->user->full_name }} ({{ $student->student_number }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="route_id">Route <span class="text-danger">*</span></label>
                            <select name="route_id" id="route_id" class="form-control" required>
                                <option value="">Select Route</option>
                                @foreach ($routes as $route)
                                    <option value="{{ $route->id }}" {{ $allocation->route_id == $route->id ? 'selected' : '' }}>{{ $route->route_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="stop_id">Stop <span class="text-danger">*</span></label>
                            <select name="stop_id" id="stop_id" class="form-control" required>
                                <option value="">Select Stop</option>
                                @foreach ($stops as $stop)
                                    <option value="{{ $stop->id }}" {{ $allocation->stop_id == $stop->id ? 'selected' : '' }}>{{ $stop->stop_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="academic_session">Academic Session <span class="text-danger">*</span></label>
                            <input type="text" name="academic_session" id="academic_session" class="form-control" value="{{ $allocation->academic_session }}" required>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="">Select Status</option>
                                <option value="active" {{ $allocation->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $allocation->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Update Allocation</button>
                <a href="{{ route('transport.dashboard') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection