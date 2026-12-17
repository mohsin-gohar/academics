<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Tests\TestCase;

class AcademicSubjectsTest extends TestCase
{
    public function test_school_management_can_save_filter_and_retire_a_subject(): void
    {
        $school = $this->school('TEST-SUBJ-A');
        $manager = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin', 'is_active' => true]);
        $attributes = [
            'subject_code' => 'ART',
            'subject_name' => 'Studio Arts',
            'credits' => 2,
            'status' => 'Active',
            'description' => 'Drawing and painting',
        ];

        $this->actingAs($manager)->post(route('academic.subjects.store'), $attributes)
            ->assertRedirect(route('academic.subjects.index'));
        $subject = Subject::where('subject_code', 'ART')->sole();
        $this->assertSame($school->id, $subject->school_id);
        $this->assertSame($manager->id, $subject->created_by);
        $this->get(route('academic.subjects.index', ['search' => 'Studio', 'status' => 'Active']))
            ->assertOk()->assertSee('Studio Arts');
        $this->post(route('academic.subjects.store'), $attributes)->assertSessionHasErrors('subject_code');
        $this->put(route('academic.subjects.update', $subject), array_replace($attributes, ['status' => 'Inactive']))
            ->assertRedirect(route('academic.subjects.index'));
        $this->get(route('academic.subjects.index', ['status' => 'Active']))->assertDontSee('Studio Arts');
        $this->get(route('academic.subjects.index', ['status' => 'Inactive']))->assertSee('Studio Arts');
    }

    public function test_catalog_is_school_scoped_and_teacher_access_is_read_only(): void
    {
        $school = $this->school('TEST-SUBJ-B');
        $otherSchool = $this->school('TEST-SUBJ-C');
        $subject = Subject::create([
            'school_id' => $otherSchool->id, 'subject_code' => 'ART', 'subject_name' => 'Other School Studio',
        ]);
        $manager = User::factory()->create(['school_id' => $school->id, 'role' => 'principal', 'is_active' => true]);
        $teacher = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => true]);

        $this->actingAs($manager)->get(route('academic.subjects.edit', $subject))->assertNotFound();
        $this->post(route('academic.subjects.store'), [
            'subject_code' => 'ART', 'subject_name' => 'Local Studio', 'status' => 'Active', 'credits' => 1,
        ])->assertRedirect(route('academic.subjects.index'));
        $this->actingAs($teacher)->get(route('academic.subjects.index'))->assertOk()
            ->assertSee('Local Studio')->assertDontSee('Other School Studio')->assertDontSee('Add subject');
        $this->get(route('academic.subjects.create'))->assertForbidden();
    }

    private function school(string $code): School
    {
        return School::create([
            'school_name' => $code, 'school_code' => $code, 'school_email' => $code . '@example.test',
            'owner_name' => 'Test Owner', 'status' => 'active', 'is_active' => true,
        ]);
    }
}
