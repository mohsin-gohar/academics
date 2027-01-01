<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,School,SchoolEvent};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\InstitutionProfile;

class SchoolSettingsController extends Controller
{
    private function school(): int
    {
        $user=auth()->user();
        abort_unless($user->school_id && in_array($user->role,['school_admin','admin'],true),403);
        return $user->school_id;
    }
    public function index()
    {
        $id=$this->school();
        $school=School::findOrFail($id);
        $settings=DB::table('school_settings')->where('school_id',$id)->first();
        $events=SchoolEvent::where('school_id',$id)->orderByDesc('event_date')->paginate(20);
        $currencyLocked = InstitutionProfile::hasFinancialRecords($id);
        return view('school-admin.settings',compact('school','settings','events','currencyLocked'));
    }
    public function update(Request $request)
    {
        $id=$this->school();
        $data=$request->validate([
            'school_name'=>'required|string|max:150','school_phone'=>'nullable|string|max:20','school_address'=>'nullable|string|max:500',
            'motto'=>'nullable|string|max:255','website'=>'nullable|url:http,https|max:255',
            'institution_type'=>['nullable',Rule::in(array_keys(\App\Services\InstitutionProfile::TYPES))],
            'currency_code'=>['nullable',Rule::in(\App\Services\InstitutionProfile::CURRENCIES)],
            'grading_mode'=>['nullable',Rule::in(array_keys(\App\Services\InstitutionProfile::GRADING_MODES))],
            'attendance_mode'=>['nullable',Rule::in(array_keys(\App\Services\InstitutionProfile::ATTENDANCE_MODES))],
            'certificate_verification_public'=>'nullable|boolean',
            'primary_color'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],'secondary_color'=>['required','regex:/^#[0-9a-fA-F]{6}$/'],
            'public_page_title'=>'nullable|string|max:200','public_page_description'=>'nullable|string|max:5000',
        ]);
        DB::transaction(function() use($id,$data,$request) {
            $schoolUpdate = collect($data)->except(['public_page_title','public_page_description','certificate_verification_public'])->all();
            foreach (['institution_type', 'currency_code', 'grading_mode', 'attendance_mode'] as $nonNullable) {
                if (array_key_exists($nonNullable, $schoolUpdate) && $schoolUpdate[$nonNullable] === null) {
                    unset($schoolUpdate[$nonNullable]);
                }
            }
            if ($request->has('certificate_verification_public')) {
                $schoolUpdate['certificate_verification_public'] = $request->boolean('certificate_verification_public');
            }
            $school = School::lockForUpdate()->findOrFail($id);
            if (isset($schoolUpdate['currency_code'])
                && $schoolUpdate['currency_code'] !== InstitutionProfile::currency($school)
                && InstitutionProfile::hasFinancialRecords($id, true)) {
                throw ValidationException::withMessages([
                    'currency_code' => 'Currency cannot be changed after financial records exist. Existing amounts are not converted.',
                ]);
            }
            $school->update($schoolUpdate);
            $setting=collect($data)->only(['public_page_title','public_page_description','primary_color','secondary_color'])->all();
            $existing=DB::table('school_settings')->where('school_id',$id);
            if ($existing->exists()) $existing->update($setting+['updated_at'=>now()]);
            else DB::table('school_settings')->insert($setting+['school_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
            ActivityLog::create(['user_id'=>auth()->id(),'action'=>'school_public_profile_updated','entity_type'=>'School','entity_id'=>$id]);
        });
        return back()->with('success','School public profile updated.');
    }
    public function event(Request $request)
    {
        $id=$this->school();
        $data=$request->validate(['title'=>'required|string|max:200','event_type'=>['required',Rule::in(SchoolEvent::TYPES)],
            'description'=>'nullable|string|max:3000','event_date'=>'required|date_format:Y-m-d','end_date'=>'nullable|date_format:Y-m-d|after_or_equal:event_date',
            'is_holiday'=>'nullable|boolean','is_public'=>'nullable|boolean']);
        $event=SchoolEvent::create($data+['school_id'=>$id,'status'=>'Upcoming','created_by'=>auth()->id()]);
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>'school_event_created','entity_type'=>'SchoolEvent','entity_id'=>$event->id]);
        return back()->with('success','Calendar event saved.');
    }
    public function eventVisibility(Request $request,int $event)
    {
        $id=$this->school();
        $data=$request->validate(['is_public'=>'required|boolean']);
        $item=SchoolEvent::where('school_id',$id)->where('status','!=','Cancelled')->findOrFail($event);
        $item->update($data);
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>'school_event_visibility_updated','entity_type'=>'SchoolEvent','entity_id'=>$event]);
        return back()->with('success','Event visibility updated.');
    }
    public function cancelEvent(int $event)
    {
        $id=$this->school();
        $item=SchoolEvent::where('school_id',$id)->findOrFail($event);
        $item->update(['status'=>'Cancelled','is_public'=>false]);
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>'school_event_cancelled','entity_type'=>'SchoolEvent','entity_id'=>$event]);
        return back()->with('success','Event cancelled; history retained.');
    }
}
