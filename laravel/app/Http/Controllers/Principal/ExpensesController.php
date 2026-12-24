<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ExpensesController extends Controller
{
    public function __invoke(): View
    {
        $this->authorize('expenses.manage');
        $user = Auth::user();
        $schoolId = $user->school_id;

        $expenses = Expense::where('school_id', $schoolId)
            ->with('createdBy')
            ->orderBy('expense_date', 'desc')
            ->paginate(25);

        return view('principal.expenses.index', compact('user', 'expenses'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('expenses.manage');

        return view('principal.expenses.create', compact('user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('expenses.manage');

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        Expense::create([
            'school_id' => $schoolId,
            'created_by' => $user->id,
            'title' => $request->title,
            'description' => $request->description,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'category' => $request->category,
            'payment_method' => $request->payment_method,
            'reference' => $request->reference,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Expense recorded successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('expenses.manage');

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        return view('principal.expenses.edit', compact('user', 'expense'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('expenses.manage');

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $expense->update([
            'title' => $request->title,
            'description' => $request->description,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'category' => $request->category,
            'payment_method' => $request->payment_method,
            'reference' => $request->reference,
        ]);

        return back()->with('success', 'Expense updated successfully.');
    }

    public function approve(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('expenses.approve');

        // Single conditional UPDATE: the status predicate is the lock. Two
        // concurrent approvals cannot both succeed, and the audit fields
        // (approved_by/approved_at) of the winner can never be clobbered by
        // a losing request that raced past a stale pending check.
        $approved = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->where('status', 'pending')
            ->update([
                'status' => 'approved',
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

        if ($approved === 0) {
            abort(404);
        }

        return back()->with('success', 'Expense approved successfully.');
    }

    public function reject(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('expenses.approve');

        $rejected = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
            ]);

        if ($rejected === 0) {
            abort(404);
        }

        return back()->with('success', 'Expense rejected successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('expenses.manage');

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $expense->delete();

        return back()->with('success', 'Expense deleted successfully.');
    }
}
