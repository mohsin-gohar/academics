<?php
namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\{Invoice,Payment,Student};
use App\Services\DashboardInsights;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class PortalFeesController extends Controller
{
    private function school(Request $r):int
    {
        abort_unless($r->user()->school_id,403);return (int)$r->user()->school_id;
    }
    private function scope(Request $r):Builder
    {
        $sid=$this->school($r);$u=$r->user();
        $query=Invoice::where('school_id',$sid)->whereIn('status',['unpaid','overdue','paid']);
        if($u->role==='student'){
            $students=Student::where('school_id',$sid)->where('user_id',$u->id)->active()->limit(2)->get(['id']);
            abort_if($students->count()>1,409);$query->whereIn('student_id',$students->pluck('id'));
        }elseif($u->role==='parent'){
            $query->whereHas('student',fn($q)=>$q->where('school_id',$sid)->whereHas('parentStudent',fn($q)=>$q->where('school_id',$sid)->where('parent_id',$u->id)));
        }else{
            abort_unless(in_array($u->role,['school_admin','admin','accountant'],true)&&$u->can('fees.manage'),403);
        }
        return $query->whereHas('student',fn($q)=>$q->where('school_id',$sid));
    }
    public function statement(Request $r)
    {
        abort_unless($r->routeIs('student.fees') ? $r->user()->role==='student' : (in_array($r->user()->role,['school_admin','admin','accountant'],true)&&$r->user()->can('fees.manage')),403);
        $sid=$this->school($r);$manage=$r->user()->role!=='student';
        $data=$r->validate(['month'=>'nullable|date_format:Y-m']);$month=$data['month']??null;
        $scope=$this->scope($r);
        $invoices=(clone $scope)->with(['student'=>fn($q)=>$q->where('school_id',$sid),'payments'=>fn($q)=>$q->where('school_id',$sid)->orderBy('payment_date'),'installments'=>fn($q)=>$q->where('school_id',$sid)]);
        $receipts=Payment::where('school_id',$sid)->whereIn('invoice_id',(clone $scope)->select('id'))
            ->with(['invoice'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','invoice_number')]);
        if($month){
            $first=Carbon::createFromFormat('!Y-m',$month)->startOfMonth();$after=$first->copy()->addMonth();
            $invoices->where('issued_at','>=',$first)->where('issued_at','<',$after);
            $receipts->whereDate('payment_date','>=',$first)->whereDate('payment_date','<',$after);
        }
        $invoiced=(float) ((clone $invoices)->selectRaw('COALESCE(SUM(CASE WHEN amount > COALESCE(discount_amount,0) THEN amount - COALESCE(discount_amount,0) ELSE 0 END), 0) as net_total')->value('net_total') ?? 0);$received=(clone $receipts)->sum('amount');
        $studentIds=$manage?null:Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->pluck('id')->all();
        $outstanding=app(DashboardInsights::class)->outstanding($sid,$studentIds);
        $invoices=$invoices->orderByDesc('issued_at')->orderByDesc('id')->paginate(15,['*'],'invoice_page')->withQueryString();
        $receipts=$receipts->orderByDesc('payment_date')->orderByDesc('id')->paginate(15,['*'],'receipt_page')->withQueryString();
        return view('finance.fee-statement',compact('manage','month','invoices','receipts','invoiced','received','outstanding'));
    }
    public function voucher(Request $r,int $id)
    {
        $sid=$this->school($r);$invoice=$this->scope($r)->whereKey($id)
            ->with(['school'=>fn($q)=>$q->whereKey($sid),'student'=>fn($q)=>$q->where('school_id',$sid),'payments'=>fn($q)=>$q->where('school_id',$sid)->orderBy('payment_date'),'installments'=>fn($q)=>$q->where('school_id',$sid)])->firstOrFail();
        return view('finance.print-document',['invoice'=>$invoice,'payment'=>null]);
    }
    public function receipt(Request $r,int $id)
    {
        $sid=$this->school($r);
        $payment=Payment::where('school_id',$sid)->whereIn('invoice_id',$this->scope($r)->select('id'))->whereKey($id)->firstOrFail();
        $invoice=$this->scope($r)->whereKey($payment->invoice_id)
            ->with(['school'=>fn($q)=>$q->whereKey($sid),'student'=>fn($q)=>$q->where('school_id',$sid),'payments'=>fn($q)=>$q->where('school_id',$sid)])->firstOrFail();
        return view('finance.print-document',compact('invoice','payment'));
    }
}
