<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Notification;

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
            'content' => ['required', 'string', 'max:5000'],
            'target_roles' => ['required', 'in:all,student,parent,teacher'],
            'priority' => ['required', 'in:Low,Normal,High,Urgent'],
        ]);

        DB::transaction(function () use ($request, $schoolId, $user) {
            $announcement = Announcement::create([
                'school_id' => $schoolId, 'title' => $request->title, 'content' => $request->content,
                'target_roles' => $request->target_roles, 'priority' => $request->priority,
                'is_active' => true, 'created_by' => $user->id,
            ]);
            $recipients = User::where('school_id', $schoolId)->where('is_active', true)->where('role', '!=', 'super_admin');
            if ($announcement->target_roles !== 'all') {
                $recipients->where('role', $announcement->target_roles);
            }
            $recipients->select('id')->chunkById(500, function ($users) use ($announcement, $schoolId) {
                $now = now();
                Notification::insert($users->map(fn ($recipient) => [
                    'school_id' => $schoolId, 'user_id' => $recipient->id,
                    'title' => $announcement->title, 'message' => $announcement->content,
                    'icon' => 'fa-bullhorn', 'color' => 'primary', 'is_read' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            });
        });

        return back()->with('success', 'Announcement posted successfully.');
    }
    public function archive(string $id)
    {
        $announcement = Announcement::where('school_id', Auth::user()->school_id)->findOrFail($id);
        $announcement->update(['is_active' => false]);

        return back()->with('success', 'Announcement archived.');
    }
}