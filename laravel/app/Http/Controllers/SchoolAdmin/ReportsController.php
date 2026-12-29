<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{Attendance,ClassMembership,Course,Enrollment,Expense,Invoice,Payment,Student,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReportsController extends Controller
{
    private function data(Request $request): array
    {
        $user=$request->user();
        abort_unless($user->school_id && in_array($user->role,['school_admin','admin','principal','accountant'],true),403);
        $school=$user->school_id;
        $input=$request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from']);
        $from=$input['from']??today()->startOfMonth()->toDateString();
        $to=$input['to']??today()->toDateString();
        abort_if($from>$to,422);
        $rows=[];
        if ($user->role!=='accountant') {
            $rows[]=['Current school','Active student records',Student::where('school_id',$school)->active()->count(),'count'];
            $rows[]=['Current school','Active teacher accounts',User::where('school_id',$school)->where('role','teacher')->where('is_active',true)->count(),'count'];
            $rows[]=['Current school','Active courses',Course::where('school_id',$school)->active()->count(),'count'];
            $rows[]=['Current school','Current class memberships',ClassMembership::where('school_id',$school)->current()->whereHas('student',fn($q)=>$q->where('school_id',$school)->active())->whereHas('classModel',fn($q)=>$q->where('school_id',$school))->count(),'count'];
            $rows[]=['Current school','Active course enrollments',Enrollment::where('school_id',$school)->active()->whereHas('student',fn($q)=>$q->where('school_id',$school))->whereHas('course',fn($q)=>$q->where('school_id',$school))->count(),'count'];
            $counts=Attendance::where('school_id',$school)->whereHas('student',fn($q)=>$q->where('school_id',$school))->whereDate('attendance_date','>=',$from)->whereDate('attendance_date','<=',$to)
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status');
            foreach (['present','late','absent','excused'] as $status) $rows[]=['Selected date range','Attendance records: '.$status,(int)($counts[$status]??0),'count'];
        }
        if (Gate::allows('fees.manage')) {
            // Separate recorded cash receipt totals from current outstanding balances.
            $payment=Payment::where('school_id',$school)->whereHas('invoice',fn($q)=>$q->where('school_id',$school)->whereHas('student',fn($s)=>$s->where('school_id',$school)));
            $rows[]=['Selected date range','Recorded offline receipts',number_format((float)$payment->whereDate('payment_date','>=',$from)->whereDate('payment_date','<=',$to)->sum('amount'),2,'.',''),'recorded amount'];
            $balanceCents=0;
            Invoice::where('school_id',$school)->whereIn('status',['unpaid','overdue'])->whereHas('student',fn($q)=>$q->where('school_id',$school))
                ->with(['payments'=>fn($q)=>$q->where('school_id',$school)])->chunkById(250,function($invoices) use(&$balanceCents) {
                    foreach($invoices as $invoice) $balanceCents+=(int)round($invoice->balance*100);
                });
            $rows[]=['Current school','Outstanding invoice balance',number_format($balanceCents/100,2,'.',''),'recorded amount'];
        }
        if (Gate::allows('expenses.manage')) {
            foreach(['pending','approved','paid','rejected'] as $status) {
                $amount=Expense::where('school_id',$school)->whereDate('expense_date','>=',$from)->whereDate('expense_date','<=',$to)->where('status',$status)->sum('amount');
                $rows[]=['Selected date range','Expense amount: '.$status,number_format((float)$amount,2,'.',''),'recorded amount'];
            }
        }
        return compact('rows','from','to');
    }
    public function index(Request $request)
    {
        return view('school-admin.reports',$this->data($request));
    }
    public function export(Request $request)
    {
        $data=$this->data($request);
        // All labels are fixed literals, values numeric; neutralize future formula-like strings too.
        $safe=fn($cell)=>is_string($cell)&&preg_match('/^[\s\x00-\x1f]*[=+@-]/u',$cell) ? "'".$cell : $cell;
        return response()->streamDownload(function() use($data,$safe) {
            $output=fopen('php://output','w');
            fputcsv($output,['From',$data['from'],'To',$data['to']],',','"','');
            fputcsv($output,['Scope','Metric','Value','Unit'],',','"','');
            foreach($data['rows'] as $row) fputcsv($output,array_map($safe,$row),',','"','');
            fclose($output);
        },'school-report.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
