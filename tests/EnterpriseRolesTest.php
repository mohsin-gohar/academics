<?php
/**
 * Enterprise Roles, Permission Engine & Module Schema Tests
 * Covers: Principal, Accountant, HR Manager, Librarian, Transport Manager
 * plus the central can() permission matrix and the 0015 module schema.
 */
class EnterpriseRolesTest {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /** Run a callback with a temporary session role, always restoring the original. */
    private function withRole(string $role, callable $cb) {
        $original = $_SESSION['user_role'] ?? null;
        $_SESSION['user_role'] = $role;
        try {
            return $cb();
        } finally {
            if ($original === null) {
                unset($_SESSION['user_role']);
            } else {
                $_SESSION['user_role'] = $original;
            }
        }
    }

    public function run() {
        $results = [];

        // --- 1. Role helpers ---------------------------------------------------
        $helperMap = [
            'principal' => 'isPrincipal',
            'accountant' => 'isAccountant',
            'hr_manager' => 'isHRManager',
            'librarian' => 'isLibrarian',
            'transport_manager' => 'isTransportManager',
        ];
        foreach ($helperMap as $role => $fn) {
            $own = $this->withRole($role, fn() => $fn());
            $other = $this->withRole($role, fn() => $role !== 'principal' ? isPrincipal() : isAccountant());
            $results[] = [
                'name' => "$fn() is true for $role and false for another role",
                'pass' => $own === true && $other === false,
            ];
        }

        // --- 2. isStaff() includes every specialist role ------------------------
        foreach (array_keys($helperMap) as $role) {
            $results[] = [
                'name' => "isStaff() recognizes the $role role",
                'pass' => $this->withRole($role, fn() => isStaff()) === true,
            ];
        }

        // --- 3. Permission matrix ----------------------------------------------
        $matrixCases = [
            // [role, permission, expected]
            ['principal', 'academic.manage', true],
            ['principal', 'leave.approve', true],
            ['principal', 'expenses.approve', true],
            ['principal', 'fees.manage', false],
            ['principal', 'platform.manage', false],
            ['accountant', 'fees.manage', true],
            ['accountant', 'payments.record', true],
            ['accountant', 'expenses.manage', true],
            ['accountant', 'hr.manage', false],
            ['accountant', 'payroll.manage', false],
            ['hr_manager', 'hr.manage', true],
            ['hr_manager', 'payroll.manage', true],
            ['hr_manager', 'leave.approve', true],
            ['hr_manager', 'fees.manage', false],
            ['librarian', 'library.manage', true],
            ['librarian', 'reports.view', true],
            ['librarian', 'fees.manage', false],
            ['librarian', 'transport.manage', false],
            ['transport_manager', 'transport.manage', true],
            ['transport_manager', 'library.manage', false],
            ['teacher', 'attendance.manage', true],
            ['teacher', 'grades.enter', true],
            ['teacher', 'fees.manage', false],
            ['student', 'fees.manage', false],
            ['student', 'grades.enter', false],
            ['parent', 'fees.manage', false],
            ['school_admin', 'fees.manage', true],
            ['school_admin', 'hr.manage', true],
            ['school_admin', 'platform.manage', false],
            ['super_admin', 'platform.manage', true],
            ['super_admin', 'fees.manage', true],
        ];
        foreach ($matrixCases as [$role, $perm, $expected]) {
            $actual = $this->withRole($role, fn() => can($perm));
            $results[] = [
                'name' => "can('$perm') is " . ($expected ? 'granted' : 'denied') . " for $role",
                'pass' => $actual === $expected,
            ];
        }

        // --- 4. Home routing -----------------------------------------------------
        $homeMap = [
            'principal' => 'dashboard/principal.php',
            'accountant' => 'dashboard/accountant.php',
            'hr_manager' => 'dashboard/hr-manager.php',
            'librarian' => 'dashboard/librarian.php',
            'transport_manager' => 'dashboard/transport-manager.php',
        ];
        foreach ($homeMap as $role => $expected) {
            $results[] = [
                'name' => "tenant_home_for_role('$role') routes to $expected",
                'pass' => tenant_home_for_role($role) === $expected,
            ];
        }

        // --- 5. Labels -----------------------------------------------------------
        $results[] = [
            'name' => 'tenant_role_label() names the new roles',
            'pass' => tenant_role_label('principal') === 'Principal'
                && tenant_role_label('accountant') === 'Accountant'
                && tenant_role_label('hr_manager') === 'HR Manager'
                && tenant_role_label('librarian') === 'Librarian'
                && tenant_role_label('transport_manager') === 'Transport Manager',
        ];

        // --- 6. users.role enum includes the new roles ----------------------------
        try {
            $col = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch(PDO::FETCH_ASSOC);
            $type = (string)($col['Type'] ?? '');
            $allPresent = true;
            foreach (array_merge(array_keys($helperMap), ['super_admin', 'school_admin', 'teacher', 'student', 'parent']) as $r) {
                if (strpos($type, "'$r'") === false) { $allPresent = false; break; }
            }
            $results[] = [
                'name' => 'users.role enum supports all ten canonical roles',
                'pass' => $allPresent,
            ];
        } catch (Throwable $e) {
            $results[] = ['name' => 'users.role enum supports all ten canonical roles', 'pass' => false];
        }

        // --- 7. Module tables exist ----------------------------------------------
        $requiredTables = [
            'departments', 'designations', 'employee_profiles', 'salary_structures',
            'payroll_periods', 'payroll_items',
            'library_categories', 'library_authors', 'library_books', 'library_copies', 'library_issues',
            'transport_drivers', 'transport_vehicles', 'transport_routes', 'transport_stops',
            'transport_allocations', 'transport_fuel_records', 'transport_maintenance',
        ];
        try {
            $existing = $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            $existing = array_fill_keys($existing, true);
            $missing = array_values(array_filter($requiredTables, fn($t) => !isset($existing[$t])));
            $results[] = [
                'name' => 'All HR, Library and Transport tables exist (' . count($requiredTables) . ' expected)',
                'pass' => count($missing) === 0,
            ];
        } catch (Throwable $e) {
            $results[] = ['name' => 'All HR, Library and Transport tables exist', 'pass' => false];
        }

        // --- 8. Tenant scoping on new tables -------------------------------------
        foreach (['library_books', 'transport_vehicles', 'payroll_items', 'employee_profiles'] as $table) {
            try {
                $col = $this->pdo->query("SHOW COLUMNS FROM `$table` LIKE 'school_id'")->fetch(PDO::FETCH_ASSOC);
                $results[] = [
                    'name' => "$table is tenant-scoped (school_id NOT NULL)",
                    'pass' => $col !== false && ($col['Null'] ?? 'YES') === 'NO',
                ];
            } catch (Throwable $e) {
                $results[] = ['name' => "$table is tenant-scoped (school_id NOT NULL)", 'pass' => false];
            }
        }

        // --- 9. Permission matrix covers every role ------------------------------
        $matrix = permission_matrix();
        $allRolesCovered = true;
        foreach (['super_admin', 'school_admin', 'admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager', 'teacher', 'student', 'parent'] as $r) {
            if (!array_key_exists($r, $matrix)) { $allRolesCovered = false; break; }
        }
        $results[] = [
            'name' => 'permission_matrix() defines an entry for every canonical role',
            'pass' => $allRolesCovered,
        ];

        // --- 10. Unknown roles get no permissions --------------------------------
        $results[] = [
            'name' => 'Unknown roles receive no permissions (fail closed)',
            'pass' => $this->withRole('intruder_role', fn() => can('fees.manage') === false && can('platform.manage') === false),
        ];

        return $results;
    }
}
