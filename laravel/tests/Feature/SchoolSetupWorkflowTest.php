<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryIssue;
use App\Models\School;
use App\Models\Student;
use App\Models\TransportAllocation;
use App\Models\TransportDriver;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Models\User;
use Tests\TestCase;

class SchoolSetupWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'Synthetic '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'role' => $role, 'email' => $name.'@example.test', 'full_name' => $name, 'password' => bcrypt('synthetic-password'), 'is_active' => true]);
    }

    public function test_catalog_add_edit_copy_and_cross_school_condition_guard(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $librarian = $this->actor($a, 'librarian', 'librarian');
        $foreign = LibraryBook::create(['school_id' => $b->id, 'title' => 'Foreign book']);
        $foreignCopy = LibraryCopy::create(['school_id' => $b->id, 'book_id' => $foreign->id, 'copy_code' => 'B1', 'status' => 'available']);
        $this->actingAs($librarian)->post(route('library.catalog.store'), ['title' => 'Synthetic book', 'author' => 'Synthetic author', 'category' => 'Science'])->assertSessionHas('success');
        $book = LibraryBook::where('school_id', $a->id)->firstOrFail();
        $this->assertDatabaseHas('library_authors', ['school_id' => $a->id, 'name' => 'Synthetic author']);
        $this->post(route('library.catalog.copies.add', $book->id), ['copy_code' => 'A1'])->assertSessionHas('success');
        $this->post(route('library.catalog.copies.add', $book->id), ['copy_code' => 'A1'])->assertSessionHasErrors('copy_code');
        $copy = LibraryCopy::where('school_id', $a->id)->firstOrFail();
        $this->put(route('library.catalog.update', $book->id), ['title' => 'Updated book'])->assertSessionHas('success');
        $this->put(route('library.catalog.update', $foreign->id), ['title' => 'Wrong school'])->assertNotFound();
        $this->post(route('library.catalog.copies.status', $foreignCopy->id), ['status' => 'lost'])->assertNotFound();
        $this->post(route('library.catalog.copies.status', $copy->id), ['status' => 'damaged'])->assertSessionHas('success');
        $member = $this->actor($a, 'student', 'member');
        $this->post(route('library.issues.store'), ['copy_id' => $copy->id, 'member_user_id' => $member->id, 'due_date' => today()->addWeek()->toDateString()])->assertSessionHasErrors('copy_id');
        $this->post(route('library.catalog.copies.status', $copy->id), ['status' => 'available'])->assertSessionHas('success');
        $this->post(route('library.issues.store'), ['copy_id' => $copy->id, 'member_user_id' => $member->id, 'due_date' => today()->addWeek()->toDateString()])->assertSessionHas('success');
        $this->post(route('library.catalog.copies.status', $copy->id), ['status' => 'available'])->assertStatus(409);
        $this->get(route('library.catalog.index'))->assertOk()->assertSee('Updated book')->assertSee('Issued')->assertDontSee('Foreign book');
    }

    public function test_transport_configure_driver_vehicle_route_stop_and_forbid_under_capacity_reassignment(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $manager = $this->actor($a, 'transport_manager', 'manager');
        $foreignDriver = TransportDriver::create(['school_id' => $b->id, 'full_name' => 'Foreign driver']);
        $foreignVehicle = TransportVehicle::create(['school_id' => $b->id, 'registration_no' => 'B123', 'capacity' => 10, 'status' => 'active']);
        $this->actingAs($manager)->post(route('transport.setup.drivers'), ['full_name' => 'Local driver', 'license_no' => 'TEST-LIC'])->assertSessionHas('success');
        $driver = TransportDriver::where('school_id', $a->id)->firstOrFail();
        $this->post(route('transport.setup.vehicles'), ['registration_no' => 'TEST-A', 'capacity' => 2, 'driver_id' => $foreignDriver->id])->assertSessionHasErrors('driver_id');
        $this->post(route('transport.setup.vehicles'), ['registration_no' => 'TEST-A', 'capacity' => 2, 'driver_id' => $driver->id])->assertSessionHas('success');
        $vehicle = TransportVehicle::where('school_id', $a->id)->firstOrFail();
        $this->post(route('transport.setup.routes'), ['route_name' => 'Wrong route', 'fee_amount' => 500, 'vehicle_id' => $foreignVehicle->id])->assertSessionHasErrors('vehicle_id');
        $this->post(route('transport.setup.routes'), ['route_name' => 'Synthetic route', 'fee_amount' => 500, 'vehicle_id' => $vehicle->id, 'driver_id' => $driver->id])->assertSessionHas('success');
        $route = TransportRoute::where('school_id', $a->id)->firstOrFail();
        $this->post(route('transport.setup.stops', $route->id), ['stop_name' => 'Synthetic stop', 'sequence_no' => 1, 'pickup_time' => '07:30'])->assertSessionHas('success');
        $this->post(route('transport.setup.stops', $route->id), ['stop_name' => 'Duplicate stop', 'sequence_no' => 1])->assertSessionHasErrors('sequence_no');
        $stop = TransportStop::where('route_id', $route->id)->firstOrFail();
        foreach (['child1', 'child2'] as $name) {
            $student = Student::create(['school_id' => $a->id, 'student_number' => 'STU-'.$name, 'full_name' => $name, 'email' => $name.'@example.test', 'status' => 'Active']);
            TransportAllocation::create(['school_id' => $a->id, 'student_id' => $student->id, 'route_id' => $route->id, 'stop_id' => $stop->id, 'academic_session' => '2026-27', 'status' => 'active']);
        }
        $small = TransportVehicle::create(['school_id' => $a->id, 'registration_no' => 'SMALL', 'capacity' => 1, 'status' => 'active']);
        $this->post(route('transport.setup.assignment', $route->id), ['vehicle_id' => $small->id])->assertSessionHasErrors('vehicle_id');
        $this->assertSame($vehicle->id, $route->fresh()->vehicle_id);
        $this->post(route('transport.setup.assignment', $route->id), ['vehicle_id' => $foreignVehicle->id])->assertSessionHasErrors('vehicle_id');
        $this->get(route('transport.setup.index'))->assertOk()->assertSee('Synthetic route')->assertSee('Synthetic stop')->assertDontSee('Foreign driver');
    }
}
