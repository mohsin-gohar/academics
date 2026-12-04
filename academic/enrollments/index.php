<?php
$page_title = 'Academic Enrollments';
require_once '../../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
$classes = [];
$students = [];
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$selectedYearId = isset($_GET['year_id']) ? (int)$_GET['year_id'] : (!empty($classes) ? 0 : 0);

$flash = getFlashMessage();
$flashType = $flash['type'] ?? '';
$flashText = $flash['text'] ?? '';
?>

<?php if ($flash): ?>
<div class="alert alert-<?php echo $flashType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
    <?php echo e($flashText); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header"><span><i class="fas fa-user-graduate me-2 text-primary"></i>Enroll Student</span></div>
    <div class="card-body">
        <?php if ($selectedClassId > 0 && isStaff()): ?>
        <form method="post" action="save.php" class="row g-3">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="enroll">
            <input type="hidden" name="class_id" value="<?php echo $selectedClassId; ?>">
            <div class="col-md-4">
                <label class="form-label">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student...</option>
                    <?php
                    $stmt = $pdo->prepare("SELECT u.id, u.full_name FROM users u JOIN students s ON s.user_id = u.id AND s.school_id = u.school_id WHERE u.school_id = ? ORDER BY u.full_name ASC LIMIT 200");
                    $stmt->execute([$schoolId]);
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
                        echo '<option value="' . (int)$u['id'] . '">' . e($u['full_name']) . ' (id ' . (int)$u['id'] . ')</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-user-plus me-1"></i> Enroll</button>
            </div>
        </form>
        <?php else: ?>
        <div class="alert alert-warning">Select a class to enroll a student.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><span><i class="fas fa-exchange-alt me-2 text-primary"></i>Enrollment Records</span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>ID</th><th>Student</th><th>Class</th><th>Year</th><th>Status</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>
                    <?php
                    $stmt = $pdo->prepare("SELECT e.*, c.section AS class_section, c.grade_level AS class_grade FROM enrollments e
                        JOIN classes c ON c.id = e.class_id AND c.school_id = e.school_id
                        WHERE e.school_id = ? ORDER BY e.id DESC LIMIT 100");
                    $stmt->execute([$schoolId]);
                    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($enrollments as $e): ?>
                    <tr>
                        <td><?php echo (int)$e['id']; ?></td>
                        <td><?php echo (int)$e['student_id']; ?></td>
                        <td><?php echo (int)$e['class_id']; ?></td>
                        <td><?php echo (int)$e['academic_year_id']; ?></td>
                        <td><span class="badge bg-<?php echo $e['status'] === 'enrolled' ? 'success' : 'secondary'; ?>"><?php echo e($e['status']); ?></span></td>
                        <td class="text-end">
                            <form method="post" action="../academic/enrollments/save.php" class="d-inline" onsubmit="return confirm('Transfer this enrollment?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="transfer">
                                <input type="hidden" name="enrollment_id" value="<?php echo (int)$e['id']; ?>">
                                <input type="hidden" name="new_class_id" value="<?php echo (int)$e['class_id']; ?>">
                                <input type="hidden" name="new_year_id" value="<?php echo (int)$e['academic_year_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Transfer to this class"><i class="fas fa-exchange-alt"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($enrollments)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">No enrollments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
