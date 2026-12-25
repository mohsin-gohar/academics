<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\LibraryIssue;
use App\Models\LibraryCopy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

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
            ->with(['copy.book', 'member', 'issuedBy'])
            ->orderBy('issued_at', 'desc')
            ->get();

        return view('library.issues.index', compact('user', 'issues'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $copies = LibraryCopy::where('school_id', $schoolId)
            ->where('status', 'available')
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
            'copy_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('library_copies', 'id')->where('school_id', $schoolId)],
            'member_user_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where('school_id', $schoolId)],
            'due_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($request, $schoolId, $user) {
            $this->reserveCopy($schoolId, $request->integer('copy_id'));
            LibraryIssue::create([
                'school_id' => $schoolId,
                'copy_id' => $request->copy_id,
                'member_user_id' => $request->member_user_id,
                'issued_by' => $user->id,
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

        DB::transaction(function () use ($schoolId, $id) {
            $issue = LibraryIssue::where('school_id', $schoolId)->where('status', 'active')
                ->lockForUpdate()->findOrFail($id);
            $issue->update(['status' => 'returned', 'returned_at' => now()]);
            $this->releaseCopy($schoolId, $issue->copy_id);
        });

        return back()->with('success', 'Book returned successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $issue = LibraryIssue::where('school_id', $schoolId)
            ->where('id', $id)
            ->with(['copy.book', 'member', 'issuedBy'])
            ->firstOrFail();

        $copies = LibraryCopy::where('school_id', $schoolId)
            ->where(fn ($q) => $q->whereKey($issue->copy_id)->orWhere(fn ($other) =>
                $other->where('status', 'available')->whereDoesntHave('issues', fn ($i) => $i->where('status', 'active'))
            ))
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

        $request->validate([
            'copy_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('library_copies', 'id')->where('school_id', $schoolId)],
            'member_user_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where('school_id', $schoolId)],
            'due_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($schoolId, $id, $request) {
            $issue = LibraryIssue::where('school_id', $schoolId)->where('status', 'active')
                ->lockForUpdate()->findOrFail($id);
            $previous = (int) $issue->copy_id;
            if ($previous !== $request->integer('copy_id')) {
                $this->reserveCopy($schoolId, $request->integer('copy_id'));
            }
            $issue->update($request->only('copy_id', 'member_user_id', 'due_date'));
            if ($previous !== $request->integer('copy_id')) {
                $this->releaseCopy($schoolId, $previous);
            }
        }, 3);

        return back()->with('success', 'Book issue updated successfully.');
    }

    private function reserveCopy(int $schoolId, int $id): void
    {
        $copy = LibraryCopy::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
        if ($copy->status !== 'available' || $copy->issues()->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['copy_id' => 'This copy is unavailable.']);
        }
        $copy->update(['status' => 'issued']);
    }

    private function releaseCopy(int $schoolId, int $id): void
    {
        LibraryCopy::where('school_id', $schoolId)->whereKey($id)->where('status', 'issued')
            ->whereDoesntHave('issues', fn ($query) => $query->where('status', 'active'))
            ->update(['status' => 'available']);
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        DB::transaction(function () use ($schoolId, $id) {
            $issue = LibraryIssue::where('school_id', $schoolId)->lockForUpdate()->findOrFail($id);
            $issue->delete();
            if ($issue->status === 'active') {
                $this->releaseCopy($schoolId, $issue->copy_id);
            }
        });

        return back()->with('success', 'Book issue record deleted.');
    }
}