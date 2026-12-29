@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="mt-4">Sections Management</h2>

    @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Sections</h5>
            <a href="{{ route('academic.sections.create') }}" class="btn btn-sm btn-primary">Add Section</a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('academic.sections.index') }}" class="mb-3">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search by code or name" value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <select name="class_id" class="form-select">
                            <option value="">All Classes</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) request('class_id') === (string) $class->id)>{{ $class->class_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary">Filter</button>
                        <a href="{{ route('academic.sections.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>

            @if ($sections->isEmpty())
            <div class="alert alert-info">No sections found.</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Section Code</th>
                            <th>Section Name</th>
                            <th>Class</th>
                            <th>Capacity</th>
                            <th>Room</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sections as $section)
                        <tr>
                            <td>{{ $sections->firstItem() + $loop->index }}</td>
                            <td>{{ $section->section_code }}</td>
                            <td>{{ $section->section_name }}</td>
                            <td>{{ $section->classModel->class_name ?? '-' }}</td>
                            <td>{{ $section->capacity ?? '-' }}</td>
                            <td>{{ $section->room ?? '-' }}</td>
                            <td>{{ $section->classModel?->status ?? 'Unavailable' }}</td>
                            <td>
                                <a href="{{ route('academic.sections.edit', $section->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form action="{{ route('academic.sections.destroy', $section->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete this section?');">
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
                {{ $sections->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
