@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Classes Management</h2>

    @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="h5 mb-0">Classes</h3>
            <a href="{{ route('academic.classes.create') }}" class="btn btn-sm btn-primary">Add Class</a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('academic.classes.index') }}" class="mb-3">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search by code or name" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <select name="status" aria-label="Filter by status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary">Filter</button>
                        <a href="{{ route('academic.classes.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>

            @if ($classes->isEmpty())
            <div class="alert alert-info">No classes found.</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Class Code</th>
                            <th>Class Name</th>
                            <th>Capacity</th>
                            <th>Room</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($classes as $class)
                        <tr>
                            <td>{{ $classes->iterationNumber($class) }}</td>
                            <td>{{ $class->class_code }}</td>
                            <td>{{ $class->class_name }}</td>
                            <td>{{ $class->capacity }}</td>
                            <td>{{ $class->room ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $class->status === 'Active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($class->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('academic.classes.edit', $class->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form action="{{ route('academic.classes.destroy', $class->id) }}" method="POST" class="d-inline"
                                      data-confirm="Delete this class?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $classes->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
