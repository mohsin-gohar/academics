<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolGroup;
use App\Models\Student;
use App\Models\User;
use Tests\TestCase;

class MultiBranchSchoolTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'School '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function user(?School $school, string $role, string $email): User
    {
        return User::create(['school_id' => $school?->id, 'role' => $role, 'email' => $email.'@example.test', 'full_name' => $email, 'password' => bcrypt('synthetic-password'), 'is_active' => true]);
    }

    public function test_platform_can_link_branches_and_grant_audited_group_access(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $platform = $this->user(null, 'super_admin', 'platform');
        $manager = $this->user($a, 'school_admin', 'manager');

        $this->actingAs($platform)->post(route('school-groups.store'), ['name' => 'Synthetic Chain', 'code' => 'CHAIN'])
            ->assertRedirect();
        $group = SchoolGroup::where('code', 'CHAIN')->firstOrFail();
        $this->post(route('school-groups.branches.attach', $group->id), ['school_id' => $a->id])->assertSessionHas('success');
        $this->post(route('school-groups.branches.attach', $group->id), ['school_id' => $b->id])->assertSessionHas('success');
        $this->post(route('school-groups.managers.grant', $group->id), ['user_id' => $manager->id])->assertSessionHas('success');
        $this->get(route('school-groups.show', $group->id))->assertOk()->assertSee('School A')->assertSee('School B');
        $this->assertDatabaseHas('activity_logs', ['action' => 'school_group.grant_manager', 'user_id' => $platform->id, 'entity_id' => $group->id]);
        $this->assertSame($a->id, $manager->fresh()->school_id);
        $this->assertSame([$a->id, $b->id], $group->branches()->orderBy('schools.id')->pluck('schools.id')->all());
    }

    public function test_group_grant_does_not_allow_other_branch_student_records_or_cross_group_access(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $c = $this->school('C');
        $manager = $this->user($a, 'school_admin', 'manager');
        $group = SchoolGroup::create(['name' => 'Group AB', 'code' => 'AB']);
        $group->branches()->attach([$a->id, $b->id]);
        $group->managers()->attach($manager->id);
        $otherGroup = SchoolGroup::create(['name' => 'Other Group', 'code' => 'C']);
        $otherGroup->branches()->attach($c->id);
        $studentUser = $this->user($b, 'student', 'other-student');
        $student = Student::create([
            'school_id' => $b->id, 'user_id' => $studentUser->id, 'student_number' => 'STU-001',
            'full_name' => 'Private student record', 'email' => $studentUser->email, 'enrollment_date' => today(), 'status' => 'Active',
        ]);
        $this->actingAs($manager)->get(route('school-groups.show', $group->id))->assertOk()->assertSee('School B')->assertDontSee('Private student record')->assertDontSee('School C');
        $this->get(route('school-groups.show', $otherGroup->id))->assertNotFound();
        $this->get(route('student.students.edit', $student->id))->assertForbidden();
        $this->post(route('school-groups.branches.attach', $group->id), ['school_id' => $c->id])->assertForbidden();
        $this->post(route('school-groups.managers.grant', $group->id), ['user_id' => $manager->id])->assertForbidden();
    }

    public function test_summary_total_excludes_restricted_branch_counts_for_school_manager(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $manager = $this->user($a, 'school_admin', 'manager-summary');
        $group = SchoolGroup::create(['name' => 'Group AB', 'code' => 'AB']);
        $group->branches()->attach([$a->id, $b->id]);
        $group->managers()->attach($manager->id);
        Student::create(['school_id' => $a->id, 'student_number' => 'STU-A', 'full_name' => 'Synthetic A', 'email' => 'a-student@example.test', 'status' => 'Active']);
        Student::create(['school_id' => $b->id, 'student_number' => 'STU-B', 'full_name' => 'Synthetic B', 'email' => 'b-student@example.test', 'status' => 'Active']);
        $this->actingAs($manager)->get(route('school-groups.show', $group->id))->assertOk()
            ->assertSee('data-testid="visible-students">2</div>', false);
        $b->update(['is_active' => false, 'status' => 'suspended']);
        $this->get(route('school-groups.show', $group->id))->assertOk()
            ->assertSee('data-testid="visible-students">1</div>', false)
            ->assertSee('data-testid="accessible-branches">1</div>', false)
            ->assertSee('Restricted');
    }

    public function test_non_member_and_school_admin_without_grant_cannot_access_group(): void
    {
        $a = $this->school('A');
        $group = SchoolGroup::create(['name' => 'Group A', 'code' => 'A']);
        $group->branches()->attach($a->id);
        $admin = $this->user($a, 'school_admin', 'no-grant');
        $teacher = $this->user($a, 'teacher', 'teacher');
        $this->actingAs($admin)->get(route('school-groups.show', $group->id))->assertNotFound();
        $this->flushSession();
        $this->actingAs($teacher)->get(route('school-groups.index'))->assertForbidden();
    }

    public function test_duplicate_branch_and_foreign_manager_rejected_and_revocation_effective(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $group = SchoolGroup::create(['name' => 'Group A', 'code' => 'A']);
        $group->branches()->attach($a->id);
        $other = SchoolGroup::create(['name' => 'Group B', 'code' => 'B']);
        $other->branches()->attach($b->id);
        $admin = $this->user($a, 'school_admin', 'manager');
        $foreign = $this->user($b, 'school_admin', 'foreign');
        $platform = $this->user(null, 'super_admin', 'platform');
        $this->actingAs($platform)->post(route('school-groups.branches.attach', $other->id), ['school_id' => $a->id])->assertSessionHasErrors('school_id');
        $this->post(route('school-groups.managers.grant', $group->id), ['user_id' => $foreign->id])->assertSessionHasErrors('user_id');
        $this->post(route('school-groups.managers.grant', $group->id), ['user_id' => $admin->id])->assertSessionHas('success');
        $this->delete(route('school-groups.managers.revoke', [$group->id, $admin->id]))->assertSessionHas('success');
        $this->flushSession();
        $this->actingAs($admin)->get(route('school-groups.show', $group->id))->assertNotFound();
    }
}
