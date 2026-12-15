<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryIssue;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class LibraryIssueTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $librarian;

    private LibraryCopy $copy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Library School',
            'school_code' => 'SCH-L1',
            'school_email' => 'lib@example.com',
            'owner_name' => 'Owner L1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $this->librarian = User::create([
            'full_name' => 'Librarian',
            'email' => 'librarian@example.com',
            'password' => bcrypt('password123'),
            'role' => 'librarian',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        $book = LibraryBook::create([
            'school_id' => $this->school->id,
            'title' => 'Algebra Basics',
        ]);

        $this->copy = LibraryCopy::create([
            'school_id' => $this->school->id,
            'book_id' => $book->id,
            'copy_code' => 'COPY-1',
            'status' => 'available',
        ]);
    }

    private function member(string $email): User
    {
        return User::create([
            'full_name' => $email,
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);
    }

    private function issue(User $member): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->librarian)->post(route('library.issues.store'), [
            'copy_id' => $this->copy->id,
            'member_user_id' => $member->id,
            'issued_by' => $this->librarian->id,
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
    }

    #[Test]
    public function a_copy_can_be_issued_once(): void
    {
        $this->issue($this->member('a@example.com'))->assertSessionHasNoErrors();
        $this->assertSame(1, LibraryIssue::where('copy_id', $this->copy->id)->count());
    }

    #[Test]
    public function an_active_copy_cannot_be_issued_again(): void
    {
        $this->issue($this->member('b@example.com'))->assertSessionHasNoErrors();

        $response = $this->issue($this->member('c@example.com'));

        $response->assertSessionHasErrors('copy_id');
        $this->assertSame(1, LibraryIssue::where('copy_id', $this->copy->id)->count());
        $this->assertSame(
            'b@example.com',
            User::find(LibraryIssue::where('copy_id', $this->copy->id)->first()->member_user_id)->email
        );
    }

    #[Test]
    public function a_returned_copy_can_be_issued_again(): void
    {
        $first = $this->member('d@example.com');
        $this->issue($first)->assertSessionHasNoErrors();

        $issue = LibraryIssue::where('copy_id', $this->copy->id)->first();
        $this->actingAs($this->librarian)->post(route('library.issues.return', $issue))->assertSessionHas('success');

        $second = $this->member('e@example.com');
        $this->issue($second)->assertSessionHasNoErrors();
        $this->assertSame(2, LibraryIssue::where('copy_id', $this->copy->id)->count());
        $this->assertSame(1, LibraryIssue::where('copy_id', $this->copy->id)->where('status', 'active')->count());
    }

    #[Test]
    public function cross_school_copy_is_rejected(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other School',
            'school_code' => 'SCH-L2',
            'school_email' => 'lib2@example.com',
            'owner_name' => 'Owner L2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $book = LibraryBook::create(['school_id' => $otherSchool->id, 'title' => 'Foreign Book']);
        $foreignCopy = LibraryCopy::create([
            'school_id' => $otherSchool->id,
            'book_id' => $book->id,
            'copy_code' => 'FOREIGN-1',
            'status' => 'available',
        ]);

        $member = $this->member('f@example.com');
        $response = $this->actingAs($this->librarian)->post(route('library.issues.store'), [
            'copy_id' => $foreignCopy->id,
            'member_user_id' => $member->id,
            'issued_by' => $this->librarian->id,
            'due_date' => now()->addDays(14)->toDateString(),
        ]);

        $response->assertSessionHasErrors('copy_id');
        $this->assertSame(0, LibraryIssue::where('copy_id', $foreignCopy->id)->count());
    }

    #[Test]
    public function create_page_loads_for_librarian(): void
    {
        $this->actingAs($this->librarian)
            ->get(route('library.issues.create'))
            ->assertOk();
    }

    #[Test]
    public function copy_issue_relationships_use_copy_id(): void
    {
        $this->issue($this->member('rel@example.com'))->assertSessionHasNoErrors();
        $issue = LibraryIssue::where('copy_id', $this->copy->id)->firstOrFail();

        $this->assertSame(1, $this->copy->issues()->count());
        $this->assertSame($issue->id, $this->copy->activeIssue->id);
        $this->assertSame($this->copy->id, $issue->copy->id);
    }
}
