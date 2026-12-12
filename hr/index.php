<?php
/**
 * HR Workspace — employees, departments and designations.
 * Tenant-scoped, CSRF-protected, permission-gated writes.
 */
$page_title = 'HR Workspace';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['hr_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token. Please try again.');
    } elseif (!can('hr.manage')) {
        setFlashMessage('danger', 'You are not allowed to manage HR records.');
    } else {
        $action = trim((string)$_POST['action']);
        try {
            if ($action === 'add_department') {
                $name = trim((string)($_POST['name'] ?? ''));
                $code = trim((string)($_POST['code'] ?? ''));
                if ($name === '') throw new RuntimeException('Department name is required.');
                $stmt = $pdo->prepare("INSERT INTO departments (school_id, name, code) VALUES (?,?,?)");
                $stmt->execute([$schoolId, $name, $code !== '' ? $code : null]);
                setFlashMessage('success', 'Department added.');

            } elseif ($action === 'add_designation') {
                $title = trim((string)($_POST['title'] ?? ''));
                $deptId = (int)($_POST['department_id'] ?? 0);
                if ($title === '') throw new RuntimeException('Designation title is required.');
                if ($deptId > 0) {
                    $chk = $pdo->prepare("SELECT id FROM departments WHERE id = ? AND school_id = ?");
                    $chk->execute([$deptId, $schoolId]);
                    if (!$chk->fetchColumn()) $deptId = 0;
                }
                $stmt = $pdo->prepare("INSERT INTO designations (school_id, department_id, title) VALUES (?,?,?)");
                $stmt->execute([$schoolId, $deptId ?: null, $title]);
                setFlashMessage('success', 'Designation added.');

            } elseif ($action === 'add_employee') {
                $userId = (int)($_POST['user_id'] ?? 0);
                $empNo = trim((string)($_POST['employee_number'] ?? ''));
                $deptId = (int)($_POST['department_id'] ?? 0);
                $desigId = (int)($_POST['designation_id'] ?? 0);
                $type = (string)($_POST['employment_type'] ?? 'full_time');
                $joined = trim((string)($_POST['date_joined'] ?? ''));
                $contractEnd = trim((string)($_POST['contract_end'] ?? ''));
                if ($userId <= 0 || $empNo === '') throw new RuntimeException('Employee user and employee number are required.');
                if (!in_array($type, ['full_time', 'part_time', 'contract', 'intern'], true)) $type = 'full_time';

                // The employee must belong to this school.
                $u = $pdo->prepare("SELECT id FROM users WHERE id = ? AND school_id = ?");
                $u->execute([$userId, $schoolId]);
                if (!$u->fetchColumn()) throw new RuntimeException('Selected user does not belong to this school.');

                $stmt = $pdo->prepare("INSERT INTO employee_profiles (school_id, user_id, department_id, designation_id, employee_number, employment_type, date_joined, contract_end)
                    VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    $schoolId, $userId,
                    $deptId ?: null, $desigId ?: null,
                    $empNo, $type,
                    $joined !== '' ? $joined : null,
                    $contractEnd !== '' ? $contractEnd : null,
                ]);
                setFlashMessage('success', 'Employee onboarded.');

            } elseif ($action === 'set_employee_status') {
                $profileId = (int)($_POST['profile_id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');
                if (!in_array($status, ['active', 'on_leave', 'resigned', 'terminated'], true)) throw new RuntimeException('Invalid status.');
                $stmt = $pdo->prepare("UPDATE employee_profiles SET status = ? WHERE id = ? AND school_id = ?");
                $stmt->execute([$status, $profileId, $schoolId]);
                setFlashMessage('success', 'Employee status updated.');
            }
        } catch (PDOException $ex) {
            setFlashMessage('danger', $ex->errorInfo[1] === 1062 ? 'That record already exists (duplicate name or number).' : 'Database error while saving.');
            error_log('hr workspace: ' . $ex->getMessage());
        } catch (Throwable $ex) {
            setFlashMessage('danger', $ex->getMessage());
        }
    }
    header('Location: index.php');
    exit;
}

$employees = $departments = $designations = $candidates = [];
try {
    $stmt = $pdo->prepare("SELECT ep.*, u.full_name, u.email, u.role AS user_role, d.name AS department_name, g.title AS designation_title
        FROM employee_profiles ep
        JOIN users u ON u.id = ep.user_id
        LEFT JOIN departments d ON d.id = ep.department_id
        LEFT JOIN designations g ON g.id = ep.designation_id
        WHERE ep.school_id = ? ORDER BY u.full_name");
    $stmt->execute([$schoolId]);
    $employees = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM departments WHERE school_id = ? ORDER BY name");
    $stmt->execute([$schoolId]);
    $departments = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT g.*, d.name AS department_name FROM designations g LEFT JOIN departments d ON d.id = g.department_id WHERE g.school_id = ? ORDER BY g.title");
    $stmt->execute([$schoolId]);
    $designations = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT u.id, u.full_name, u.email, u.role FROM users u LEFT JOIN employee_profiles ep ON ep.user_id = u.id
        WHERE u.school_id = ? AND ep.id IS NULL AND u.is_active = 1 AND u.role <> 'student' AND u.role <> 'parent'
        ORDER BY u.full_name");
    $stmt->execute([$schoolId]);
    $candidates = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('hr workspace load: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
$manage = can('hr.manage');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-users-gear me-2 text-primary"></i>HR Workspace</h2>
        <p class="text-muted mb-0 small">Employees, departments and designations.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="leave.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-calendar-check me-1"></i>Leave</a>
        <a href="payroll.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-money-check-dollar me-1"></i>Payroll</a>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['text']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($manage): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-sitemap me-2 text-primary"></i>Add Department</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_department">
                    <div class="col-8"><input type="text" name="name" class="form-control form-control-sm" placeholder="Department name" required maxlength="100"></div>
                    <div class="col-4"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code" maxlength="20"></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="fas fa-plus me-1"></i>Add</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-id-badge me-2 text-success"></i>Add Designation</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_designation">
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Designation title" required maxlength="100"></div>
                    <div class="col-12">
                        <select name="department_id" class="form-select form-select-sm">
                            <option value="">No department</option>
                            <?php foreach ($departments as $d): ?><option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100"><i class="fas fa-plus me-1"></i>Add</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-user-plus me-2 text-warning"></i>Onboard Employee</h6></div>
            <div class="card-body">
                <?php if (empty($candidates)): ?>
                <p class="text-muted small mb-0">No un-onboarded staff users. Create a user account first.</p>
                <?php else: ?>
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_employee">
                    <div class="col-12">
                        <select name="user_id" class="form-select form-select-sm" required>
                            <option value="">Select user…</option>
                            <?php foreach ($candidates as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['full_name'] . ' (' . tenant_role_label((string)$c['role']) . ')'); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><input type="text" name="employee_number" class="form-control form-control-sm" placeholder="Employee #" required maxlength="50"></div>
                    <div class="col-6">
                        <select name="employment_type" class="form-select form-select-sm">
                            <option value="full_time">Full time</option><option value="part_time">Part time</option><option value="contract">Contract</option><option value="intern">Intern</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="department_id" class="form-select form-select-sm"><option value="">Department</option>
                            <?php foreach ($departments as $d): ?><option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="designation_id" class="form-select form-select-sm"><option value="">Designation</option>
                            <?php foreach ($designations as $g): ?><option value="<?php echo (int)$g['id']; ?>"><?php echo e($g['title']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><input type="date" name="date_joined" class="form-control form-control-sm" title="Date joined"></div>
                    <div class="col-6"><input type="date" name="contract_end" class="form-control form-control-sm" title="Contract end"></div>
                    <div class="col-12"><button class="btn btn-sm btn-warning w-100"><i class="fas fa-user-plus me-1"></i>Onboard</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="fas fa-users me-2 text-primary"></i>Employees (<?php echo count($employees); ?>)</h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($employees)): ?>
        <div class="text-center text-muted py-5"><i class="fas fa-users fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">No employee profiles yet</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Employee</th><th>No.</th><th>Department</th><th>Designation</th><th>Type</th><th>Joined</th><th>Status</th><?php if ($manage): ?><th class="text-end">Action</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td class="small"><div class="fw-medium"><?php echo e($emp['full_name']); ?></div><div class="text-muted"><?php echo e($emp['email']); ?></div></td>
                        <td class="small"><?php echo e($emp['employee_number']); ?></td>
                        <td class="small"><?php echo e($emp['department_name'] ?: '—'); ?></td>
                        <td class="small"><?php echo e($emp['designation_title'] ?: '—'); ?></td>
                        <td class="small text-muted"><?php echo e(str_replace('_', ' ', ucfirst((string)$emp['employment_type']))); ?></td>
                        <td class="small text-muted"><?php echo e($emp['date_joined'] ? formatDate($emp['date_joined']) : '—'); ?></td>
                        <td><span class="badge bg-<?php echo in_array($emp['status'], ['active'], true) ? 'success' : ($emp['status'] === 'on_leave' ? 'warning' : 'secondary'); ?>"><?php echo e(str_replace('_', ' ', ucfirst((string)$emp['status']))); ?></span></td>
                        <?php if ($manage): ?>
                        <td class="text-end">
                            <form method="post" class="d-flex gap-1 justify-content-end">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="set_employee_status">
                                <input type="hidden" name="profile_id" value="<?php echo (int)$emp['id']; ?>">
                                <select name="status" class="form-select form-select-sm" style="width:auto;">
                                    <?php foreach (['active' => 'Active', 'on_leave' => 'On leave', 'resigned' => 'Resigned', 'terminated' => 'Terminated'] as $k => $v): ?>
                                    <option value="<?php echo $k; ?>" <?php echo $emp['status'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-outline-primary" title="Save"><i class="fas fa-save"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
