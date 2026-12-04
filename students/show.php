<?php
$page_title = 'Student Details';
require_once '../includes/header.php';
requireAuth();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { 
    header('Location: ' . (isStaff() ? 'index.php' : '../dashboard.php')); 
    exit; 
}

// Parents may only open children linked to their own account in their school.
if (isParent()) {
    $stmt = $pdo->prepare("SELECT 1 FROM parent_student WHERE parent_id = ? AND student_id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id'], $id, currentSchoolId()]);
    if (!$stmt->fetchColumn()) {
        header('Location: ../parent/children.php?error=' . urlencode('That student is not linked to your account.'));
        exit;
    }
}

// Student can only view their own profile - gracefully redirect instead of 403
if (!isStaff() && !isParent()) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $ownId = (int)$stmt->fetchColumn();
    if ($ownId && $id !== $ownId) {
        header('Location: show.php?id=' . $ownId);
        exit;
    } elseif (!$ownId) {
        header('Location: ../dashboard.php');
        exit;
    }
}

$stmt = $pdo->prepare("SELECT s.*, u.is_active as user_active, u.last_login FROM students s LEFT JOIN users u ON s.user_id = u.id AND u.school_id = s.school_id WHERE s.id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student) { header('Location: index.php?error=' . urlencode('Student not found.')); exit; }
require_record_school($student);

// Enrollments (class-based academic enrollments plus legacy course enrollments)
$stmt = $pdo->prepare(
    "SELECT e.*, c.course_code, c.course_name, cl.grade_level, cl.section, y.year_label
     FROM enrollments e
     LEFT JOIN courses c ON c.id = e.course_id AND c.school_id = e.school_id
     LEFT JOIN classes cl ON cl.id = e.class_id AND cl.school_id = e.school_id
     LEFT JOIN academic_years y ON y.id = e.academic_year_id AND y.school_id = e.school_id
     WHERE e.student_id = ? AND e.school_id = ?
     ORDER BY e.enrollment_date DESC, e.id DESC"
);
$stmt->execute([$id, (int)$student['school_id']]);
$enrollments = $stmt->fetchAll();

// Guardian links and lifecycle history (Phase 4)
$stmt = $pdo->prepare(
    "SELECT ps.*, u.full_name, u.email, u.is_active
     FROM parent_student ps
     JOIN users u ON u.id = ps.parent_id AND u.school_id = ps.school_id
     WHERE ps.school_id = ? AND ps.student_id = ?
     ORDER BY ps.is_primary DESC, ps.id ASC"
);
$stmt->execute([(int)$student['school_id'], $id]);
$guardians = $stmt->fetchAll();

$lifecycle = [];
try {
    $stmt = $pdo->prepare(
        "SELECT e.*, u.full_name AS actor_name
         FROM student_lifecycle_events e
         LEFT JOIN users u ON u.id = e.actor_user_id
         WHERE e.school_id = ? AND e.student_id = ?
         ORDER BY e.created_at DESC, e.id DESC LIMIT 50"
    );
    $stmt->execute([(int)$student['school_id'], $id]);
    $lifecycle = $stmt->fetchAll();
} catch (PDOException $e) {
    $lifecycle = [];
}

// Tasks
$stmt = $pdo->prepare("SELECT t.*, c.course_name FROM tasks t LEFT JOIN courses c ON t.course_id = c.id AND c.school_id = t.school_id WHERE t.student_id = ? AND t.school_id = ? ORDER BY t.created_at DESC");
$stmt->execute([$id, (int)$student['school_id']]);
$tasks = $stmt->fetchAll();

// Task stats
$taskStats = ['total' => 0, 'completed' => 0, 'pending' => 0, 'in_progress' => 0];
foreach ($tasks as $t) {
    $taskStats['total']++;
    if ($t['status'] === 'Completed') $taskStats['completed']++;
    elseif ($t['status'] === 'Pending') $taskStats['pending']++;
    elseif ($t['status'] === 'In Progress') $taskStats['in_progress']++;
}
?>

<div class="row mb-3">
    <div class="col-12">
        <a href="<?php echo isStaff() ? 'index.php' : '../dashboard.php'; ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> <?php echo isStaff() ? 'Back to Students' : 'Back to Dashboard'; ?>
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Profile Card -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="mb-3">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:80px;height:80px;font-size:2rem;">
                        <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                    </div>
                </div>
                <h4 class="mb-1"><?php echo e($student['full_name']); ?></h4>
                <p class="text-muted mb-1"><?php echo e($student['student_number']); ?></p>
                <?php if (!empty($student['admission_number'])): ?>
                <p class="text-muted mb-2"><small>Admission: <?php echo e($student['admission_number']); ?></small></p>
                <?php endif; ?>
                <span class="badge bg-<?php echo $student['status'] === 'Active' ? 'success' : 'secondary'; ?> mb-3"><?php echo e($student['status']); ?></span>
                
                <hr>
                <div class="text-start">
                    <p class="mb-1"><i class="fas fa-envelope me-2 text-muted"></i><?php echo e($student['email']); ?></p>
                    <?php if ($student['phone']): ?>
                    <p class="mb-1"><i class="fas fa-phone me-2 text-muted"></i><?php echo e($student['phone']); ?></p>
                    <?php endif; ?>
                    <?php if ($student['date_of_birth']): ?>
                    <p class="mb-1"><i class="fas fa-birthday-cake me-2 text-muted"></i><?php echo formatDate($student['date_of_birth']); ?></p>
                    <?php endif; ?>
                    <?php if ($student['gender']): ?>
                    <p class="mb-1"><i class="fas fa-venus-mars me-2 text-muted"></i><?php echo e($student['gender']); ?></p>
                    <?php endif; ?>
                    <p class="mb-1"><i class="fas fa-calendar me-2 text-muted"></i>Enrolled: <?php echo formatDate($student['enrollment_date']); ?></p>
                    <?php if ($student['address']): ?>
                    <p class="mb-1"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?php echo e($student['address']); ?></p>
                    <?php endif; ?>
                </div>
                
                <?php if (isStaff()): ?>
                <hr>
                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <a href="edit.php?id=<?php echo $student['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit me-1"></i>Edit</a>
                    <?php if (isSchoolManagement()): ?>
                    <a href="lifecycle.php?id=<?php echo $student['id']; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-arrows-rotate me-1"></i>Lifecycle</a>
                    <?php endif; ?>
                    <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Delete this student?');">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="id" value="<?php echo (int)$student['id']; ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1"></i>Delete</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><i class="fas fa-people-roof me-2 text-primary"></i>Guardians (<?php echo count($guardians); ?>)</div>
            <div class="card-body">
                <?php if (!$guardians): ?>
                <p class="text-muted mb-0">No guardian accounts linked.</p>
                <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($guardians as $guardian): ?>
                    <li class="border-bottom py-2">
                        <div class="fw-semibold"><?php echo e($guardian['full_name']); ?>
                            <?php if ((int)$guardian['is_primary'] === 1): ?><span class="badge bg-primary">Primary</span><?php endif; ?>
                        </div>
                        <div class="small text-muted"><?php echo e($guardian['email']); ?><?php echo $guardian['relationship'] ? ' · ' . e($guardian['relationship']) : ''; ?></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Task Stats -->
        <div class="card mt-3">
            <div class="card-header"><i class="fas fa-chart-pie me-2"></i>Task Summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span>Total</span><strong><?php echo $taskStats['total']; ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span>Completed</span><strong class="text-success"><?php echo $taskStats['completed']; ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span>Pending</span><strong class="text-secondary"><?php echo $taskStats['pending']; ?></strong></div>
                <div class="d-flex justify-content-between"><span>In Progress</span><strong class="text-info"><?php echo $taskStats['in_progress']; ?></strong></div>
            </div>
        </div>
    </div>
    
    <!-- Enrollments & Tasks -->
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-book me-2 text-primary"></i>Enrollments (<?php echo count($enrollments); ?>)</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($enrollments)): ?>
                    <div class="empty-state"><i class="fas fa-book-open"></i><h5>No enrollments</h5></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Course / Class</th><th>Enrolled</th><th>Status</th><th>Grade</th></tr></thead>
                            <tbody>
                                <?php foreach ($enrollments as $e): ?>
                                <tr>
                                    <td>
                                        <?php if ($e['class_id']): ?>
                                        <strong>Grade <?php echo (int)$e['grade_level']; ?>-<?php echo e($e['section']); ?></strong>
                                        <span class="text-muted small">· <?php echo e($e['year_label'] ?: 'No year'); ?></span>
                                        <?php elseif ($e['course_id']): ?>
                                        <strong><?php echo e($e['course_code']); ?></strong> - <?php echo e($e['course_name']); ?>
                                        <?php else: ?>
                                        <span class="text-muted">Legacy enrollment</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formatDate($e['enrollment_date']); ?></td>
                                    <td><span class="badge bg-<?php echo $e['status'] === 'Enrolled' ? 'primary' : ($e['status'] === 'Completed' ? 'success' : 'secondary'); ?>"><?php echo e($e['status']); ?></span></td>
                                    <td><?php echo e($e['grade'] ?: '-'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header"><i class="fas fa-tasks me-2 text-primary"></i>Assigned Tasks (<?php echo count($tasks); ?>)</div>
            <div class="card-body p-0">
                <?php if (empty($tasks)): ?>
                    <div class="empty-state"><i class="fas fa-clipboard-list"></i><h5>No tasks assigned</h5></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Title</th><th>Priority</th><th>Status</th><th>Due Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($tasks as $t): ?>
                                <tr>
                                    <td><?php echo e($t['title']); ?></td>
                                    <td><span class="badge priority-<?php echo strtolower($t['priority']); ?>"><?php echo e($t['priority']); ?></span></td>
                                    <td><span class="badge bg-<?php echo $t['status'] === 'Completed' ? 'success' : ($t['status'] === 'In Progress' ? 'warning' : 'secondary'); ?>"><?php echo e($t['status']); ?></span></td>
                                    <td><?php echo $t['due_date'] ? formatDate($t['due_date']) : '-'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Lifecycle history (<?php echo count($lifecycle); ?>)</div>
            <div class="card-body">
                <?php if (!$lifecycle): ?>
                <p class="text-muted mb-0">No lifecycle events recorded.</p>
                <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach (array_slice($lifecycle, 0, 10) as $event): ?>
                    <li class="d-flex gap-3 py-2 border-bottom">
                        <div class="text-muted small text-nowrap"><?php echo e(formatDateTime($event['created_at'])); ?></div>
                        <div>
                            <div><?php echo e($event['description']); ?></div>
                            <div class="small text-muted"><?php echo e(str_replace('_', ' ', $event['event_type'])); ?><?php echo $event['actor_name'] ? ' · ' . e($event['actor_name']) : ''; ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
