@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Add Section</h2>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('academic.sections.store') }}">
                @csrf
                <div class="form-group">
                    <label>Class <span class="text-danger">*</span></label>
                    <select name="class_id" class="form-select" required>
                        <option value="">Select a class</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->class_name }} ({{ $class->class_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Section Code <span class="text-danger">*</span></label>
                    <input type="text" name="section_code" class="form-control" required maxlength="20">
                </div>
                <div class="form-group">
                    <label>Section Name <span class="text-danger">*</span></label>
                    <input type="text" name="section_name" class="form-control" required maxlength="100">
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Capacity</label>
                            <input type="number" name="capacity" class="form-control" min="0">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Room</label>
                            <input type="text" name="room" class="form-control" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Schedule</label>
                    <textarea name="schedule" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Section</button>
                <a href="{{ route('academic.sections.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
