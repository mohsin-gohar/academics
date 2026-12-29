@extends('layouts.app')
@section('content')
<h2 class="mt-2 mb-3">Edit Employee Profile</h2>
<div class="card"><div class="card-body">
<form method="POST" action="{{ route('hr.employees.update', $employee->id) }}">@csrf @method('PUT')
@include('hr.employees.fields')
<button class="btn btn-primary">Update Employee</button>
<a href="{{ route('hr.employees') }}" class="btn btn-outline-secondary">Cancel</a>
</form></div></div>
@endsection
