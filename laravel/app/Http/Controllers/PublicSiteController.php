<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $schools = $this->queryActiveSchools($q);
        $totalStudents = Student::where('status', 'Active')->count();
        $totalTeachers = User::where('role', 'teacher')->where('is_active', 1)->count();
        $totalCourses = Course::where('status', 'Active')->count();

        return view('public.home', compact('schools', 'q', 'totalStudents', 'totalTeachers', 'totalCourses'));
    }

    public function directory(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $schools = $this->queryActiveSchools($q);

        return view('public.schools', compact('schools', 'q'));
    }

    public function school(Request $request, ?string $identifier = null): View
    {
        $key = trim((string) ($identifier ?: $request->query('code', '')));
        abort_if($key === '', 404);

        $school = School::where('is_active', 1)
            ->where(function ($q) use ($key) {
                $q->where('school_code', strtoupper($key))
                  ->orWhere('subdomain', strtolower($key));
            })
            ->firstOrFail();

        abort_unless($school->isAccessible(), 403, 'This school portal is currently unavailable.');

        $settings = Schema::hasTable('school_settings')
            ? DB::table('school_settings')->where('school_id', $school->id)->first()
            : null;

        $studentCount = Student::where('school_id', $school->id)->where('status', 'Active')->count();
        $teacherCount = User::where('school_id', $school->id)->where('role', 'teacher')->where('is_active', 1)->count();
        $courseCount = Course::where('school_id', $school->id)->count();

        $events = SchoolEvent::where('school_id', $school->id)
            ->where('status', '!=', 'Cancelled')
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->limit(6)
            ->get();

        $announcements = Announcement::where('school_id', $school->id)
            ->where('is_active', 1)
            ->where('target_roles', 'all')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        return view('public.school', compact(
            'school', 'settings', 'studentCount', 'teacherCount', 'courseCount', 'events', 'announcements'
        ));
    }

    public function events(Request $request): View
    {
        $code = strtoupper(trim((string) $request->query('code', '')));
        $type = trim((string) $request->query('type', 'all'));
        $view = $request->query('view') === 'past' ? 'past' : 'upcoming';

        $schools = $this->queryActiveSchools('');
        $selectedSchool = null;
        if ($code !== '') {
            $selectedSchool = School::where('school_code', $code)->where('is_active', 1)->first();
        }

        $eventsQuery = SchoolEvent::query()
            ->with('school')
            ->where('status', '!=', 'Cancelled');

        if ($selectedSchool) {
            $eventsQuery->where('school_id', $selectedSchool->id);
        } else {
            $eventsQuery->whereIn('school_id', $schools->pluck('id'));
        }

        if ($type !== '' && $type !== 'all') {
            $eventsQuery->where('event_type', ucfirst(strtolower($type)));
        }

        if ($view === 'past') {
            $eventsQuery->whereDate('event_date', '<', now()->toDateString())->orderByDesc('event_date');
        } else {
            $eventsQuery->whereDate('event_date', '>=', now()->toDateString())->orderBy('event_date');
        }

        $events = $eventsQuery->limit(50)->get();

        return view('public.events', compact('events', 'schools', 'selectedSchool', 'code', 'type', 'view'));
    }

    public function contact(): View
    {
        $schools = $this->queryActiveSchools('');
        return view('public.contact', compact('schools'));
    }

    public function submitContact(Request $request): RedirectResponse
    {
        // Honeypot: real users never fill the hidden field. Pretend success so
        // bots cannot tell they were rejected, and store nothing.
        if ($request->filled('website')) {
            return back()->with('success', 'Thank you! Your message has been received and our team will respond shortly.');
        }

        // Unauthenticated write endpoint: throttle per client address.
        $throttleKey = 'public-contact:' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()
                ->withErrors(['message' => 'Too many messages sent. Please try again later.'])
                ->withInput();
        }
        RateLimiter::hit($throttleKey, 600);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'school_id' => ['nullable', 'exists:schools,id'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        if (Schema::hasTable('contact_messages')) {
            DB::table('contact_messages')->insert([
                'school_id' => $data['school_id'] ?? null,
                'name' => $data['name'],
                'email' => $data['email'],
                'subject' => $data['subject'],
                'message' => $data['message'],
                'ip_address' => $request->ip(),
                'status' => 'new',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'Thank you! Your message has been received and our team will respond shortly.');
    }

    protected function queryActiveSchools(string $q)
    {
        return School::query()
            ->where('is_active', 1)
            ->whereNotIn('status', ['suspended', 'disabled'])
            ->where(function ($sub) {
                $sub->where('status', '!=', 'trial')
                    ->orWhereNull('trial_ends_at')
                    ->orWhere('trial_ends_at', '>=', now());
            })
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . $q . '%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('school_name', 'like', $like)
                          ->orWhere('school_code', 'like', $like)
                          ->orWhere('school_address', 'like', $like);
                });
            })
            ->withCount([
                'students as active_students_count' => fn ($sq) => $sq->where('status', 'Active'),
                'users as active_teachers_count' => fn ($uq) => $uq->where('role', 'teacher')->where('is_active', 1),
            ])
            ->orderBy('school_name')
            ->get();
    }
}
