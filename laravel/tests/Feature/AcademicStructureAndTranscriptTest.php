<?php

namespace Tests\Feature;

use App\Models\{AcademicProgram, AcademicTerm, Examination, ParentStudent, Result, School, SchoolClass, Student, StudentCertificate, Subject, User};
use Tests\TestCase;

final class AcademicStructureAndTranscriptTest extends TestCase
{
    public function test_terms_programs_gpa_transcript_and_id_card_are_tenant_scoped(): void
    {
        $uni = School::create([
            'school_name' => 'City University',
            'school_code' => 'CU',
            'institution_type' => 'university',
            'currency_code' => 'USD',
            'grading_mode' => 'gpa_4',
            'attendance_mode' => 'course',
            'certificate_verification_public' => true,
            'school_email' => 'cu@example.test',
            'owner_name' => 'Dean',
            'status' => 'active',
            'is_active' => true,
        ]);
        $otherSchool = School::create([
            'school_name' => 'Other College',
            'school_code' => 'OC',
            'school_email' => 'oc@example.test',
            'owner_name' => 'Head',
            'status' => 'active',
            'is_active' => true,
        ]);

        $admin = User::create(['school_id' => $uni->id, 'full_name' => 'Admin', 'email' => 'admin@cu.test', 'role' => 'school_admin', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $otherAdmin = User::create(['school_id' => $otherSchool->id, 'full_name' => 'Other Admin', 'email' => 'admin@oc.test', 'role' => 'school_admin', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $studentUser = User::create(['school_id' => $uni->id, 'full_name' => 'Sara Khan', 'email' => 'sara@cu.test', 'role' => 'student', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $otherStudentUser = User::create(['school_id' => $uni->id, 'full_name' => 'Zain Ali', 'email' => 'zain@cu.test', 'role' => 'student', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $parentUser = User::create(['school_id' => $uni->id, 'full_name' => 'Parent Sara', 'email' => 'parent@cu.test', 'role' => 'parent', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);

        $this->actingAs($admin);
        $this->post(route('academic.structure.terms.store'), [
            'name' => 'Fall 2026',
            'code' => 'FALL26',
            'term_type' => 'semester',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'is_current' => 1,
        ])->assertSessionHas('success');
        $this->post(route('academic.structure.programs.store'), [
            'program_code' => 'BSCS',
            'program_name' => 'BS Computer Science',
            'level' => 'undergraduate',
            'duration_terms' => 8,
            'total_credits' => 132,
        ])->assertSessionHas('success');
        $this->post(route('academic.structure.scales.preset'), ['mode' => 'gpa_4'])->assertSessionHas('success');

        $term = AcademicTerm::where('school_id', $uni->id)->firstOrFail();
        $program = AcademicProgram::where('school_id', $uni->id)->firstOrFail();

        $sara = Student::create(['school_id' => $uni->id, 'user_id' => $studentUser->id, 'program_id' => $program->id, 'current_term_id' => $term->id, 'student_number' => 'CU-001', 'full_name' => 'Sara Khan', 'email' => 'sara@cu.test', 'status' => 'Active', 'enrollment_date' => today()]);
        $zain = Student::create(['school_id' => $uni->id, 'user_id' => $otherStudentUser->id, 'student_number' => 'CU-002', 'full_name' => 'Zain Ali', 'email' => 'zain@cu.test', 'status' => 'Active', 'enrollment_date' => today()]);
        ParentStudent::create(['school_id' => $uni->id, 'parent_id' => $parentUser->id, 'student_id' => $sara->id, 'relationship' => 'guardian']);

        $class = SchoolClass::create(['school_id' => $uni->id, 'class_code' => 'CS1', 'class_name' => 'CS Cohort 1', 'status' => 'Active']);
        $sub1 = Subject::create(['school_id' => $uni->id, 'subject_code' => 'CS101', 'subject_name' => 'Programming', 'credits' => 4, 'status' => 'Active']);
        $sub2 = Subject::create(['school_id' => $uni->id, 'subject_code' => 'MT101', 'subject_name' => 'Calculus', 'credits' => 2, 'status' => 'Active']);

        $exam1 = Examination::create(['school_id' => $uni->id, 'class_id' => $class->id, 'subject_id' => $sub1->id, 'academic_term_id' => $term->id, 'title' => 'Final CS101', 'exam_date' => today(), 'max_marks' => 100, 'status' => 'Completed', 'roster_frozen_at' => now()]);
        $exam2 = Examination::create(['school_id' => $uni->id, 'class_id' => $class->id, 'subject_id' => $sub2->id, 'academic_term_id' => $term->id, 'title' => 'Final MT101', 'exam_date' => today(), 'max_marks' => 100, 'status' => 'Completed', 'roster_frozen_at' => now()]);
        $unpub = Examination::create(['school_id' => $uni->id, 'class_id' => $class->id, 'subject_id' => $sub2->id, 'academic_term_id' => $term->id, 'title' => 'Hidden Exam', 'exam_date' => today(), 'max_marks' => 100, 'status' => 'Completed', 'roster_frozen_at' => now()]);

        // CS101: 90% (4.00 * 4 = 16), MT101: 70% (3.00 * 2 = 6) => SGPA/CGPA = 22 / 6 = 3.67
        Result::create(['school_id' => $uni->id, 'student_id' => $sara->id, 'exam_id' => $exam1->id, 'total_marks' => 90, 'outcome_status' => 'marked', 'published' => true]);
        Result::create(['school_id' => $uni->id, 'student_id' => $sara->id, 'exam_id' => $exam2->id, 'total_marks' => 70, 'outcome_status' => 'marked', 'published' => true]);
        Result::create(['school_id' => $uni->id, 'student_id' => $sara->id, 'exam_id' => $unpub->id, 'total_marks' => 10, 'outcome_status' => 'marked', 'published' => false]);

        $this->get(route('credentials.transcript', $sara->id))
            ->assertOk()
            ->assertSee('3.67')
            ->assertSee('BS Computer Science')
            ->assertSee('Fall 2026')
            ->assertDontSee('Hidden Exam');

        $this->get(route('credentials.id-card', $sara->id))
            ->assertOk()
            ->assertSee('Sara Khan')
            ->assertSee('CU-001');

        // Student can view own transcript, blocked from another student
        $this->flushSession();
        $this->actingAs($studentUser)->get(route('credentials.transcript'))->assertOk()->assertSee('3.67');
        $this->get(route('credentials.transcript', $zain->id))->assertForbidden();

        // Parent can view linked child, blocked from unlinked student
        $this->flushSession();
        $this->actingAs($parentUser)->get(route('credentials.transcript', $sara->id))->assertOk()->assertSee('3.67');
        $this->get(route('credentials.transcript', $zain->id))->assertForbidden();

        // Foreign school admin gets 404
        $this->flushSession();
        $this->actingAs($otherAdmin)->get(route('credentials.transcript', $sara->id))->assertNotFound();

        // Certificate issuance, public verification (privacy-safe), and revocation
        $this->flushSession();
        $this->actingAs($admin)->post(route('credentials.certificates.store'), [
            'student_id' => $sara->id,
            'certificate_type' => 'completion',
            'title' => 'BSCS Term Completion Award',
            'issue_date' => today()->toDateString(),
        ])->assertSessionHas('success');

        $cert = StudentCertificate::where('school_id', $uni->id)->firstOrFail();
        $this->get(route('credentials.certificates.print', $cert->id))->assertOk()->assertSee($cert->verification_code);

        $this->get(route('public.certificate.verify', ['code' => $cert->verification_code]))
            ->assertOk()
            ->assertSee('Verified Active Certificate')
            ->assertSee('Sara Khan')
            ->assertDontSee('sara@cu.test')
            ->assertDontSee('3.67');

        $this->post(route('credentials.certificates.revoke', $cert->id), ['revoked_reason' => 'Clerical error'])
            ->assertSessionHas('success');

        $this->get(route('public.certificate.verify', ['code' => $cert->verification_code]))
            ->assertOk()
            ->assertSee('Certificate Revoked');
    }

    public function test_public_certificate_verification_respects_school_opt_in(): void
    {
        $school = School::create([
            'school_name' => 'Private School',
            'school_code' => 'PS',
            'certificate_verification_public' => false,
            'school_email' => 'ps@example.test',
            'owner_name' => 'Head',
            'status' => 'active',
            'is_active' => true,
        ]);
        $student = Student::create(['school_id' => $school->id, 'student_number' => 'PS-1', 'full_name' => 'Private Learner', 'email' => 'p@example.test', 'status' => 'Active']);
        $cert = StudentCertificate::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'certificate_type' => 'bonafide',
            'certificate_number' => 'CERT-PS-2026-0001',
            'verification_code' => 'SECRETVERIFY',
            'title' => 'Enrollment Certificate',
            'issue_date' => today(),
            'status' => 'Issued',
        ]);

        $this->get(route('public.certificate.verify', ['code' => $cert->verification_code]))
            ->assertOk()
            ->assertSee('No publicly verifiable certificate matched')
            ->assertDontSee('Private Learner');
    }
}
