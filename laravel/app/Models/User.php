<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'full_name',
        'email',
        'password',
        'role',
        'is_active',
        'session_version',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'session_version' => 'integer',
        'must_change_password' => 'boolean',
    ];

    /**
     * The canonical roles supported by the Academics ERP.
     */
    public const ROLES = [
        'super_admin',
        'school_admin',
        'admin',
        'principal',
        'accountant',
        'hr_manager',
        'librarian',
        'transport_manager',
        'teacher',
        'student',
        'parent',
    ];

    /**
     * Roles scoped to a single school (all except super_admin).
     */
    public const TENANT_SCOPED_ROLES = [
        'school_admin', 'principal', 'accountant', 'hr_manager', 'librarian',
        'transport_manager', 'teacher', 'student', 'parent', 'admin',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function studentProfile()
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    public function employeeProfile()
    {
        return $this->hasOne(EmployeeProfile::class, 'user_id');
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }

    public function libraryIssues()
    {
        return $this->hasMany(LibraryIssue::class, 'member_user_id');
    }

    public function issuedLibraryCopies()
    {
        return $this->hasMany(LibraryIssue::class, 'issued_by');
    }

    public function payrollItems()
    {
        return $this->hasMany(PayrollItem::class, 'user_id');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'user_id');
    }

    public function approvedLeaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'approved_by');
    }

    public function activities()
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    /**
     * Role checks (mirror the legacy RBAC helpers).
     */
    public function isSuperAdmin(): bool { return $this->role === 'super_admin'; }
    public function isSchoolAdmin(): bool { return $this->role === 'school_admin'; }
    public function isAdmin(): bool { return in_array($this->role, ['admin', 'super_admin', 'school_admin'], true); }
    public function isPrincipal(): bool { return $this->role === 'principal'; }
    public function isAccountant(): bool { return $this->role === 'accountant'; }
    public function isHrManager(): bool { return $this->role === 'hr_manager'; }
    public function isLibrarian(): bool { return $this->role === 'librarian'; }
    public function isTransportManager(): bool { return $this->role === 'transport_manager'; }
    public function isTeacher(): bool { return $this->role === 'teacher'; }
    public function isStudent(): bool { return $this->role === 'student'; }
    public function isParent(): bool { return $this->role === 'parent'; }

    /**
     * Staff role (admin, teacher, or any specialist staff role).
     */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isTeacher() || $this->isPrincipal()
            || $this->isAccountant() || $this->isHrManager() || $this->isLibrarian()
            || $this->isTransportManager();
    }

    /**
     * School-level management gates.
     */
    public function isSchoolManagement(): bool
    {
        return $this->isSuperAdmin() || $this->isSchoolAdmin() || $this->isAdmin() || $this->isPrincipal();
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * The school this user belongs to (null for super_admin).
     */
    public function getSchoolIdAttribute(?int $value): ?int
    {
        return $this->isSuperAdmin() ? null : $value;
    }

    public function scopeSchoolScoped($query)
    {
        return $query->whereNotNull('school_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }
}
