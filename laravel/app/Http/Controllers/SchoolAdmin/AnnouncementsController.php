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

        $announcement = Announcement::create([
            'school_id' => $schoolId,
            'title' => $request->title,
            'content' => $request->content,
            'target_roles' => $request->target_roles,
            'priority' => $request->priority,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        // Deliver an in-app notification to every targeted user in this school.
        $recipients = User::where('school_id', $schoolId)->where('is_active', 1);
        if ($request->target_roles !== 'all') {
            $recipients->where('role', $request->target_roles);
        }

        $recipients->select('id')->chunkById(500, function ($users) use ($announcement) {
            $rows = [];
            foreach ($users as $recipient) {
                $rows[] = [
                    'school_id' => $announcement->school_id,
                    'user_id' => $recipient->id,
                    'title' => $announcement->title,
                    'message' => \Illuminate\Support\Str::limit((string) $announcement->content, 180),
                    'icon' => 'fa-bullhorn',
                    'color' => $announcement->priority === 'Urgent' ? 'danger' : 'primary',
                    'is_read' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($rows !== []) {
                \App\Models\Notification::insert($rows);
            }
        });

        return back()->with('success', 'Announcement posted successfully.');
    }
}