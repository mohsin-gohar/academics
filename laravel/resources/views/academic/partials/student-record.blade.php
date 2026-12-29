<section class="my-4">
    <h3 class="text-lg font-bold">Course assessments</h3>
    <p class="text-muted">Individual percentages only. No combined grade is calculated without a school grading policy.</p>
    <div class="overflow-x-auto"><table class="table table-hover"><thead><tr><th>Course</th><th>Assessment</th><th>Due</th><th>Marks</th><th>Percent</th></tr></thead><tbody>
    @forelse($record['assessments'] as $row)
        <tr><td>{{ $row['assessment']->course->course_name }}</td><td>{{ $row['assessment']->title }} ({{ $row['assessment']->assessment_type }})<br><small>{{ $row['assessment']->description }}</small></td><td>{{ $row['assessment']->due_date?->format('Y-m-d') ?? '—' }}</td>
        <td>{{ $row['score'] === null ? 'Not graded' : $row['score'].' / '.$row['assessment']->max_marks }}</td>
        <td>{{ $row['percent'] !== null ? $row['percent'].'%' : '—' }}</td></tr>
    @empty<tr><td colspan="5">No course assessments available.</td></tr>@endforelse
    </tbody></table></div>
    <h3 class="text-lg font-bold mt-4">Scheduled examinations</h3>
    <ul>@forelse($record['scheduledExams'] ?? [] as $exam)
        <li>{{ $exam->title }} · {{ $exam->exam_date }} (results not published)</li>
    @empty<li>No scheduled examinations.</li>@endforelse</ul>
    <h3 class="text-lg font-bold mt-4">Published examination results</h3>
    <div class="overflow-x-auto"><table class="table table-hover"><thead><tr><th>Examination</th><th>Marks</th><th>Grade</th></tr></thead><tbody>
    @forelse($record['results'] as $result)
        <tr><td>{{ $result->examination->title }}</td><td>{{ $result->outcome_status === 'absent' ? 'Absent' : ($result->total_marks === null ? 'Not recorded' : $result->total_marks.' / '.$result->examination->max_marks) }}</td><td>{{ $result->grade ?? '—' }}</td></tr>
    @empty<tr><td colspan="3">No published examination results.</td></tr>@endforelse
    </tbody></table></div>
</section>
