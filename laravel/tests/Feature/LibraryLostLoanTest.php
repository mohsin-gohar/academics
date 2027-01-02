<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, LibraryBook, LibraryCopy, LibraryIssue, School, User};
use Illuminate\Support\Str;
use Tests\TestCase;

final class LibraryLostLoanTest extends TestCase
{
    private function campus(string $code): School
    {
        return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Synthetic Owner','status'=>'active','is_active'=>true]);
    }

    private function actor(School $school, string $role): User
    {
        return User::create(['school_id'=>$school->id,'role'=>$role,'full_name'=>"$role fixture",'email'=>Str::uuid().'@example.test','password'=>bcrypt(Str::random(32)),'is_active'=>true]);
    }

    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function issue(School $school, User $librarian, User $member, string $code): array
    {
        $book=LibraryBook::create(['school_id'=>$school->id,'title'=>"Synthetic book $code"]);
        $copy=LibraryCopy::create(['school_id'=>$school->id,'book_id'=>$book->id,'copy_code'=>$code,'status'=>'available']);
        $payload=['copy_id'=>$copy->id,'member_user_id'=>$member->id,'due_date'=>today()->addDay()->toDateString()];
        $this->asActor($librarian)->get('/library/issues/create')->assertOk()->assertSee($code);
        $this->post('/library/issues',$payload)->assertSessionHas('success');
        $loan=LibraryIssue::where('copy_id',$copy->id)->firstOrFail();
        return [$copy,$loan,$payload];
    }

    public function test_lost_loan_is_closed_without_false_return_or_financial_change(): void
    {
        $school=$this->campus('LOST-A');$foreign=$this->campus('LOST-B');
        $librarian=$this->actor($school,'librarian');$member=$this->actor($school,'student');
        [$copy,$loan,$payload]=$this->issue($school,$librarian,$member,'MISSING-001');
        $loan->update(['fine_amount'=>'12.50','fine_paid'=>false]);
        $this->travel(3)->days();
        $this->get('/library/issues?status=overdue')->assertOk()->assertSee('Synthetic book MISSING-001');
        $this->get('/library/catalog')->assertOk()->assertSee('MISSING-001')->assertDontSee('/library/catalog/copies/'.$copy->id.'/status');
        $this->post('/library/catalog/copies/'.$copy->id.'/status',['status'=>'lost'])->assertStatus(409);
        $this->assertSame('issued',$copy->fresh()->status);
        $this->get('/library/issues?status=active')->assertOk()->assertSee('Close as lost');
        $this->get('/library/issues/'.$loan->id.'/edit')->assertOk()->assertSee('Close as lost')->assertSee('confirm_lost');
        $url='/library/issues/'.$loan->id.'/lost';
        $this->post($url)->assertSessionHasErrors('confirm_lost');
        $this->asActor($member)->post($url,['confirm_lost'=>1])->assertForbidden();
        $this->asActor($this->actor($foreign,'librarian'))->post($url,['confirm_lost'=>1])->assertNotFound();
        $this->asActor($librarian)->post($url,['confirm_lost'=>1])->assertSessionHas('success');
        $closed=$loan->fresh();
        $this->assertSame('lost',$closed->status);
        $this->assertNull($closed->returned_at);
        $this->assertSame('12.50',$closed->fine_amount);
        $this->assertFalse($closed->fine_paid);
        $this->assertEquals($loan->issued_at,$closed->issued_at);
        $this->assertEquals($loan->due_date,$closed->due_date);
        $this->assertSame($loan->member_user_id,$closed->member_user_id);
        $this->assertSame('lost',$copy->fresh()->status);
        $this->assertDatabaseHas('activity_logs',['action'=>'library.loan_lost','entity_type'=>'library_issue','entity_id'=>$loan->id,'user_id'=>$librarian->id]);
        $this->post($url,['confirm_lost'=>1])->assertStatus(409);
        $this->post('/library/issues/'.$loan->id.'/return')->assertStatus(409);
        $this->put('/library/issues/'.$loan->id,['due_date'=>today()->addWeek()->toDateString()])->assertStatus(409);
        $this->assertSame(1,ActivityLog::where('action','library.loan_lost')->where('entity_id',$loan->id)->count());
        $this->get('/library/issues?status=lost')->assertOk()->assertSee('Synthetic book MISSING-001')->assertDontSee('Close as lost');
        foreach(['active','overdue','returned'] as $filter)$this->get('/library/issues?status='.$filter)->assertOk()->assertDontSee('Synthetic book MISSING-001');
        $this->get('/library/issues/create')->assertOk()->assertDontSee('MISSING-001');
        $this->post('/library/issues',array_replace($payload,['due_date'=>today()->addWeek()->toDateString()]))->assertSessionHasErrors('copy_id');
        $this->assertDatabaseCount('library_issues',1);
        $this->travelBack();
    }

    public function test_return_wins_and_ambiguous_legacy_active_loans_are_not_rewritten(): void
    {
        $school=$this->campus('LOST-C');$librarian=$this->actor($school,'librarian');$member=$this->actor($school,'teacher');
        [$copy,$loan]=$this->issue($school,$librarian,$member,'RETURN-001');
        $this->post('/library/issues/'.$loan->id.'/return')->assertSessionHas('success');
        $this->post('/library/issues/'.$loan->id.'/lost',['confirm_lost'=>1])->assertStatus(409);
        $this->assertSame('returned',$loan->fresh()->status);
        $this->assertNotNull($loan->fresh()->returned_at);
        $this->assertSame('available',$copy->fresh()->status);
        [$copy,$loan]=$this->issue($school,$librarian,$member,'LEGACY-001');
        $duplicate=LibraryIssue::create(['school_id'=>$school->id,'copy_id'=>$copy->id,'member_user_id'=>$member->id,'issued_by'=>$librarian->id,'due_date'=>today()->addWeek(),'status'=>'active']);
        $this->post('/library/issues/'.$loan->id.'/lost',['confirm_lost'=>1])->assertStatus(409);
        $this->assertSame('issued',$copy->fresh()->status);
        $this->assertSame('active',$loan->fresh()->status);
        $this->assertSame('active',$duplicate->fresh()->status);
        $this->assertSame(0,ActivityLog::where('action','library.loan_lost')->count());
    }
}
