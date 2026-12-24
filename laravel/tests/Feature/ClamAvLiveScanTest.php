<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Live integration tests for the ClamAV (clamd INSTREAM) scan path.
 *
 * These tests are skipped unless CLAMAV_LIVE_TEST=1 is set, because they
 * require a reachable clamd daemon. Run with e.g.:
 *   CLAMAV_LIVE_TEST=1 php artisan test --filter ClamAvLiveScanTest
 */
class ClamAvLiveScanTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    private Student $student;

    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('CLAMAV_LIVE_TEST') !== '1') {
            $this->markTestSkipped('Set CLAMAV_LIVE_TEST=1 (with clamd running) to execute live ClamAV tests.');
        }

        config([
            'security.malware_scan.enabled' => true,
            'security.malware_scan.driver' => 'clamav',
            'security.malware_scan.required' => true,
            'security.malware_scan.host' => (string) (getenv('CLAMAV_HOST') ?: '127.0.0.1'),
            'security.malware_scan.port' => (int) (getenv('CLAMAV_PORT') ?: '3310'),
            'security.malware_scan.timeout_seconds' => 10.0,
        ]);

        Storage::fake('local');

        $this->school = School::create([
            'school_name' => 'Live Scan School',
            'school_code' => 'LIV-1',
            'school_email' => 'live-scan@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $this->teacher = User::create([
            'full_name' => 'Live Scan Teacher',
            'email' => 'live-scan-teacher-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        $this->student = Student::create([
            'school_id' => $this->school->id,
            'full_name' => 'Live Scan Student',
            'student_number' => 'LIV-S1',
            'email' => 'live-scan-s1@students.example.com',
            'status' => 'Active',
        ]);

        $course = Course::create([
            'school_id' => $this->school->id,
            'course_code' => 'LIV-C1',
            'course_name' => 'Live Scan Course',
            'status' => 'Active',
            'created_by' => $this->teacher->id,
            'instructor_id' => $this->teacher->id,
        ]);

        $this->assignment = Assignment::create([
            'school_id' => $this->school->id,
            'course_id' => $course->id,
            'title' => 'Live scan assignment',
            'due_date' => now()->addWeek()->toDateString(),
            'max_score' => 100,
            'created_by' => $this->teacher->id,
        ]);
    }

    private function submitPayload(): array
    {
        return [
            'assignment_id' => $this->assignment->id,
            'student_id' => $this->student->id,
            'score' => 90,
        ];
    }

    #[Test]
    public function clean_file_is_scanned_and_accepted(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('teacher.assignment-submit'), $this->submitPayload() + [
                'submission_file' => UploadedFile::fake()->createWithContent('notes.txt', "clean text content\n"),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($this->assignment->submissions()->first());
        $submission = $this->assignment->submissions()->first();
        $this->assertNotNull($submission);
        $this->assertNotNull($submission->submission_file);
        Storage::disk('local')->assertExists($submission->submission_file);
    }

    #[Test]
    public function eicar_file_is_rejected_by_clamav(): void
    {
        $eicar = 'X5O!P%@AP[4\\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

        $this->actingAs($this->teacher)
            ->post(route('teacher.assignment-submit'), $this->submitPayload() + [
                'submission_file' => UploadedFile::fake()->createWithContent('eicar.txt', $eicar),
            ])
            ->assertSessionHasErrors('submission_file');

        $this->assertSame(0, $this->assignment->submissions()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('assignment-submissions'));
    }

    #[Test]
    public function scanner_unreachable_is_rejected_when_required(): void
    {
        config([
            'security.malware_scan.required' => true,
            'security.malware_scan.port' => 3399,
            'security.malware_scan.timeout_seconds' => 0.5,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('teacher.assignment-submit'), $this->submitPayload() + [
                'submission_file' => UploadedFile::fake()->createWithContent('notes.txt', "clean text content\n"),
            ])
            ->assertSessionHasErrors('submission_file');

        $this->assertSame(0, $this->assignment->submissions()->count());
    }
}
