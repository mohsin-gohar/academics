<?php

namespace Tests\Feature;

use App\Models\{Invoice, School, Student, User};
use App\Services\InstitutionProfile;
use Tests\TestCase;

final class MultiInstitutionProfileTest extends TestCase
{
    public function test_institution_types_and_currency_register_and_filter_directory(): void
    {
        $response = $this->post(route('register.store'), [
            'institution_type' => 'university',
            'currency_code' => 'USD',
            'school_name' => 'Apex Science University',
            'school_code' => 'ASU-1',
            'school_email' => 'admin@asu.example.test',
            'owner_name' => 'Dean Omar',
            'admin_email' => 'dean@asu.example.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);
        $response->assertRedirect(route('dashboard'));

        $uni = School::where('school_code', 'ASU-1')->firstOrFail();
        $this->assertSame('university', $uni->institution_type);
        $this->assertSame('USD', $uni->currency_code);
        $this->assertSame('gpa_4', $uni->grading_mode);
        $this->assertSame('course', $uni->attendance_mode);
        $this->assertSame('Official Transcript', InstitutionProfile::labels($uni)['credential']);

        School::create([
            'school_name' => 'Bright Skills Center',
            'school_code' => 'BSC-1',
            'institution_type' => 'center',
            'currency_code' => 'AED',
            'school_email' => 'info@bsc.example.test',
            'owner_name' => 'Center Head',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->get(route('schools.directory', ['type' => 'university']))
            ->assertOk()
            ->assertSee('Apex Science University')
            ->assertDontSee('Bright Skills Center');

        $this->get(route('schools.directory', ['type' => 'center']))
            ->assertOk()
            ->assertSee('Bright Skills Center')
            ->assertDontSee('Apex Science University');
    }

    public function test_settings_update_institution_profile_and_dashboard_uses_configured_currency(): void
    {
        $school = School::create([
            'school_name' => 'North College',
            'school_code' => 'NC-1',
            'school_email' => 'nc@example.test',
            'owner_name' => 'Principal',
            'status' => 'active',
            'is_active' => true,
        ]);
        $admin = User::create([
            'school_id' => $school->id,
            'full_name' => 'College Admin',
            'email' => 'nc-admin@example.test',
            'role' => 'school_admin',
            'password' => bcrypt('SecretPass123!'),
            'is_active' => true,
        ]);
        $student = Student::create([
            'school_id' => $school->id,
            'student_number' => 'NC-001',
            'full_name' => 'Ali Raza',
            'email' => 'ali@nc.example.test',
            'status' => 'Active',
        ]);
        $invoice = Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-NC-1',
            'title' => 'Semester Tuition',
            'amount' => 500.00,
            'status' => 'unpaid',
            'issued_at' => now(),
            'due_date' => today()->addDays(10),
        ]);

        $this->actingAs($admin)->put(route('school-admin.settings.update'), [
            'school_name' => 'North College',
            'institution_type' => 'college',
            'currency_code' => 'USD',
            'grading_mode' => 'gpa_4',
            'attendance_mode' => 'both',
            'certificate_verification_public' => '1',
            'primary_color' => '#14243B',
            'secondary_color' => '#168F8A',
        ])->assertSessionHas('success');

        $school->refresh();
        $this->assertSame('college', $school->institution_type);
        $this->assertSame('USD', $school->currency_code);
        $this->assertTrue($school->certificate_verification_public);

        $this->get(route('school-admin.dashboard'))
            ->assertOk()
            ->assertSee('USD 500.00')
            ->assertSee('College');

        $this->get(route('fee-documents.voucher', $invoice->id))
            ->assertOk()
            ->assertSee('USD 500.00');
    }
}
