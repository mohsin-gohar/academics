@if ($linkedStudents->isEmpty())
    <p>No linked students.</p>
@else
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <label for="student">Student</label>
        <select name="student" id="student" class="form-select w-auto mw-100">
            @foreach ($linkedStudents as $child)
                <option value="{{ $child->id }}" @selected((string) $child->id === (string) $studentId)>{{ $child->full_name }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">View</button>
    </form>
@endif
