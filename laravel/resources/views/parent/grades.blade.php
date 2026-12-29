@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Grades</h2>
    <form method="GET" action="{{ route('parent.grades') }}" class="mb-3">
        <label for="selected-student">Child</label>
        <select id="selected-student" name="student" class="form-select">
            @foreach($linkedStudents as $child)<option value="{{ $child->id }}" @selected($studentId == $child->id)>{{ $child->full_name }}</option>@endforeach
        </select>
        <button class="btn btn-primary mt-2" type="submit">View</button>
    </form>

    @if (isset($gradesData['record']))
        @include('academic.partials.student-record', ['record' => $gradesData['record']])
    @else
        <p>No linked student selected.</p>
    @endif

    <div class="mt-3">
        <a href="{{ route('parent.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection