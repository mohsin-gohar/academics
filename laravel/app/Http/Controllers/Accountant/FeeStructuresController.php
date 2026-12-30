<?php

namespace App\Http\Controllers\Accountant;

use App\Http\Controllers\Controller;
use App\Models\{AcademicProgram, ActivityLog, ClassMembership, FeeStructure, Invoice, InvoiceInstallment, School, SchoolClass, Student};
use App\Services\{InAppNotifier, InstitutionProfile};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};
use Illuminate\View\View;

class FeeStructuresController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('fees.manage');
        $schoolId = (int) $request->user()->school_id;
        $school = School::findOrFail($schoolId);
        $currency = InstitutionProfile::currency($school);
        $labels = InstitutionProfile::labels($school);

        $structures = FeeStructure::where('school_id', $schoolId)
            ->withCount('invoices')
            ->orderByDesc('is_active')
            ->orderBy('title')
            ->get();
        $classes = SchoolClass::where('school_id', $schoolId)->active()->orderBy('class_name')->get();
        $programs = AcademicProgram::where('school_id', $schoolId)->active()->orderBy('program_name')->get();

        return view('accountant.fee-structures', compact('school', 'currency', 'labels', 'structures', 'classes', 'programs'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('fees.manage');
        $user = $request->user();
        $schoolId = (int) $user->school_id;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'frequency' => ['required', Rule::in(FeeStructure::FREQUENCIES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $structure = FeeStructure::create($data + [
            'school_id' => $schoolId,
            'is_active' => true,
            'created_by' => $user->id,
        ]);
        ActivityLog::create(['user_id' => $user->id, 'action' => 'fee_structure_created', 'entity_type' => 'FeeStructure', 'entity_id' => $structure->id, 'description' => $structure->title]);

        return back()->with('success', 'Fee structure created.');
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('fees.manage');
        $schoolId = (int) $request->user()->school_id;
        $structure = FeeStructure::where('school_id', $schoolId)->findOrFail($id);
        $structure->update(['is_active' => ! $structure->is_active]);
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'fee_structure_toggled', 'entity_type' => 'FeeStructure', 'entity_id' => $structure->id, 'description' => $structure->is_active ? 'activated' : 'archived']);

        return back()->with('success', 'Fee structure status updated.');
    }

    public function bulkInvoice(Request $request): RedirectResponse
    {
        Gate::authorize('fees.manage');
        $user = $request->user();
        $schoolId = (int) $user->school_id;

        $data = $request->validate([
            'fee_structure_id' => ['required', 'integer'],
            'target_type' => ['required', 'in:all,class,program'],
            'class_id' => ['nullable', 'required_if:target_type,class', 'integer'],
            'program_id' => ['nullable', 'required_if:target_type,program', 'integer'],
            'invoice_title' => ['nullable', 'string', 'max:255'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'discount_reason' => ['nullable', 'string', 'max:150'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $structure = FeeStructure::where('school_id', $schoolId)->active()->findOrFail($data['fee_structure_id']);
        $grossCents = (int) round((float) $structure->amount * 100);
        $discountCents = (int) round((float) ($data['discount_amount'] ?? 0) * 100);
        if ($discountCents >= $grossCents) {
            throw ValidationException::withMessages(['discount_amount' => 'Discount must be less than the fee amount.']);
        }

        $studentsQuery = Student::where('school_id', $schoolId)->active();
        if ($data['target_type'] === 'class') {
            $class = SchoolClass::where('school_id', $schoolId)->active()->findOrFail($data['class_id']);
            $memberIds = ClassMembership::where('school_id', $schoolId)->where('class_id', $class->id)->current()->pluck('student_id');
            $studentsQuery->whereIn('id', $memberIds);
        } elseif ($data['target_type'] === 'program') {
            $program = AcademicProgram::where('school_id', $schoolId)->active()->findOrFail($data['program_id']);
            $studentsQuery->where('program_id', $program->id);
        }

        $students = $studentsQuery->get();
        if ($students->isEmpty()) {
            return back()->withErrors(['target_type' => 'No active students found for the selected target group.']);
        }

        $installmentsCount = (int) ($data['installments_count'] ?? 1);
        $title = trim((string) ($data['invoice_title'] ?? '')) ?: $structure->title;
        $created = 0;
        $notifyUsers = [];

        DB::transaction(function () use ($schoolId, $structure, $students, $title, $data, $user, $grossCents, $discountCents, $installmentsCount, &$created, &$notifyUsers) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $firstDue = \Illuminate\Support\Carbon::parse($data['due_date']);
            $netCents = $grossCents - $discountCents;
            $baseCents = intdiv($netCents, $installmentsCount);
            $remainder = $netCents % $installmentsCount;

            foreach ($students as $student) {
                $invoice = Invoice::create([
                    'school_id' => $schoolId,
                    'student_id' => $student->id,
                    'fee_structure_id' => $structure->id,
                    'invoice_number' => 'INV-'.Str::upper(Str::random(24)),
                    'title' => $title,
                    'amount' => $structure->amount,
                    'discount_amount' => number_format($discountCents / 100, 2, '.', ''),
                    'discount_reason' => $data['discount_reason'] ?? null,
                    'due_date' => $data['due_date'],
                    'issued_at' => now(),
                    'status' => 'unpaid',
                    'created_by' => $user->id,
                ]);

                if ($installmentsCount > 1) {
                    for ($i = 1; $i <= $installmentsCount; $i++) {
                        $partCents = $baseCents + ($i === 1 ? $remainder : 0);
                        InvoiceInstallment::create([
                            'school_id' => $schoolId,
                            'invoice_id' => $invoice->id,
                            'installment_number' => $i,
                            'title' => "Installment {$i} of {$installmentsCount}",
                            'amount' => number_format($partCents / 100, 2, '.', ''),
                            'due_date' => $firstDue->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                            'status' => 'pending',
                        ]);
                    }
                }

                $created++;
                if ($student->user_id) {
                    $notifyUsers[] = (int) $student->user_id;
                }
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'bulk_invoices_generated',
                'entity_type' => 'FeeStructure',
                'entity_id' => $structure->id,
                'description' => "Issued {$created} invoices for {$title}",
            ]);
        });

        InAppNotifier::send(
            $schoolId,
            $notifyUsers,
            'New fee invoice issued',
            "{$title} due {$data['due_date']}.",
            route('student.fees'),
            'fa-file-invoice-dollar',
            'warning'
        );

        return redirect()->route('accountant.finance-desk')->with('success', "Generated {$created} invoice(s) successfully.");
    }
}
