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
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $status = $request->query('status', 'all');

        $expenses = Expense::where('school_id', $schoolId)
            ->with('createdBy')
            ->when(in_array($status, ['pending', 'approved', 'rejected', 'paid'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('principal.expenses.index', compact('user', 'expenses', 'status'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        return view('principal.expenses.create', compact('user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $expense = Expense::create([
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
        \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'expense_created', 'entity_type' => 'Expense', 'entity_id' => $expense->id, 'description' => $expense->title]);

        return redirect()->route('principal.expenses')->with('success', 'Expense recorded successfully.');
    }

    public function edit(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        if ($expense->status !== 'pending') {
            return redirect()->route('principal.expenses')->with('error', 'Only pending expenses may be edited.');
        }

        return view('principal.expenses.edit', compact('user', 'expense'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['required', 'in:cash,bank,cheque'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $updated = Expense::where('school_id', $schoolId)->whereKey($expense->id)->where('status', 'pending')->update([
            'title' => $request->title,
            'description' => $request->description,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'category' => $request->category,
            'payment_method' => $request->payment_method,
            'reference' => $request->reference,
        ]);

        abort_unless($updated === 1, 409, 'Only pending expenses may be changed.');
        return back()->with('success', 'Expense updated successfully.');
    }

    public function approve(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('expenses.approve');

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        $updated = Expense::where('school_id', $schoolId)->whereKey($expense->id)->where('status', 'pending')->update([
            'status' => 'approved',
            'approved_by' => $user->id,
        ]);

        abort_unless($updated === 1, 409, 'Expense already decided.');
        \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'expense_approved', 'entity_type' => 'Expense', 'entity_id' => $expense->id, 'description' => $expense->title]);
        return back()->with('success', 'Expense approved successfully.');
    }

    public function reject(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('expenses.approve');

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        $updated = Expense::where('school_id', $schoolId)->whereKey($expense->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'approved_by' => $user->id,
        ]);

        abort_unless($updated === 1, 409, 'Expense already decided.');
        \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'expense_rejected', 'entity_type' => 'Expense', 'entity_id' => $expense->id, 'description' => $expense->title]);
        return back()->with('success', 'Expense rejected successfully.');
    }

    public function markPaid(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        Gate::authorize('expenses.approve');

        $expense = Expense::where('school_id', $schoolId)->where('id', $id)->firstOrFail();
        $updated = Expense::where('school_id', $schoolId)->whereKey($expense->id)->where('status', 'approved')->update([
            'status' => 'paid',
        ]);
        abort_unless($updated === 1, 409, 'Only approved expenses can be marked as paid.');
        \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'expense_marked_paid', 'entity_type' => 'Expense', 'entity_id' => $expense->id, 'description' => $expense->title]);

        return back()->with('success', 'Expense marked as paid.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $expense = Expense::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $deleted = Expense::where('school_id', $schoolId)->whereKey($expense->id)->where('status', 'pending')->delete();
        abort_unless($deleted === 1, 409, 'Only pending expenses may be deleted.');

        return back()->with('success', 'Expense deleted successfully.');
    }
}