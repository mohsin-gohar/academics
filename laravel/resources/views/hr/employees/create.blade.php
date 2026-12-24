@extends('layouts.app')
@section('content')
<h2 class="mt-2 mb-3">Add Employee Profile</h2>
<div class="card"><div class="card-body">
<form method="POST" action="{{ route('hr.employees.store') }}">@csrf
@include('hr.employees.fields')
<button class="btn btn-primary" @disabled($roles->isEmpty())>Save Employee</button>
<a href="{{ route('hr.employees') }}" class="btn btn-outline-secondary">Cancel</a>
</form></div></div>
@endsection
