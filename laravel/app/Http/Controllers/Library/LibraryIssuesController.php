<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\LibraryIssue;
use App\Models\LibraryCopy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryIssuesController extends Controller
{
    public function index(): View
    {
        return $this->__invoke();
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issues = LibraryIssue::where('school_id', $schoolId)
            ->with(['copy', 'member', 'issuedBy'])
            ->orderBy('issued_at', 'desc')
            ->paginate(25);

        return view('library.issues.index', compact('user', 'issues'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $copies = LibraryCopy::where('school_id', $schoolId)
            ->whereDoesntHave('issues', function ($query) {
                $query->where('status', 'active');
            })
            ->with('book')
            ->get();

        $students = User::where('school_id', $schoolId)
            ->where('role', 'student')
            ->orderBy('full_name')
            ->get();

        $teachers = User::where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->orderBy('full_name')
            ->get();

        return view('library.issues.create', compact('user', 'copies', 'students', 'teachers'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            // Every referenced record must belong to the acting school.
            'copy_id' => ['required', Rule::exists('library_copies', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'member_user_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'issued_by' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'due_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($request, $schoolId) {
            // Lock the copy row so two concurrent issues cannot both pass the
            // availability check (audit B13).
            $copy = LibraryCopy::where('school_id', $schoolId)
                ->where('id', $request->copy_id)
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                throw ValidationException::withMessages(['copy_id' => 'Copy not found.']);
            }

            $alreadyIssued = LibraryIssue::where('copy_id', $copy->id)
                ->where('status', 'active')
                ->exists();

            if ($alreadyIssued) {
                throw ValidationException::withMessages([
                    'copy_id' => 'This copy is already issued and has not been returned.',
                ]);
            }

            LibraryIssue::create([
                'school_id' => $schoolId,
                'copy_id' => $request->copy_id,
                'member_user_id' => $request->member_user_id,
                'issued_by' => $request->issued_by,
                'due_date' => $request->due_date,
                'status' => 'active',
            ]);
        });

        return back()->with('success', 'Book issued successfully.');
    }

    public function returnBook(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issue = LibraryIssue::where('school_id', $schoolId)
            ->where('id', $id)
            ->where('status', 'active')
            ->firstOrFail();

        $issue->update([
            'status' => 'returned',
            'returned_at' => now(),
        ]);

        // Optionally calculate fine
        if ($issue->due_date && now()->gt($issue->due_date)) {
            $daysOverdue = now()->diffInDays($issue->due_date, true);
            // Fine calculation could be added here
        }

        return back()->with('success', 'Book returned successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issue = LibraryIssue::where('school_id', $schoolId)
            ->where('id', $id)
            ->with(['copy', 'member', 'issuedBy'])
            ->firstOrFail();

        $copies = LibraryCopy::where('school_id', $schoolId)
            ->whereDoesntHave('issues', function ($query) {
                $query->where('status', 'active');
            })
            ->with('book')
            ->get();

        $students = User::where('school_id', $schoolId)
            ->where('role', 'student')
            ->orderBy('full_name')
            ->get();

        $teachers = User::where('school_id', $schoolId)
            ->where('role', 'teacher')
            ->orderBy('full_name')
            ->get();

        return view('library.issues.edit', compact('user', 'issue', 'copies', 'students', 'teachers'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issue = LibraryIssue::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'copy_id' => ['required', Rule::exists('library_copies', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'member_user_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'issued_by' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'due_date' => ['required', 'date'],
        ]);

        $issue->update([
            'copy_id' => $request->copy_id,
            'member_user_id' => $request->member_user_id,
            'issued_by' => $request->issued_by,
            'due_date' => $request->due_date,
        ]);

        return back()->with('success', 'Book issue updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issue = LibraryIssue::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $issue->delete();

        return back()->with('success', 'Book issue record deleted.');
    }
}
