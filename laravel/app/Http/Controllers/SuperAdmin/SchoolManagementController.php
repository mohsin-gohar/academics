<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, School, SchoolGroup};
use App\Services\SchoolAccountProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchoolManagementController extends Controller
{
    private function allow(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
    }

    private function log(string $action, int $id): void
    {
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>$action,'entity_type'=>'School','entity_id'=>$id,'description'=>$action]);
    }

    public function index()
    {
        $this->allow();
        $schools=School::withCount(['users','students'])->orderBy('school_name')->paginate(20);
        $groups=SchoolGroup::orderBy('name')->get();
        return view('super-admin.schools',compact('schools','groups'));
    }

    public function store(Request $request)
    {
        $this->allow();
        $request->merge(['school_code'=>is_string($request->school_code)?Str::upper(trim($request->school_code)):$request->school_code,
            'school_email'=>is_string($request->school_email)?Str::lower(trim($request->school_email)):$request->school_email,
            'admin_email'=>is_string($request->admin_email)?Str::lower(trim($request->admin_email)):$request->admin_email]);
        $data=$request->validate([
            'school_name'=>'required|string|max:150','school_code'=>'required|alpha_dash:ascii|max:20|unique:schools,school_code',
            'institution_type'=>'nullable|in:school,college,university,center',
            'currency_code'=>'nullable|in:PKR,USD,EUR,GBP,AED,SAR,INR,CAD,AUD',
            'grading_mode'=>'nullable|in:percentage,gpa_4,competency',
            'attendance_mode'=>'nullable|in:daily,course,both',
            'school_email'=>'required|email|max:150|unique:schools,school_email','school_phone'=>'nullable|string|max:20','school_address'=>'nullable|string|max:500',
            'owner_name'=>'required|string|max:100','admin_email'=>'required|email|max:150|unique:users,email',
            'group_id'=>'nullable|integer|exists:school_groups,id',
        ]);
        DB::transaction(function() use($data) {
            $group=isset($data['group_id']) ? SchoolGroup::lockForUpdate()->findOrFail($data['group_id']) : null;
            $type=\App\Services\InstitutionProfile::normalizeType($data['institution_type'] ?? 'school');
            $defaults=\App\Services\InstitutionProfile::defaultsForType($type);
            $school=School::create(collect($data)->except(['admin_email','group_id','institution_type','currency_code','grading_mode','attendance_mode'])->all()+[
                'institution_type'=>$type,
                'currency_code'=>strtoupper((string)($data['currency_code'] ?? 'PKR')),
                'grading_mode'=>$data['grading_mode'] ?? $defaults['grading_mode'],
                'attendance_mode'=>$data['attendance_mode'] ?? $defaults['attendance_mode'],
                'status'=>'trial','is_active'=>true,'plan'=>'basic','subscription_plan'=>'basic','trial_ends_at'=>now()->addDays(30),
            ]);
            SchoolAccountProvisioner::create($school->id,$data['owner_name'],$data['admin_email'],'school_admin');
            if ($group) $group->branches()->attach($school->id);
            $this->log('school_onboarded',$school->id);
        });
        return back()->with('success','School and administrator created. The administrator must request a password reset using their account email. No email sent automatically.');
    }

    public function access(Request $request,int $id)
    {
        $this->allow();
        $data=$request->validate(['status'=>'required|in:active,trial,suspended,disabled']);
        DB::transaction(function() use($id,$data) {
            $school=School::lockForUpdate()->findOrFail($id);
            if ($data['status']==='trial' && (! $school->trial_ends_at || $school->trial_ends_at->isPast())) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'No valid existing trial. Do not silently extend an expired trial.']);
            }
            $enabled=in_array($data['status'],['active','trial'],true);
            if ($school->status===$data['status'] && $school->is_active===$enabled) return;
            $school->update(['status'=>$data['status'],'is_active'=>$enabled]);
            // Invalidate cached credentials on suspension, including remember-me.
            if (!$enabled) $school->users()->where('role','!=','super_admin')->update(['session_version'=>Str::random(20),'remember_token'=>null]);
            $this->log('school_access_'.$data['status'],$school->id);
        });
        return back()->with('success','Access status updated. Billing/subscription records were not changed.');
    }
}
