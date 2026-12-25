<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class AnnouncementsController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $announcements = Announcement::where('school_id', $schoolId)
            ->with('createdBy')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('school-admin.announcements.index', compact('user', 'announcements'));
    }

    public function create(): View
    {
        $user = Auth::user();
        return view('school-admin.announcements.create', compact('user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string'],
            'target_roles' => ['required', 'in:all,student,parent,teacher'],
            'priority' => ['required', 'in:Low,Normal,High,Urgent'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $schoolId, $user) {
            $announcement = Announcement::create([
                'school_id'=>$schoolId, 'created_by'=>$user->id, 'is_active'=>true,
                ...$request->only('title', 'content', 'target_roles', 'priority'),
            ]);
            User::where('school_id', $schoolId)->where('is_active', true)
                ->when($announcement->target_roles !== 'all', fn ($q) => $q->where('role', $announcement->target_roles))
                ->select('id')->chunkById(250, function ($users) use ($announcement, $schoolId) {
                    \App\Models\Notification::insert($users->map(fn ($recipient) => [
                        'school_id'=>$schoolId, 'user_id'=>$recipient->id, 'title'=>$announcement->title,
                        'message'=>$announcement->content, 'created_at'=>now(), 'updated_at'=>now(),
                    ])->all());
                });
        });

        return back()->with('success', 'Announcement posted successfully.');
    }
}