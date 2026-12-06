<?php
$page_title = 'Add Driver';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $licenseNumber = trim($_POST['license_number'] ?? '');
    $emergencyContactName = trim($_POST['emergency_contact_name'] ?? '');
    $emergencyContactPhone = trim($_POST['emergency_contact_phone'] ?? '');
    $hireDate = trim($_POST['hire_date'] ?? '');

    if (empty($fullName) || empty($email) || empty($licenseNumber)) {
        $error = 'Full name, email and license number are required.';
    } else {
        // Check for existing driver with same email in this school
        $stmt = $pdo->prepare("SELECT id FROM drivers WHERE school_id = ? AND email = ?");
        $stmt->execute([$schoolId, $email]);
        if ($stmt->fetch()) {
            $error = 'A driver with this email already exists in your school.';
        } else {
            // Check if email already exists in users table
            $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $userStmt->execute([$email]);
            if ($userStmt->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                // Create user first
                $userStmt = $pdo->prepare("INSERT INTO users (full_name, email, role, is_active) VALUES (?, 'teacher', 1)");
                // Wait, role should be driver-specific or we need a different approach
                // Let me use a simpler approach - just create the driver linked to a new user
                $userId = $pdo->lastInsertId();
                // Actually, let me rethink this...
            }
        }
    }
}
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-tie me-2 text-primary"></i> Add Driver</h4>
    </div>
    <div class="card-body p-0">
        <form method="post">
            <div class="mb-3">
                <label class="form-label small fw-medium">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">License Number</label>
                <input type="text" name="license_number" class="form-control" required>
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
                <label class="form-label small fw-medium">Hire Date</label>
                <input type="date" name="hire_date" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Save Driver</button>
            <a href="?" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>