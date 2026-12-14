<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Staff task assignment for students.
 *
 * Complements the root PHP application's standalone task manager: inside
 * the ERP, staff assign tasks to students of their own school and track
 * completion. Students see their tasks on the student dashboard. A task's
 * `user_id` is the staff member who assigned it; only that staff member
 * (or a platform/school admin) may mark it completed.
 */
class TasksController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $tasks = Task::where('school_id', $schoolId)
            ->with(['student:id,full_name,student_number', 'creator:id,full_name'])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $students = Student::where('school_id', $schoolId)
            ->where('status', 'Active')
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'student_number']);

        return view('tasks.index', compact('user', 'tasks', 'students'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $validated = $request->validate([
            'student_id' => [
                'required', 'integer',
                \Illuminate\Validation\Rule::exists('students', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'course_id' => [
                'nullable', 'integer',
                \Illuminate\Validation\Rule::exists('courses', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['required', 'in:Low,Medium,High,Urgent'],
            'due_date' => ['nullable', 'date'],
        ]);

        Task::create([
            'user_id' => $user->id,
            'student_id' => $validated['student_id'],
            'course_id' => $validated['course_id'] ?? null,
            'school_id' => $schoolId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'status' => 'Pending',
            'due_date' => $validated['due_date'] ?? null,
        ]);

        return back()->with('success', 'Task assigned successfully.');
    }

    public function complete(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $task = Task::where('school_id', $schoolId)->findOrFail($id);

        $isAssigner = (int) $task->user_id === (int) $user->id;
        $isAdmin = in_array($user->role, ['super_admin', 'school_admin', 'admin'], true);

        if (! $isAssigner && ! $isAdmin) {
            abort(403, 'Only the assigning staff member or an administrator can complete this task.');
        }

        if ($task->status !== 'Completed') {
            $task->update(['status' => 'Completed', 'completed_at' => now()]);
        }

        return back()->with('success', 'Task marked as completed.');
    }
}
