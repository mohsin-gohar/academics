<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, ParentStudent, School, Student, User};
use App\Services\SchoolAccountProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Password};
use Illuminate\Support\Str;

class AccountsController extends Controller
{
    private const ROLES=['principal','accountant','hr_manager','librarian','transport_manager','teacher','parent'];
    private function school(): int
    {
        $user=auth()->user();
        abort_unless(in_array($user->role,['school_admin','admin'],true) && $user->school_id,403);
        return $user->school_id;
    }
    private function log(string $action,string $type,int $id): void
    {
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>$action,'entity_type'=>$type,'entity_id'=>$id,'description'=>$action]);
    }
    public function index()
    {
        $school=$this->school();
        $accounts=User::where('school_id',$school)->whereIn('role',array_merge(self::ROLES,['student']))->orderBy('full_name')->paginate(30, ['*'], 'accounts_page')->withQueryString();
        $parents=User::where('school_id',$school)->where('role','parent')->where('is_active',true)->orderBy('full_name')->get();
        $students=Student::where('school_id',$school)->active()->orderBy('full_name')->get();
        $links=ParentStudent::where('school_id',$school)->whereHas('parent',fn($q)=>$q->where('school_id',$school)->where('role','parent'))
            ->whereHas('student',fn($q)=>$q->where('school_id',$school))->with(['parent','student'])->latest('id')->paginate(30,['*'],'links_page')->withQueryString();
        $roles=self::ROLES;
        return view('school-admin.accounts',compact('accounts','parents','students','links','roles'));
    }
    public function store(Request $request)
    {
        $school=$this->school();
        $request->merge(['email'=>is_string($request->email)?Str::lower(trim($request->email)):$request->email]);
        $data=$request->validate(['full_name'=>'required|string|max:100','email'=>'required|email|max:150|unique:users,email','role'=>'required|in:'.implode(',',self::ROLES)]);
        DB::transaction(function() use($school,$data) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $user=SchoolAccountProvisioner::create($school,$data['full_name'],$data['email'],$data['role']);
            $this->log('school_account_provisioned','User',$user->id);
        });
        return back()->with('success','Account created. Ask the account holder to use Forgot Password with their verified email. No email sent automatically.');
    }
    public function access(Request $request,int $id)
    {
        $school=$this->school();
        $data=$request->validate(['is_active'=>'required|boolean']);
        DB::transaction(function() use($school,$id,$data) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $target=User::where('school_id',$school)->whereIn('role',array_merge(self::ROLES,['student']))->lockForUpdate()->findOrFail($id);
            $enabled=(bool)$data['is_active'];
            if ($target->role==='student' && $enabled && !Student::where('school_id',$school)->where('user_id',$target->id)->active()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['is_active'=>'The linked student record must be active.']);
            }
            if ($target->is_active===$enabled) return;
            $target->forceFill(['is_active'=>$enabled,'session_version'=>Str::random(20),'remember_token'=>null])->save();
            Password::broker()->deleteToken($target);
            $this->log($enabled?'school_account_enabled':'school_account_disabled','User',$id);
        });
        return back()->with('success','Account access updated. Academic and employment records retained.');
    }
    public function link(Request $request)
    {
        $school=$this->school();
        $data=$request->validate(['parent_id'=>'required|integer','student_id'=>'required|integer','relationship'=>'required|string|max:50','verified_guardian'=>'accepted']);
        DB::transaction(function() use($school,$data) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $parent=User::where('school_id',$school)->where('role','parent')->where('is_active',true)->findOrFail($data['parent_id']);
            $student=Student::where('school_id',$school)->active()->findOrFail($data['student_id']);
            $existing=ParentStudent::where('school_id',$school)->where('parent_id',$parent->id)->where('student_id',$student->id)->first();
            if ($existing) return;
            $link=ParentStudent::create(['school_id'=>$school,'parent_id'=>$parent->id,'student_id'=>$student->id,'relationship'=>$data['relationship'],'is_primary'=>false]);
            $this->log('guardian_access_granted','ParentStudent',$link->id);
        });
        return back()->with('success','Parent access granted to the selected child.');
    }
    public function unlink(int $id)
    {
        $school=$this->school();
        DB::transaction(function() use($school,$id) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $link=ParentStudent::where('school_id',$school)->whereHas('parent',fn($q)=>$q->where('school_id',$school)->where('role','parent'))
                ->whereHas('student',fn($q)=>$q->where('school_id',$school))->findOrFail($id);
            // Audit retains both identifiers after the access grant is removed.
            ActivityLog::create(['user_id'=>auth()->id(),'action'=>'guardian_access_revoked','entity_type'=>'ParentStudent','entity_id'=>$id,
                'description'=>'Revoked parent ID '.$link->parent_id.' for student ID '.$link->student_id.'.']);
            $link->delete();
        });
        return back()->with('success','Parent access revoked.');
    }
}
