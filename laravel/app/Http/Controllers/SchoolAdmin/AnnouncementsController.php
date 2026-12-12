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

        Announcement::create([
            'school_id' => $schoolId,
            'title' => $request->title,
            'content' => $request->content,
            'target_roles' => $request->target_roles,
            'priority' => $request->priority,
            'is_active' => true,
            'created_by' => $user->id,
        ]);

        // Notify targeted roles
        $rolesToNotify = $request->target_roles === 'all'
            ? ['school_admin', 'admin', 'teacher', 'student', 'parent']
            : ($request->target_roles === 'teacher' ? ['school_admin', 'admin', 'teacher'] : ($request->target_roles === 'student' ? ['student'] : ['parent']));

        foreach ($rolesToNotify as $notifyRole) {
            // Store notification for each targeted role
            // This is a simplified notification - in full implementation
            // would use the notifications table with user_id scoping
        }

        return back()->with('success', 'Announcement posted successfully.');
    }
}