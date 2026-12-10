@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Edit Book Issue</h2>

    <div class="card mb-4">
        <div class="card-header">Issue Details</div>
        <div class="card-body">
            <form method="POST" action="{{ route('library.issues.update', $issue->id) }}">
                @csrf @method('PUT')

                <input type="hidden" name="issued_by" value="{{ $issue->issued_by }}">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="copy_id">Book Copy <span class="text-danger">*</span></label>
                            <select name="copy_id" id="copy_id" class="form-control" required>
                                <option value="">Select Book Copy</option>
                                @foreach ($copies as $copy)
                                    <option value="{{ $copy->id }}" {{ $issue->copy_id == $copy->id ? 'selected' : '' }}>
                                        {{ $copy->book->title }} ({{ $copy->copy_number }}) - {{ $copy->status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="member_user_id">Student/Teacher <span class="text-danger">*</span></label>
                            <select name="member_user_id" id="member_user_id" class="form-control" required>
                                <option value="">Select Member</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}" {{ $issue->member_user_id == $student->id ? 'selected' : '' }}>
                                        {{ $student->full_name }} ({{ $student->student_number }})
                                    </option>
                                @endforeach
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" {{ $issue->member_user_id == $teacher->id ? 'selected' : '' }}>
                                        {{ $teacher->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="issued_by">Issued By <span class="text-danger">*</span></label>
                            <select name="issued_by" id="issued_by" class="form-control" required>
                                <option value="">Select User</option>
                                @foreach (App\Models\User::where('school_id', Auth::user()->school_id)->whereNotIn('role', ['student', 'parent'])->get() as $u)
                                    <option value="{{ $u->id }}" {{ $issue->issued_by == $u->id ? 'selected' : '' }}>{{ $u->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="due_date">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="due_date" class="form-control" value="{{ $issue->due_date }}" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Update Issue</button>
                <a href="{{ route('library.dashboard') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection