@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Add Class</h2>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('academic.classes.store') }}">
                @csrf
                <div class="form-group">
                    <label>Class Code <span class="text-danger">*</span></label>
                    <input type="text" name="class_code" class="form-control" required maxlength="20">
                </div>
                <div class="form-group">
                    <label>Class Name <span class="text-danger">*</span></label>
                    <input type="text" name="class_name" class="form-control" required maxlength="150">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" class="form-control" required min="0">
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
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Create Class</button>
                <a href="{{ route('academic.classes.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
