@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <h2>{{ $student->full_name }}</h2>
    <dl class="card p-3 text-break">
        <dt>Student number</dt><dd>{{ $student->student_number }}</dd>
        <dt>Email</dt><dd>{{ $student->email }}</dd>
        <dt>Phone</dt><dd>{{ $student->phone ?: '—' }}</dd>
        <dt>Enrollment date</dt><dd>{{ $student->enrollment_date?->toDateString() ?? '—' }}</dd>
        <dt>Status</dt><dd>{{ $student->status }}</dd>
    </dl>
    <a class="btn btn-secondary" href="{{ route('student.students.index') }}">Back to students</a>
    @can('students.manage')
        <a class="btn btn-primary" href="{{ route('student.students.edit', $student) }}">Edit student</a>
    @endcan
</div>
@endsection
