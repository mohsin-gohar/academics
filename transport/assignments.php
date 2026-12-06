<?php
$page_title = 'Transport Assignments';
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

$section = $_GET['section'] ?? 'list';

if ($section === 'list') {
    $assignments = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT st.*, s.full_name as student_full_name, r.route_name, v.vehicle_number, d.full_name as driver_full_name FROM student_transport st LEFT JOIN students s ON st.student_id = s.id LEFT JOIN routes r ON st.route_id = r.id LEFT JOIN vehicles v ON st.vehicle_id = v.id LEFT JOIN drivers d ON st.driver_id = d.id WHERE st.school_id = ORDER BY st.assigned_date DESC");
        $stmt->execute([$schoolId]);
        $assignments = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-friends me-2 text-primary"></i> Student Transport Assignments</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> New Assignment</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($assignments)): ?>
        <p class="text-muted">No transport assignments found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Student</th><th>Route</th><th>Vehicle</th><th>Driver</th><th>Assigned Date</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                <tr>
                    <td><?php echo e($a['student_full_name'] ?: 'Unknown'); ?></td>
                    <td><?php echo e($a['route_name'] ?: 'General'); ?></td>
                    <td><?php echo e($a['vehicle_number'] ?: 'Unassigned'); ?></td>
                    <td><?php echo e($a['driver_full_name'] ?: 'Unassigned'); ?></td>
                    <td><?php echo e($a['assigned_date'] ?: '-'); ?></td>
                    <td><span class="badge bg-<?php echo $a['status'] === 'Active' ? 'success' : ($a['status'] === 'Completed' ? 'info' : 'secondary'); ?>"><?php echo e($a['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=edit&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Remove this assignment?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php
}

if ($section === 'add') {
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-friends me-2 text-primary"></i> New Assignment</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../create.php?section=assignment">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    // Get students from this school
        $stStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
        $stStmt->execute([$schoolId]);
        foreach ($stStmt->fetchAll() as $s) {
            echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
        }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Route</label>
                <select name="route_id" class="form-select">
                    <option value="">General (no route)</option>
                    <?php
                    if ($canManage) {
                        $rStmt = $pdo->prepare("SELECT id, route_name FROM routes WHERE school_id = ORDER BY route_name");
                        $rStmt->execute([$schoolId]);
                        foreach ($rStmt->fetchAll() as $r) {
                            echo '<option value="' . $r['id'] . '">' . e($r['route_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Vehicle</label>
                <select name="vehicle_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $vStmt = $pdo->prepare("SELECT id, vehicle_number FROM vehicles WHERE school_id = AND status = 'Active' ORDER BY vehicle_number");
                        $vStmt->execute([$schoolId]);
                        foreach ($vStmt->fetchAll() as $v) {
                            echo '<option value="' . $v['id'] . '">' . e($v['vehicle_number']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Driver</label>
                <select name="driver_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $drStmt = $pdo->prepare("SELECT id, full_name FROM drivers WHERE school_id = ORDER BY full_name");
                        $drStmt->execute([$schoolId]);
                        foreach ($drStmt->fetchAll() as $d) {
                            echo '<option value="' . $d['id'] . '">' . e($d['full_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Assigned Date</label>
                <input type="date" name="assigned_date" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Create Assignment</button>
            <a href="assignments.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        header('Location: assignments.php');
        exit;
    }

    $assignment = null;
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT st.*, s.full_name as student_full_name, r.route_name, v.vehicle_number, d.full_name as driver_full_name FROM student_transport st LEFT JOIN students s ON st.student_id = s.id LEFT JOIN routes r ON st.route_id = r.id LEFT JOIN vehicles v ON st.vehicle_id = v.id LEFT JOIN drivers d ON st.driver_id = d.id WHERE st.id = ? AND st.school_id = ?");
        $stmt->execute([$id, $schoolId]);
        $assignment = $stmt->fetch();
    }

    if (!$assignment) {
        echo "Assignment not found.";
        exit;
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-friends me-2 text-primary"></i> Edit Assignment</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../update.php">
            <input type="hidden" name="id" value="<?php echo (int)$assignment['id']; ?>">
            <input type="hidden" name="section" value="assignment">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $stStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
                    $stStmt->execute([$schoolId]);
                    foreach ($stStmt->fetchAll() as $s) {
                        $selected = ($s['id'] == $assignment['student_id']) ? 'selected' : '';
                        echo '<option value="' . $s['id'] . '" ' . $selected . '>' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Route</label>
                <select name="route_id" class="form-select">
                    <option value="">General (no route)</option>
                    <?php
                    if ($canManage) {
                        $rStmt = $pdo->prepare("SELECT id, route_name FROM routes WHERE school_id = ORDER BY route_name");
                        $rStmt->execute([$schoolId]);
                        foreach ($rStmt->fetchAll() as $r) {
                            $selected = ($r['id'] == $assignment['route_id']) ? 'selected' : '';
                            echo '<option value="' . $r['id'] . '" ' . $selected . '>' . e($r['route_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Vehicle</label>
                <select name="vehicle_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $vStmt = $pdo->prepare("SELECT id, vehicle_number FROM vehicles WHERE school_id = AND status = 'Active' ORDER BY vehicle_number");
                        $vStmt->execute([$schoolId]);
                        foreach ($vStmt->fetchAll() as $v) {
                            $selected = ($v['id'] == $assignment['vehicle_id']) ? 'selected' : '';
                            echo '<option value="' . $v['id'] . '" ' . $selected . '>' . e($v['vehicle_number']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Driver</label>
                <select name="driver_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $drStmt = $pdo->prepare("SELECT id, full_name FROM drivers WHERE school_id = ORDER BY full_name");
                        $drStmt->execute([$schoolId]);
                        foreach ($drStmt->fetchAll() as $d) {
                            $selected = ($d['id'] == $assignment['driver_id']) ? 'selected' : '';
                            echo '<option value="' . $d['id'] . '" ' . $selected . '>' . e($d['full_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Assigned Date</label>
                <input type="date" name="assigned_date" class="form-control" value="<?php echo e($assignment['assigned_date'] ?: date('Y-m-d')); ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Assignment</button>
            <a href="assignments.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

require_once '../includes/footer.php';