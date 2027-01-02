<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LibraryIssue;
use App\Models\LibraryCopy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryIssuesController extends Controller
{
    public function index(Request $request): View
    {
        return $this->__invoke($request);
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $status = (string) $request->query('status', 'all');
        $issues = LibraryIssue::where('school_id', $schoolId)
            ->with(['copy' => fn ($q) => $q->where('school_id', $schoolId)->with(['book' => fn ($b) => $b->where('school_id', $schoolId)]), 'member' => fn ($q) => $q->where('school_id', $schoolId), 'issuedBy' => fn ($q) => $q->where('school_id', $schoolId)])
            ->when($status === 'overdue', fn ($q) => $q->where('status', 'active')->whereDate('due_date', '<', today()))
            ->when(in_array($status, ['active', 'returned', 'lost'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('issued_at')
            ->paginate(20)
            ->withQueryString();

        return view('library.issues.index', compact('user', 'issues', 'status'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $copies = LibraryCopy::where('school_id', $schoolId)->where('status', 'available')
            ->whereHas('book', fn ($q) => $q->where('school_id', $schoolId))
            ->whereDoesntHave('issues', fn ($q) => $q->where('status', 'active'))
            ->with(['book' => fn ($q) => $q->where('school_id', $schoolId)])->get();
        $students = User::where('school_id', $schoolId)->where('role', 'student')->where('is_active', true)
            ->with(['studentProfile' => fn ($q) => $q->where('school_id', $schoolId)])->orderBy('full_name')->get();
        $teachers = User::where('school_id', $schoolId)->where('role', 'teacher')->where('is_active', true)->orderBy('full_name')->get();

        return view('library.issues.create', compact('user', 'copies', 'students', 'teachers'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $data = $request->validate([
            'copy_id' => ['required', 'integer'],
            'member_user_id' => ['required', 'integer'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        DB::transaction(function () use ($data, $schoolId, $user) {
            // The copy row serializes concurrent issue/return attempts on MySQL.
            $copy = LibraryCopy::where('school_id', $schoolId)->whereHas('book', fn ($q) => $q->where('school_id', $schoolId))
                ->whereKey($data['copy_id'])->lockForUpdate()->first();
            if (! $copy || $copy->status !== 'available' || $copy->issues()->active()->exists()) {
                throw ValidationException::withMessages(['copy_id' => 'Choose an available copy in your school.']);
            }
            $member = User::where('school_id', $schoolId)->whereIn('role', ['student', 'teacher'])
                ->where('is_active', true)->whereKey($data['member_user_id'])->first();
            if (! $member) {
                throw ValidationException::withMessages(['member_user_id' => 'Choose an active member of your school.']);
            }
            LibraryIssue::create([
                'school_id' => $schoolId, 'copy_id' => $copy->id, 'member_user_id' => $member->id,
                'issued_by' => $user->id, 'due_date' => $data['due_date'], 'status' => 'active',
            ]);
            $copy->update(['status' => 'issued']);
        });

        return back()->with('success', 'Book issued successfully.');
    }

    public function returnBook(string $id)
    {
        $schoolId = Auth::user()->school_id;
        $issue = LibraryIssue::where('school_id', $schoolId)->findOrFail($id);
        DB::transaction(function () use ($issue, $schoolId) {
            $copy = LibraryCopy::where('school_id', $schoolId)->whereKey($issue->copy_id)->lockForUpdate()->firstOrFail();
            $current = LibraryIssue::where('school_id', $schoolId)->whereKey($issue->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->status === 'active', 409, 'This loan has already been closed.');
            $current->update(['status' => 'returned', 'returned_at' => now()]);
            // Preserve lost/damaged flags, and don't mark an item available if
            // other legacy active loan rows still exist.
            if ($copy->status === 'issued' && ! $copy->issues()->active()->exists()) {
                $copy->update(['status' => 'available']);
            }
        });

        return back()->with('success', 'Book returned successfully.');
    }

    public function markLost(Request $request, string $id)
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $issue = LibraryIssue::where('school_id', $schoolId)->findOrFail($id);
        $request->validate(['confirm_lost' => ['required', 'accepted']]);

        DB::transaction(function () use ($issue, $schoolId, $user) {
            // Same lock order as issuing and returning: physical copy, then loan.
            $copy = LibraryCopy::where('school_id', $schoolId)
                ->whereHas('book', fn ($q) => $q->where('school_id', $schoolId))
                ->whereKey($issue->copy_id)->lockForUpdate()->firstOrFail();
            $current = LibraryIssue::where('school_id', $schoolId)->whereKey($issue->id)
                ->where('copy_id', $copy->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->status === 'active' && $current->returned_at === null,
                409, 'Only an active, unreturned loan may be closed as lost.');
            // The relation intentionally includes all active loans for this copy.
            // Multiple legacy loans need reconciliation, not silent closure.
            $active = $copy->issues()->active()->lockForUpdate()->get(['id']);
            abort_unless($copy->status === 'issued' && $active->count() === 1 && $active->first()->id === $current->id,
                409, 'The copy and loan records require reconciliation before closing as lost.');

            $current->update(['status' => 'lost']);
            $copy->update(['status' => 'lost']);
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'library.loan_lost',
                'entity_type' => 'library_issue',
                'entity_id' => $current->id,
                'description' => 'Loan closed as lost; copy #'.$copy->id.' removed from available inventory. No return or fine recorded.',
            ]);
        });

        return redirect()->route('library.issues.index', ['status' => 'lost'])
            ->with('success', 'Loan and copy marked lost. No return or fine was recorded.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $issue = LibraryIssue::where('school_id', $schoolId)->with([
            'copy' => fn ($q) => $q->where('school_id', $schoolId),
            'member' => fn ($q) => $q->where('school_id', $schoolId),
            'issuedBy' => fn ($q) => $q->where('school_id', $schoolId),
        ])->findOrFail($id);

        return view('library.issues.edit', compact('user', 'issue'));
    }

    public function update(Request $request, string $id)
    {
        $schoolId = Auth::user()->school_id;
        $data = $request->validate(['due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);
        // Renewal changes only the due date. Correct a wrong copy/member by
        // returning and reissuing, preserving the original issue history.
        $updated = LibraryIssue::where('school_id', $schoolId)->whereKey($id)->active()->update(['due_date' => $data['due_date']]);
        abort_unless($updated === 1, 409, 'Only an active loan may be renewed.');

        return back()->with('success', 'Book loan renewed successfully.');
    }

    public function destroy(string $id)
    {
        LibraryIssue::where('school_id', Auth::user()->school_id)->findOrFail($id);
        return back()->withErrors(['issue' => 'Loan records are retained. Return the book instead of deleting history.']);
    }
}
