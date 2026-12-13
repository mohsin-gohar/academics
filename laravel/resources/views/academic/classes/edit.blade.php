@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Edit Class</h2>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('academic.classes.update', $class->id) }}">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label>Class Code <span class="text-danger">*</span></label>
                    <input type="text" name="class_code" class="form-control" value="{{ $class->class_code }}" required maxlength="20">
                </div>
                <div class="form-group">
                    <label>Class Name <span class="text-danger">*</span></label>
                    <input type="text" name="class_name" class="form-control" value="{{ $class->class_name }}" required maxlength="150">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3">{{ $class->description }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" class="form-control" value="{{ $class->capacity }}" required min="0">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Room</label>
                            <input type="text" name="room" class="form-control" value="{{ $class->room }}" maxlength="100">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="Active" {{ $class->status === 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Inactive" {{ $class->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Update Class</button>
                <a href="{{ route('academic.classes.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
