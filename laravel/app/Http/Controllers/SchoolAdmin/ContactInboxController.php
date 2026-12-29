<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

class ContactInboxController extends Controller
{
    private function inbox()
    {
        $user=auth()->user();
        // Platform inquiries are school_id NULL; school administrators only see their own inbox.
        abort_unless($user->isSuperAdmin() || ($user->school_id && in_array($user->role,['school_admin','admin'],true)),403);
        return DB::table('contact_messages')->when($user->isSuperAdmin(),fn($q)=>$q->whereNull('school_id'),fn($q)=>$q->where('school_id',$user->school_id));
    }
    public function index()
    {
        $messages=$this->inbox()->latest('id')->paginate(20);
        return view('school-admin.contact-inbox',compact('messages'));
    }
    public function handled(int $id)
    {
        DB::transaction(function() use($id){
            $message=$this->inbox()->where('id',$id)->lockForUpdate()->first();
            abort_unless($message,404);
            if ($message->status==='new') {
                $this->inbox()->where('id',$id)->update(['status'=>'handled','updated_at'=>now()]);
                ActivityLog::create(['user_id'=>auth()->id(),'action'=>'contact_inquiry_handled','entity_type'=>'ContactMessage','entity_id'=>$id]);
            }
        });
        return back()->with('success','Inquiry marked handled. No reply was sent.');
    }
}
