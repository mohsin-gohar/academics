<?php

namespace Tests\Feature;

use App\Models\EmployeeProfile;
use App\Models\Examination;
use App\Models\Grade;
use App\Models\LibraryAuthor;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryCopy;
use App\Models\Result;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TransportFuelRecord;
use App\Models\TransportMaintenance;
use App\Models\TransportVehicle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Foreign-key correctness of the audited Eloquent relations.
 *
 * Every relation here was verified against its migration. These tests fail if
 * a relation reverts to the convention-derived foreign key when the actual
 * column has a different name (e.g. exam_id vs examination_id).
 */
class RelationshipIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Rel School', 'school_code' => 'REL-1',
            'school_email' => 'rel@example.com', 'owner_name' => 'Owner',
            'status' => 'active', 'is_active' => 1,
        ]);

        $this->student = Student::create([
            'student_number' => 'REL-001',
            'full_name' => 'Rel Student',
            'email' => 'rel-student-' . uniqid() . '@example.com',
            'school_id' => $this->school->id,
            'status' => 'Active',
        ]);
    }

    #[Test]
    public function result_examination_uses_exam_id(): void
    {
        $exam = Examination::create([
            'school_id' => $this->school->id,
            'title' => 'Midterm',
            'exam_date' => '2026-12-01',
            'max_marks' => 100,
        ]);

        $result = Result::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'exam_id' => $exam->id,
            'total_marks' => 88,
        ]);

        $this->assertSame($exam->id, $result->examination->id);
        $this->assertSame($exam->id, $exam->results->first()->id);
        $this->assertTrue($exam->results->contains($result->id));
    }

    #[Test]
    public function grade_examination_uses_exam_id(): void
    {
        $subject = Subject::create([
            'school_id' => $this->school->id,
            'subject_code' => 'MATH',
            'subject_name' => 'Mathematics',
        ]);

        $exam = Examination::create([
            'school_id' => $this->school->id,
            'subject_id' => $subject->id,
            'title' => 'Quiz 1',
            'exam_date' => '2026-12-02',
            'max_marks' => 50,
        ]);

        $grade = Grade::create([
            'school_id' => $this->school->id,
            'student_id' => $this->student->id,
            'exam_id' => $exam->id,
            'subject_id' => $subject->id,
            'grade' => 'A',
        ]);

        $this->assertSame($exam->id, $grade->examination->id);
        $this->assertSame($subject->id, $grade->subject->id);
        $this->assertTrue($exam->grades->contains($grade->id));
    }

    #[Test]
    public function school_class_examinations_uses_class_id(): void
    {
        $class = SchoolClass::create([
            'school_id' => $this->school->id,
            'class_code' => 'C10',
            'class_name' => 'Class 10',
        ]);

        $exam = Examination::create([
            'school_id' => $this->school->id,
            'class_id' => $class->id,
            'title' => 'Term exam',
            'exam_date' => '2026-12-03',
            'max_marks' => 100,
        ]);

        $this->assertTrue($class->examinations->contains($exam->id));
        $this->assertSame($class->id, $exam->classModel->id);
    }

    #[Test]
    public function library_book_relations_resolve(): void
    {
        $category = LibraryCategory::create(['school_id' => $this->school->id, 'name' => 'Fiction']);
        $author = LibraryAuthor::create(['school_id' => $this->school->id, 'name' => 'Jane Doe']);

        $book = LibraryBook::create([
            'school_id' => $this->school->id,
            'category_id' => $category->id,
            'author_id' => $author->id,
            'title' => 'A Title',
        ]);

        $copy = LibraryCopy::create([
            'school_id' => $this->school->id,
            'book_id' => $book->id,
            'copy_code' => 'CPY-1',
            'status' => 'available',
        ]);

        $this->assertSame($category->id, $book->category->id);
        $this->assertSame($author->id, $book->author->id);
        $this->assertTrue($book->copies->contains($copy->id));
        $this->assertSame($book->id, $copy->book->id);
        $this->assertTrue($category->books->contains($book->id));
        $this->assertTrue($author->books->contains($book->id));
    }

    #[Test]
    public function transport_vehicle_relations_use_vehicle_id(): void
    {
        $vehicle = TransportVehicle::create([
            'school_id' => $this->school->id,
            'registration_no' => 'VH-1',
            'capacity' => 30,
        ]);

        $fuel = TransportFuelRecord::create([
            'school_id' => $this->school->id,
            'vehicle_id' => $vehicle->id,
            'fuel_date' => '2026-12-01',
            'litres' => 40,
            'cost' => 100,
        ]);

        $maintenance = TransportMaintenance::create([
            'school_id' => $this->school->id,
            'vehicle_id' => $vehicle->id,
            'maintenance_date' => '2026-12-02',
            'description' => 'Oil change',
            'cost' => 55,
        ]);

        $this->assertTrue($vehicle->fuelRecords->contains($fuel->id));
        $this->assertTrue($vehicle->maintenance->contains($maintenance->id));
    }

    #[Test]
    public function employee_profile_relations_resolve_without_fatal(): void
    {
        $user = User::create([
            'full_name' => 'Staff Person',
            'email' => 'staff-' . uniqid() . '@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        $profile = EmployeeProfile::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'employee_number' => 'EMP-1',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        // These calls fatal (missing relation imports) if the audit regression returns.
        $this->assertNull($profile->salaryStructure);
        $this->assertTrue($profile->payrollItems->isEmpty());
    }

    #[Test]
    public function section_school_relation_resolves(): void
    {
        $class = SchoolClass::create([
            'school_id' => $this->school->id,
            'class_code' => 'C11',
            'class_name' => 'Class 11',
        ]);

        $section = Section::create([
            'school_id' => $this->school->id,
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
        ]);

        $this->assertSame($this->school->id, $section->school->id);
        $this->assertSame($class->id, $section->classModel->id);
    }
}
