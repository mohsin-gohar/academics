<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class CampusController extends Controller
{
    public const ACADEMIC = ['school_admin','admin','principal','teacher'];
    public const CAREERS = ['school_admin','admin','principal','hr_manager'];
    protected const ZONE = 'Asia/Karachi';

    protected function school(array $roles): int
    {
        $user = auth()->user();
        abort_unless($user->school_id && in_array($user->role, $roles, true), 403);
        return $user->school_id;
    }

    protected function student(int $school, bool $lock = false): Student
    {
        $this->school(['student']);
        return Student::where('school_id', $school)->where('user_id', auth()->id())
            ->where('status', 'Active')->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    protected function table(string $table, int $school)
    {
        return DB::table($table)->where('school_id', $school);
    }

    protected function reject(bool $condition, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages(['campus' => $message]);
        }
    }
}
