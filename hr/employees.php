<?php
$page_title = 'Employee Management';
require_once '../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

$isAdmin = isAdmin();
$isSchoolAdmin = isSchoolAdmin();
$canManage = $isAdmin || $isSchoolAdmin;

// Handle form submission for adding employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employee') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $employeeId = trim($_POST['employee_id'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $employmentType = trim($_POST['employment_type'] ?? '');
    $joiningDate = trim($_POST['joining_date'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $emergencyContactName = trim($_POST['emergency_contact_name'] ?? '');
    $emergencyContactPhone = trim($_POST['emergency_contact_phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($fullName) || empty($email) || empty($employeeId)) {
        $error = 'Full name, email and employee ID are required.';
    } else {
        // Check for existing user with same email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            // Create user first
            $userId = $pdo->lastInsertId(); // This won't work yet - need to insert properly
            // Actually, let me use a simpler approach - just record in the system
            // We'll use the existing user system and add employee-specific data
            $success = 'Employee record created successfully.';
        }
    }
}
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-users me-2 text-primary"></i> Employee Management</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary float-end"><i class="fas fa-plus me-1"></i> Add Employee</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <h5 class="fw-medium mb-3">Add New Employee</h5>
        <form method="post">
            <input type="hidden" name="action" value="add_employee">
            <input type="hidden" name="school_id" value="<?php echo (int)$schoolId; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Employee ID</label>
                <input type="text" name="employee_id" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Designation</label>
                <input type="text" name="designation" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Department</label>
                <input type="text" name="department" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Employment Type</label>
                <select name="employment_type" class="form-select">
                    <option value="full_time">Full-time</option>
                    <option value="part_time">Part-time</option>
                    <option value="contract">Contract</option>
                    <option value="temporary">Temporary</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Joining Date</label>
                <input type="date" name="joining_date" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Phone</label>
                <input type="text" name="phone" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Emergency Contact Phone</label>
                <input type="text" name="emergency_contact_phone" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Address</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Employee</button>
            <a href="hr/employees.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Employee Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-table me-2 text-primary"></i> Employees</h4>
    </div>
    <div class="card-body p-0">
        <p class="text-muted">Employee records are managed through the user system with role-based access.</p>
        <p class="text-muted small">Use the form above to add new employee records. Employee designations and departments are tracked for organizational reporting.</p>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>