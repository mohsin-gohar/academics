<x-app-layout title="Subjects">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 mb-0">Subjects</h1>
        @if ($canManage)
            <a href="{{ route('academic.subjects.create') }}" class="btn btn-primary">Add subject</a>
        @endif
    </div>

    <form method="GET" action="{{ route('academic.subjects.index') }}" class="row g-3 align-items-end mb-4">
        <div class="col-sm-5">
            <label for="subject-search" class="form-label">Subject name or code</label>
            <input id="subject-search" name="search" type="search" maxlength="150" value="{{ $search }}" class="form-control">
        </div>
        <div class="col-sm-3">
            <label for="subject-status" class="form-label">Status</label>
            <select id="subject-status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (['Active', 'Inactive'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-auto">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="{{ route('academic.subjects.index') }}" class="btn btn-outline-secondary">Clear</a>
        </div>
    </form>

    @if ($subjects->isEmpty())
        <p class="text-secondary">No subjects match your filters.</p>
    @else
        <div class="card">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Subjects table">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">Subject</th>
                            <th scope="col">Credits</th>
                            <th scope="col">Status</th>
                            @if ($canManage)
                                <th scope="col">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subjects as $subject)
                            <tr>
                                <td>{{ $subject->subject_code }}</td>
                                <th scope="row">{{ $subject->subject_name }}</th>
                                <td>{{ $subject->credits }}</td>
                                <td>{{ $subject->status }}</td>
                                @if ($canManage)
                                    <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('academic.subjects.edit', $subject) }}" aria-label="Edit {{ $subject->subject_name }}">Edit</a></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $subjects->links() }}</div>
    @endif
</x-app-layout>
