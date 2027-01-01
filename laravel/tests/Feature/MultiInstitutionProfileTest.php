<?php

namespace Tests\Feature;

use App\Models\{CampusTarget, FeeStructure, Invoice, School, Student, User};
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

        $settings = [
            'school_name' => 'North College Updated',
            'currency_code' => 'PKR',
            'primary_color' => '#14243B',
            'secondary_color' => '#168F8A',
        ];
        $this->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHasErrors('currency_code');
        $this->assertSame('USD', $school->fresh()->currency_code);
        $this->assertSame('North College', $school->fresh()->school_name);
        $this->assertSame(500.0, (float) $invoice->fresh()->amount);
        $this->get(route('fee-documents.voucher', $invoice->id))
            ->assertOk()
            ->assertSee('USD 500.00')
            ->assertDontSee('PKR 500.00');

        $this->get(route('school-admin.settings.index'))
            ->assertOk()
            ->assertSee('Currency is locked because financial records exist.');
        $settings['currency_code'] = 'USD';
        $this->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHas('success');
        $this->assertSame('North College Updated', $school->fresh()->school_name);

        unset($settings['currency_code']);
        $settings['school_name'] = 'North College Final';
        $this->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHas('success');
        $this->assertSame('USD', $school->fresh()->currency_code);
        $this->assertSame('North College Final', $school->fresh()->school_name);
    }

    public function test_currency_guard_is_campus_scoped_and_covers_fee_setup(): void
    {
        $school = School::create([
            'school_name' => 'First Campus', 'school_code' => 'FC-1',
            'school_email' => 'fc@example.test', 'owner_name' => 'Principal',
            'status' => 'active', 'is_active' => true,
        ]);
        $other = School::create([
            'school_name' => 'Second Campus', 'school_code' => 'SC-1',
            'school_email' => 'sc@example.test', 'owner_name' => 'Principal',
            'status' => 'active', 'is_active' => true,
        ]);
        $admin = User::create([
            'school_id' => $school->id, 'full_name' => 'Campus Admin',
            'email' => 'fc-admin@example.test', 'role' => 'school_admin',
            'password' => bcrypt('SecretPass123!'), 'is_active' => true,
        ]);
        FeeStructure::create([
            'school_id' => $other->id, 'title' => 'Tuition',
            'amount' => 100, 'frequency' => 'monthly',
        ]);
        CampusTarget::create([
            'school_id' => $school->id, 'month_start' => today()->startOfMonth(),
            'metric' => 'enrollments', 'target' => 10,
        ]);
        $settings = [
            'school_name' => 'First Campus', 'currency_code' => 'AED',
            'primary_color' => '#14243B', 'secondary_color' => '#168F8A',
        ];
        $this->actingAs($admin)->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHas('success');
        $this->assertSame('AED', $school->fresh()->currency_code);
        $this->assertSame('PKR', $other->fresh()->currency_code);

        CampusTarget::create([
            'school_id' => $school->id, 'month_start' => today()->startOfMonth(),
            'metric' => 'fees_collected', 'target' => 1000,
        ]);
        $settings['currency_code'] = 'USD';
        $this->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHasErrors('currency_code');
        $this->assertSame('AED', $school->fresh()->currency_code);

        // Test fee setup independently of the monetary target.
        CampusTarget::where('school_id', $school->id)->where('metric', 'fees_collected')->delete();
        FeeStructure::create([
            'school_id' => $school->id, 'title' => 'Tuition',
            'amount' => 0, 'frequency' => 'monthly',
        ]);
        $this->put(route('school-admin.settings.update'), $settings)
            ->assertSessionHasErrors('currency_code');
        $this->assertSame('AED', $school->fresh()->currency_code);
    }

}
