<?php
$page_title = 'Student Lifecycle';
require_once '../includes/header.php';
require_once '../includes/admissions.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
$studentId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$actorId = (int)($_SESSION['user_id'] ?? 0);
if ($schoolId <= 0) {
    setFlashMessage('error', 'A school context is required.');
    header('Location: ../dashboard.php');
    exit;
}
$stmt = $pdo->prepare("SELECT s.*, u.is_active AS user_active FROM students s JOIN users u ON u.id = s.user_id AND u.school_id = s.school_id WHERE s.id = ? AND s.school_id = ? LIMIT 1");
$stmt->execute([$studentId, $schoolId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    setFlashMessage('error', 'Student not found.');
    header('Location: index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        try {
            switch ((string)($_POST['action'] ?? '')) {
                case 'update_profile':
                    student_update_profile($pdo, $schoolId, $studentId, [
                        'full_name' => $_POST['full_name'] ?? $student['full_name'],
                        'phone' => $_POST['phone'] ?? $student['phone'],
                        'date_of_birth' => $_POST['date_of_birth'] ?? $student['date_of_birth'],
                        'gender' => $_POST['gender'] ?? $student['gender'],
                        'address' => $_POST['address'] ?? $student['address'],
                    ], $actorId);
                    setFlashMessage('success', 'Student profile updated.');
                    header('Location: lifecycle.php?id=' . $studentId);
                    exit;
                case 'change_guardian':
                    student_change_guardian($pdo, $schoolId, $studentId, [
                        'guardian_name' => $_POST['guardian_name'] ?? '',
                        'guardian_email' => $_POST['guardian_email'] ?? '',
                        'guardian_phone' => $_POST['guardian_phone'] ?? '',
                        'relationship' => $_POST['relationship'] ?? 'Parent',
                    ], $actorId);
                    setFlashMessage('success', 'Guardian linked to the student.');
                    header('Location: lifecycle.php?id=' . $studentId);
                    exit;
                case 'transfer':
                    student_transfer(
                        $pdo,
                        $schoolId,
                        $studentId,
                        (int)($_POST['class_id'] ?? 0),
                        (int)($_POST['academic_year_id'] ?? 0),
                        $actorId,
                        $_POST['remarks'] ?? null
                    );
                    setFlashMessage('success', 'Student transferred and enrollment history preserved.');
                    header('Location: lifecycle.php?id=' . $studentId);
                    exit;
                case 'withdraw':
                    student_withdraw($pdo, $schoolId, $studentId, $actorId, $_POST['reason'] ?? null);
                    setFlashMessage('success', 'Student withdrawn. Historical enrollment records were preserved.');
                    header('Location: lifecycle.php?id=' . $studentId);
                    exit;
                case 'readmit':
                    student_readmit(
                        $pdo,
                        $schoolId,
                        $studentId,
                        (int)($_POST['class_id'] ?? 0),
                        (int)($_POST['academic_year_id'] ?? 0),
                        $actorId,
                        $_POST['remarks'] ?? null
                    );
                    setFlashMessage('success', 'Student re-admitted.');
                    header('Location: lifecycle.php?id=' . $studentId);
                    exit;
                default:
                    throw new InvalidArgumentException('Unknown action.');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$current = student_current_enrollment($pdo, $schoolId, $studentId);
$enrollments = student_enrollments($pdo, $schoolId, $studentId);
$guardians = student_guardians($pdo, $schoolId, $studentId);
$events = student_lifecycle_events($pdo, $schoolId, $studentId);
$years = admission_years($pdo, $schoolId);
$classes = admission_classes($pdo, $schoolId);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-1"><i class="fas fa-arrows-rotate me-2 text-primary"></i>Student lifecycle</h4>
        <div class="text-muted"><?php echo e($student['full_name']); ?> · <code><?php echo e($student['student_number']); ?></code><?php echo $student['admission_number'] ? ' · ' . e($student['admission_number']) : ''; ?></div>
    </div>
    <div class="d-flex gap-2">
        <span class="badge bg-<?php echo $student['status'] === 'Active' ? 'success' : 'secondary'; ?> align-self-center"><?php echo e($student['status']); ?></span>
        <a href="show.php?id=<?php echo $studentId; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Profile</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger alert-dismissible fade show"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-id-card me-2 text-primary"></i>Profile</div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="col-12"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" value="<?php echo e($student['full_name']); ?>" required></div>
                    <div class="col-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="<?php echo e($student['phone']); ?>"></div>
                    <div class="col-6"><label class="form-label" for="date_of_birth">Date of birth</label><input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?php echo e($student['date_of_birth']); ?>"></div>
                    <div class="col-6"><label class="form-label" for="gender">Gender</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="">Prefer not to say</option>
                            <?php foreach (['Male', 'Female', 'Other'] as $gender): ?>
                            <option value="<?php echo e($gender); ?>" <?php echo $student['gender'] === $gender ? 'selected' : ''; ?>><?php echo e($gender); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" value="<?php echo e($student['address']); ?>"></div>
                    <div class="col-12 text-end"><button class="btn btn-primary btn-sm" type="submit">Save profile</button></div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-people-roof me-2 text-primary"></i>Guardians</div>
            <div class="card-body">
                <?php if ($guardians): ?>
                <ul class="list-unstyled mb-3">
                    <?php foreach ($guardians as $guardian): ?>
                    <li class="d-flex justify-content-between border-bottom py-2">
                        <div><strong><?php echo e($guardian['full_name']); ?></strong><?php echo (int)$guardian['is_primary'] === 1 ? ' <span class="badge bg-primary">Primary</span>' : ''; ?><br><small class="text-muted"><?php echo e($guardian['email']); ?> · <?php echo e($guardian['relationship']); ?></small></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">No guardian accounts linked.</p>
                <?php endif; ?>
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                    <input type="hidden" name="action" value="change_guardian">
                    <div class="col-12"><label class="form-label" for="guardian_name">Guardian name</label><input class="form-control" id="guardian_name" name="guardian_name" required></div>
                    <div class="col-12"><label class="form-label" for="guardian_email">Guardian email</label><input type="email" class="form-control" id="guardian_email" name="guardian_email" required></div>
                    <div class="col-6"><label class="form-label" for="guardian_phone">Phone</label><input class="form-control" id="guardian_phone" name="guardian_phone"></div>
                    <div class="col-6"><label class="form-label" for="relationship">Relationship</label>
                        <select class="form-select" id="relationship" name="relationship">
                            <?php foreach (['Parent', 'Mother', 'Father', 'Guardian', 'Other'] as $relationship): ?><option value="<?php echo e($relationship); ?>"><?php echo e($relationship); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 text-end"><button class="btn btn-outline-primary btn-sm" type="submit">Link guardian</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-school me-2 text-primary"></i>Current placement</div>
            <div class="card-body">
                <?php if ($current): ?>
                <div class="d-flex flex-wrap gap-4">
                    <div><div class="text-muted small text-uppercase">Academic year</div><div class="fw-semibold"><?php echo e($current['year_label']); ?></div></div>
                    <div><div class="text-muted small text-uppercase">Class</div><div class="fw-semibold">Grade <?php echo (int)$current['grade_level']; ?>-<?php echo e($current['section']); ?></div></div>
                    <div><div class="text-muted small text-uppercase">Enrolled</div><div class="fw-semibold"><?php echo e(formatDate($current['enrollment_date'])); ?></div></div>
                </div>
                <?php else: ?>
                <p class="text-muted mb-0">No active enrollment.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-right-left me-2 text-primary"></i>Transfer / re-admit</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="post" class="border rounded p-3 h-100">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                            <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                            <input type="hidden" name="action" value="transfer">
                            <h6>Transfer</h6>
                            <div class="mb-2"><label class="form-label small" for="transfer_year">Academic year</label>
                                <select class="form-select form-select-sm transfer-year" id="transfer_year" name="academic_year_id" required>
                                    <option value="">Select year</option>
                                    <?php foreach ($years as $year): ?><option value="<?php echo (int)$year['id']; ?>"><?php echo e($year['year_label']); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2"><label class="form-label small" for="transfer_class">Class</label>
                                <select class="form-select form-select-sm transfer-class" id="transfer_class" name="class_id" required>
                                    <option value="">Select class</option>
                                    <?php foreach ($classes as $class): ?><option value="<?php echo (int)$class['id']; ?>" data-year="<?php echo (int)$class['academic_year_id']; ?>">Grade <?php echo (int)$class['grade_level']; ?>-<?php echo e($class['section']); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2"><input class="form-control form-control-sm" name="remarks" placeholder="Reason / remarks"></div>
                            <button class="btn btn-outline-primary btn-sm w-100" type="submit" <?php echo !$current ? 'disabled' : ''; ?>>Transfer student</button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="post" class="border rounded p-3 h-100">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                            <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                            <input type="hidden" name="action" value="readmit">
                            <h6>Re-admit</h6>
                            <div class="mb-2"><label class="form-label small" for="readmit_year">Academic year</label>
                                <select class="form-select form-select-sm readmit-year" id="readmit_year" name="academic_year_id" required>
                                    <option value="">Select year</option>
                                    <?php foreach ($years as $year): ?><option value="<?php echo (int)$year['id']; ?>"><?php echo e($year['year_label']); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2"><label class="form-label small" for="readmit_class">Class</label>
                                <select class="form-select form-select-sm readmit-class" id="readmit_class" name="class_id" required>
                                    <option value="">Select class</option>
                                    <?php foreach ($classes as $class): ?><option value="<?php echo (int)$class['id']; ?>" data-year="<?php echo (int)$class['academic_year_id']; ?>">Grade <?php echo (int)$class['grade_level']; ?>-<?php echo e($class['section']); ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2"><input class="form-control form-control-sm" name="remarks" placeholder="Reason / remarks"></div>
                            <button class="btn btn-outline-success btn-sm w-100" type="submit">Re-admit student</button>
                        </form>
                    </div>
                </div>
                <?php if ($current): ?>
                <form method="post" class="mt-3" onsubmit="return confirm('Withdraw this student from the school? Historical records are preserved.');">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <input type="hidden" name="id" value="<?php echo $studentId; ?>">
                    <input type="hidden" name="action" value="withdraw">
                    <div class="input-group input-group-sm">
                        <input class="form-control" name="reason" placeholder="Withdrawal reason">
                        <button class="btn btn-outline-danger" type="submit">Withdraw student</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Lifecycle timeline</div>
            <div class="card-body">
                <?php if (!$events): ?>
                <p class="text-muted mb-0">No lifecycle events recorded.</p>
                <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($events as $event): ?>
                    <li class="d-flex gap-3 py-2 border-bottom">
                        <div class="text-muted small text-nowrap"><?php echo e(formatDateTime($event['created_at'])); ?></div>
                        <div><div><?php echo e($event['description']); ?></div><div class="small text-muted"><?php echo e(str_replace('_', ' ', $event['event_type'])); ?><?php echo $event['actor_name'] ? ' · ' . e($event['actor_name']) : ''; ?></div></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-list me-2 text-primary"></i>Enrollment history (<?php echo count($enrollments); ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Year</th><th>Class</th><th>Status</th><th>Enrolled</th></tr></thead>
                        <tbody>
                        <?php foreach ($enrollments as $enrollment): ?>
                            <tr>
                                <td><?php echo e($enrollment['year_label'] ?: '—'); ?></td>
                                <td><?php echo $enrollment['grade_level'] !== null ? 'Grade ' . (int)$enrollment['grade_level'] . '-' . e($enrollment['section']) : '—'; ?></td>
                                <td><span class="badge bg-<?php echo in_array($enrollment['status'], ['Enrolled'], true) ? 'success' : 'secondary'; ?>"><?php echo e($enrollment['status']); ?></span></td>
                                <td><?php echo e(formatDate($enrollment['enrollment_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$enrollments): ?><tr><td colspan="4" class="text-center text-muted py-3">No enrollment records.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    function pair(yearSelector, classSelector) {
        const year = document.querySelector(yearSelector);
        const classes = document.querySelector(classSelector);
        if (!year || !classes) return;
        const refresh = function () {
            Array.from(classes.options).forEach(function (option) {
                if (!option.value) return;
                const visible = option.dataset.year === year.value;
                option.hidden = !visible;
                option.disabled = !visible;
            });
            if (classes.selectedOptions.length && classes.selectedOptions[0].disabled) classes.value = '';
        };
        year.addEventListener('change', refresh);
        refresh();
    }
    pair('.transfer-year', '.transfer-class');
    pair('.readmit-year', '.readmit-class');
})();
</script>

<?php require_once '../includes/footer.php'; ?>
