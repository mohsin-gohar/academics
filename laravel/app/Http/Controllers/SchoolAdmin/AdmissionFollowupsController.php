<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, AdmissionApplication, AdmissionFollowup, AdmissionFollowupNote, School, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AdmissionFollowupsController extends Controller
{
    private function school(Request $r): int
    {
        abort_unless($r->user()->school_id && $r->user()->can('students.manage') && in_array($r->user()->role,['school_admin','admin','principal'],true),403);
        return (int)$r->user()->school_id;
    }
    private function lockSchool(Request $r,int $sid): void
    {
        $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible() && User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
    }
    private function item(int $sid,int $id): AdmissionFollowup
    {
        return AdmissionFollowup::where('school_id',$sid)->whereKey($id)->lockForUpdate()->firstOrFail();
    }
    private function owners(int $sid)
    {
        return User::where('school_id',$sid)->where('is_active',true)->whereIn('role',AdmissionFollowup::OWNER_ROLES);
    }
    private function audit(Request $r,AdmissionFollowup $lead,string $event,?string $note=null): void
    {
        AdmissionFollowupNote::create(['school_id'=>$lead->school_id,'followup_id'=>$lead->id,'actor_id'=>$r->user()->id,'event'=>$event,'note'=>$note]);
        ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'admission_followup.'.$event,'entity_type'=>'admission_followup','entity_id'=>$lead->id,'description'=>'Admissions follow-up workflow updated.']);
    }
    public function index(Request $r)
    {
        $sid=$this->school($r);
        $data=$r->validate(['filter'=>'nullable|in:due,unassigned,open,converted,closed','q'=>'nullable|string|max:100']);
        $filter=$data['filter']??null;$search=trim($data['q']??'');
        $base=AdmissionFollowup::where('school_id',$sid);
        $open=(clone $base)->whereIn('status',AdmissionFollowup::OPEN_STATUSES);
        $counts=['open'=>(clone $open)->count(),'due'=>(clone $open)->whereDate('next_followup_on','<=',today())->count(),'unassigned'=>(clone $base)->needsAssignment()->count(),'converted'=>(clone $base)->where('status','converted')->count()];
        $leads=(clone $base)->with([
            'owner'=>fn($q)=>$q->where('school_id',$sid)->select(['id','full_name','school_id','is_active','role']),
            'application'=>fn($q)=>$q->where('school_id',$sid)->select(['id','school_id','applicant_name','status']),
            'notes'=>fn($q)=>$q->where('school_id',$sid)->latest('id')->limit(5),
        ])->when($filter==='due',fn($q)=>$q->whereIn('status',AdmissionFollowup::OPEN_STATUSES)->whereDate('next_followup_on','<=',today()))
          ->when($filter==='unassigned',fn($q)=>$q->needsAssignment())
          ->when($filter==='open',fn($q)=>$q->whereIn('status',AdmissionFollowup::OPEN_STATUSES))
          ->when(in_array($filter,['converted','closed'],true),fn($q)=>$q->where('status',$filter))
          ->when($search!=='',fn($q)=>$q->where(fn($q)=>$q->where('contact_name','like','%'.$search.'%')->orWhere('contact_email','like','%'.$search.'%')->orWhere('interest','like','%'.$search.'%')))
          ->latest('id')->paginate(15)->withQueryString();
        $owners=$this->owners($sid)->orderBy('full_name')->get(['id','full_name']);
        // Recent eligible applications are shown; staff may enter an exact existing application ID.
        $applications=AdmissionApplication::where('school_id',$sid)->whereIn('status',['submitted','under_review','accepted'])->latest('id')->limit(100)->get(['id','applicant_name','status']);
        return view('school-admin.admission-followups',compact('leads','counts','owners','applications','filter','search'));
    }
    public function store(Request $r)
    {
        $sid=$this->school($r);
        $data=$r->validate(['contact_name'=>'required|string|max:100','contact_email'=>'nullable|email|required_without:contact_phone|max:150','contact_phone'=>'nullable|string|required_without:contact_email|max:30','interest'=>'nullable|string|max:150']);
        if(!empty($data['contact_email']))$data['contact_email']=Str::lower(trim($data['contact_email']));
        DB::transaction(function()use($r,$sid,$data){
            $this->lockSchool($r,$sid);
            $lead=AdmissionFollowup::create($data+['school_id'=>$sid,'created_by'=>$r->user()->id,'source'=>'manual','status'=>'open']);
            $this->audit($r,$lead,'created');
        });
        return back()->with('success','Follow-up recorded. No message sent.');
    }
    public function fromContact(Request $r,int $id)
    {
        $sid=$this->school($r);
        abort_unless(in_array($r->user()->role,['school_admin','admin'],true),403);
        DB::transaction(function()use($r,$sid,$id){
            $this->lockSchool($r,$sid);
            $contact=DB::table('contact_messages')->where('school_id',$sid)->where('id',$id)->lockForUpdate()->first();
            abort_unless($contact,404);
            if(AdmissionFollowup::where('school_id',$sid)->where('contact_message_id',$id)->exists())return;
            $lead=AdmissionFollowup::create(['school_id'=>$sid,'contact_message_id'=>$id,'contact_name'=>$contact->name,'contact_email'=>Str::lower(trim($contact->email)),'interest'=>Str::limit($contact->subject,150,''),'source'=>'contact_inbox','status'=>'open','created_by'=>$r->user()->id]);
            $this->audit($r,$lead,'from_contact');
        });
        return redirect()->route('admission-followups.index')->with('success','Campus inquiry linked to follow-up desk. It has not become a student or application.');
    }
    public function update(Request $r,int $id)
    {
        $sid=$this->school($r);
        $data=$r->validate(['owner_id'=>['nullable','regex:/^(?:keep|[1-9][0-9]*)$/D'],'next_followup_on'=>'nullable|date_format:Y-m-d','status'=>'required|in:open,contacted,waiting,closed','note'=>'nullable|string|max:1000']);
        DB::transaction(function()use($r,$sid,$id,$data){
            $this->lockSchool($r,$sid);$lead=$this->item($sid,$id);
            if($lead->status==='converted')throw ValidationException::withMessages(['status'=>'A converted follow-up is retained as history.']);
            $oldOwner=$lead->owner_id;
            $ownerId=$oldOwner;
            if(array_key_exists('owner_id',$data) && $data['owner_id']!=='keep'){
                $ownerId=$data['owner_id']===null ? null : (int)$data['owner_id'];
                if($ownerId!==null&&!$this->owners($sid)->whereKey($ownerId)->exists())throw ValidationException::withMessages(['owner_id'=>'Choose an active authorized staff member of this campus.']);
            }
            if($data['status']==='waiting'&&empty($data['next_followup_on']))throw ValidationException::withMessages(['next_followup_on'=>'Waiting follow-ups need a next date.']);
            $lead->update(['owner_id'=>$ownerId,'next_followup_on'=>$data['status']==='closed'?null:($data['next_followup_on']??null),'status'=>$data['status']]);
            if((string)$oldOwner!==(string)$ownerId){
                $this->audit($r,$lead,'owner_changed','Owner changed from '.($oldOwner===null?'unassigned':'#'.$oldOwner).' to '.($ownerId===null?'unassigned':'#'.$ownerId).'.');
            }
            $this->audit($r,$lead,'updated',$data['note']??null);
        });
        return back()->with('success','Follow-up updated.');
    }
    public function convert(Request $r,int $id)
    {
        $sid=$this->school($r);
        $data=$r->validate(['existing_application_id'=>'nullable|integer','applicant_name'=>'nullable|required_without:existing_application_id|string|max:100','applicant_email'=>'nullable|required_without:existing_application_id|email|max:150','guardian_name'=>'nullable|string|max:100','guardian_phone'=>'nullable|string|max:20','class_interest'=>'nullable|string|max:100']);
        DB::transaction(function()use($r,$sid,$id,$data){
            $this->lockSchool($r,$sid);$lead=$this->item($sid,$id);
            if($lead->status==='converted'){
                abort_unless($lead->application_id && AdmissionApplication::where('school_id',$sid)->whereKey($lead->application_id)->exists(),409);
                if(!empty($data['existing_application_id'])&&(int)$data['existing_application_id']!==(int)$lead->application_id)throw ValidationException::withMessages(['existing_application_id'=>'This follow-up is already linked.']);
                return;
            }
            if(!in_array($lead->status,AdmissionFollowup::OPEN_STATUSES,true))throw ValidationException::withMessages(['status'=>'Reopen this follow-up before linking an application.']);
            if(!empty($data['existing_application_id'])){
                $app=AdmissionApplication::where('school_id',$sid)->whereIn('status',['submitted','under_review','accepted'])->whereKey($data['existing_application_id'])->lockForUpdate()->firstOrFail();
                if(AdmissionFollowup::where('school_id',$sid)->where('application_id',$app->id)->exists())throw ValidationException::withMessages(['existing_application_id'=>'This application already has a follow-up link.']);
            }else{
                $email=Str::lower(trim($data['applicant_email']));
                if(AdmissionApplication::where('school_id',$sid)->where('applicant_email',$email)->whereIn('status',['submitted','under_review','accepted','enrolled'])->exists())throw ValidationException::withMessages(['applicant_email'=>'An active or enrolled application already exists. Link the correct existing application if eligible.']);
                $app=AdmissionApplication::create(['school_id'=>$sid,'created_by'=>$r->user()->id,'applicant_name'=>$data['applicant_name'],'applicant_email'=>$email,'guardian_name'=>$data['guardian_name']??null,'guardian_phone'=>$data['guardian_phone']??null,'class_interest'=>$data['class_interest']??null,'status'=>'submitted']);
            }
            $lead->update(['application_id'=>$app->id,'status'=>'converted','next_followup_on'=>null]);
            $this->audit($r,$lead,'application_linked');
        });
        return back()->with('success','Application linked. Enrollment remains a separate approved step; no accounts or messages created.');
    }
}
