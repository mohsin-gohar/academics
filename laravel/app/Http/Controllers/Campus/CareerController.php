<?php

namespace App\Http\Controllers\Campus;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CareerController extends CampusController
{
    public function index()
    {
        $school = $this->school([...self::CAREERS,'student']);
        $student = auth()->user()->role === 'student' ? $this->student($school) : null;
        $today = now(self::ZONE)->toDateString();
        $cv = $student ? $this->table('student_cvs',$school)->where('student_id',$student->id)->first() : null;
        $posts = $this->table('career_posts',$school)->orderByRaw('CASE WHEN closed = 0 AND deadline >= ? THEN 0 ELSE 1 END',[$today])
            ->orderByDesc('id')->paginate(12);
        $applications = $this->table('career_applications',$school)->whereIn('post_id',$posts->pluck('id'))
            ->when($student,fn ($q) => $q->where('student_id',$student->id))
            ->select('post_id','status')->get()->groupBy('post_id');
        return view('campus.careers',compact('student','cv','posts','applications','today'));
    }

    public function save(Request $request)
    {
        $school = $this->school(['student']);
        $data = $request->validate(['summary'=>'required|string|max:600','skills'=>'required|string|max:800',
            'education'=>'required|string|max:1200','projects'=>'nullable|string|max:1600']);
        $student = $this->student($school);
        DB::table('student_cvs')->upsert([['school_id'=>$school,'student_id'=>$student->id]+$data],
            ['school_id','student_id'],array_keys($data));
        return back()->with('success','CV saved. Previous applications are unchanged.');
    }

    public function store(Request $request)
    {
        $school = $this->school(self::CAREERS);
        $data = $request->validate(['title'=>'required|string|max:120','company'=>'required|string|max:120',
            'description'=>'required|string|max:3000','deadline'=>'required|date_format:Y-m-d']);
        $this->reject($data['deadline'] < now(self::ZONE)->toDateString(),'Choose today or a later deadline.');
        DB::table('career_posts')->insert(['school_id'=>$school]+$data);
        return redirect()->route('campus.careers')->with('success','Job published.');
    }

    public function apply(Request $request, int $post)
    {
        $school = $this->school(['student']);
        $request->validate(['share'=>'accepted']);
        $student = $this->student($school);
        DB::transaction(function () use ($school,$student,$post) {
            $job = $this->table('career_posts',$school)->where('id',$post)->lockForUpdate()->firstOrFail();
            $this->reject($job->closed || $job->deadline < now(self::ZONE)->toDateString(),'Applications have closed.');
            $entry = ['school_id'=>$school,'post_id'=>$post,'student_id'=>$student->id];
            $this->reject(DB::table('career_applications')->where($entry)->exists(),'You already applied.');
            $cv = $this->table('student_cvs',$school)->where('student_id',$student->id)
                ->first(['summary','education','skills','projects']);
            $this->reject(! $cv,'Save your CV first.');
            $snapshot = ['name'=>$student->full_name,'email'=>auth()->user()->email] + (array) $cv;
            DB::table('career_applications')->insert($entry + [
                'snapshot'=>json_encode($snapshot, JSON_THROW_ON_ERROR), 'submitted_at'=>now(),
            ]);
        }, 3);
        return back()->with('success','Application submitted to your school.');
    }

    public function close(int $post)
    {
        $school = $this->school(self::CAREERS);
        abort_unless($this->table('career_posts',$school)->where('id',$post)->update(['closed'=>true]),404);
        return back()->with('success','Listing closed.');
    }

    public function applications(int $post)
    {
        $school = $this->school(self::CAREERS);
        $job = $this->table('career_posts',$school)->where('id',$post)->firstOrFail();
        $entries = $this->table('career_applications',$school)->where('post_id',$post)->orderByDesc('id')->paginate(15);
        return view('campus.applications',compact('job','entries'));
    }

    public function review(Request $request, int $application)
    {
        $school = $this->school(self::CAREERS);
        $data = $request->validate(['status'=>'required|in:Submitted,Shortlisted,Selected,Declined']);
        $entry = $this->table('career_applications',$school)->where('id',$application);
        abort_unless((clone $entry)->exists(),404);
        $entry->update($data);
        return back()->with('success','Application status updated.');
    }
}
