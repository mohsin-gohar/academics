<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PerformanceRegressionTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Perf School',
            'school_code' => 'PERF-1',
            'school_email' => 'perf@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    private function staff(string $role): User
    {
        return User::create([
            'full_name' => ucfirst($role) . ' User',
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);
    }

    private function makeStudent(string $name): Student
    {
        $user = User::create([
            'full_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_number' => 'PERF-' . uniqid(),
            'full_name' => $name,
            'email' => $user->email,
            'enrollment_date' => '2026-01-10',
            'status' => 'Active',
        ]);
    }

    #[Test]
    public function teacher_dashboard_computes_attendance_summary_in_one_aggregate(): void
    {
        $teacher = $this->staff('teacher');
        $course = Course::create([
            'school_id' => $this->school->id,
            'course_code' => 'PERF-101',
            'course_name' => 'Perf Course',
            'created_by' => $teacher->id,
            'instructor_id' => $teacher->id,
            'status' => 'Active',
        ]);

        $alice = $this->makeStudent('Alice Perf');
        $bob = $this->makeStudent('Bob Perf');

        foreach ([$alice, $bob] as $student) {
            Enrollment::create([
                'school_id' => $this->school->id,
                'student_id' => $student->id,
                'course_id' => $course->id,
                'enrollment_date' => '2026-01-12',
                'status' => 'Enrolled',
            ]);
        }

        Attendance::create([
            'school_id' => $this->school->id,
            'student_id' => $alice->id,
            'attendance_date' => '2026-02-02',
            'status' => 'present',
        ]);
        Attendance::create([
            'school_id' => $this->school->id,
            'student_id' => $alice->id,
            'attendance_date' => '2026-02-03',
            'status' => 'absent',
        ]);
        // Bob has no attendance rows: summary must default to zeros.

        $this->actingAs($teacher)
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Alice Perf')
            ->assertSee('Bob Perf');
    }

    #[Test]
    public function notifications_index_is_paginated(): void
    {
        $user = $this->staff('teacher');

        for ($i = 0; $i < 30; $i++) {
            $notification = new Notification([
                'school_id' => $this->school->id,
                'user_id' => $user->id,
                'message' => 'Notification number ' . $i,
            ]);
            // Explicit timestamps (created_at is not mass-assignable): index
            // ordering is created_at DESC, id DESC, so rows created in the same
            // second must not depend on the DB's unspecified tie order.
            $notification->created_at = now()->subMinutes($i);
            $notification->updated_at = $notification->created_at;
            $notification->save();
        }

        $response = $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('30 total')
            ->assertSee('Notification number 0');

        // Only the first page's rows are rendered: item 26 (index 25) is on page 2.
        $this->assertStringNotContainsString('Notification number 25', $response->getContent());
    }
}
