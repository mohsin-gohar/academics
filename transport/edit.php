<?php
$page_title = 'Edit Driver';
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

$section = $_GET['section'] ?? 'driver';
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$driver = null;
if ($canManage) {
    $stmt = $pdo->prepare("SELECT d.*, u.full_name as user_full_name, u.email as user_email FROM drivers d JOIN users u ON d.user_id = u.id WHERE d.id = ? AND d.school_id = ?");
    $stmt->execute([$id, $schoolId]);
    $driver = $stmt->fetch();
}

if (!$driver) {
    echo "Driver not found.";
    exit;
}
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-tie me-2 text-primary"></i> Edit Driver</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../update.php">
            <input type="hidden" name="id" value="<?php echo (int)$driver['id']; ?>">
            <input type="hidden" name="section" value="driver">
            <div class="mb-3">
                <label class="form-label small fw-medium">Full Name</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo e($driver['user_full_name']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($driver['user_email']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">License Number</label>
                <input type="text" name="license_number" class="form-control" value="<?php echo e($driver['license_number']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?php echo e($driver['phone'] ?: ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" class="form-control" value="<?php echo e($driver['emergency_contact_name'] ?: ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Emergency Contact Phone</label>
                <input type="text" name="emergency_contact_phone" class="form-control" value="<?php echo e($driver['emergency_contact_phone'] ?: ''); ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Driver</button>
            <a href="?" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>