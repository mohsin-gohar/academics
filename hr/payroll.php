<?php
/**
 * HR Payroll — salary structures, payroll periods, processing, approval and payment.
 * Payroll is only marked paid with a verified payment reference.
 */
$page_title = 'Payroll';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['hr_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token.');
    } elseif (!can('payroll.manage')) {
        setFlashMessage('danger', 'You are not allowed to manage payroll.');
    } else {
        $action = trim((string)$_POST['action']);
        try {
            if ($action === 'save_structure') {
                $targetUser = (int)($_POST['user_id'] ?? 0);
                $basic = max(0, (float)($_POST['basic_salary'] ?? 0));
                $housing = max(0, (float)($_POST['housing_allowance'] ?? 0));
                $transport = max(0, (float)($_POST['transport_allowance'] ?? 0));
                $other = max(0, (float)($_POST['other_allowance'] ?? 0));
                $taxRate = min(100, max(0, (float)($_POST['tax_rate'] ?? 0)));

                $u = $pdo->prepare("SELECT id FROM users WHERE id = ? AND school_id = ?");
                $u->execute([$targetUser, $schoolId]);
                if (!$u->fetchColumn()) throw new RuntimeException('That user does not belong to this school.');

                $stmt = $pdo->prepare("INSERT INTO salary_structures (school_id, user_id, basic_salary, housing_allowance, transport_allowance, other_allowance, tax_rate, is_active)
                    VALUES (?,?,?,?,?,?,?,1)
                    ON DUPLICATE KEY UPDATE basic_salary=VALUES(basic_salary), housing_allowance=VALUES(housing_allowance),
                        transport_allowance=VALUES(transport_allowance), other_allowance=VALUES(other_allowance),
                        tax_rate=VALUES(tax_rate), is_active=1, updated_at=NOW()");
                $stmt->execute([$schoolId, $targetUser, $basic, $housing, $transport, $other, $taxRate]);
                setFlashMessage('success', 'Salary structure saved.');

            } elseif ($action === 'create_period') {
                $label = trim((string)($_POST['period_label'] ?? ''));
                $start = trim((string)($_POST['start_date'] ?? ''));
                $end = trim((string)($_POST['end_date'] ?? ''));
                if ($label === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $start > $end) {
                    throw new RuntimeException('A period label and a valid start/end date range are required.');
                }
                $stmt = $pdo->prepare("INSERT INTO payroll_periods (school_id, period_label, start_date, end_date, created_by) VALUES (?,?,?,?,?)");
                $stmt->execute([$schoolId, $label, $start, $end, $userId]);
                setFlashMessage('success', 'Payroll period created.');

            } elseif ($action === 'process_period') {
                $periodId = (int)($_POST['period_id'] ?? 0);

                $pdo->beginTransaction();
                try {
                    // Lock the period row inside the transaction and re-check
                    // its status, so two concurrent runs cannot both append
                    // payslips to the same period: the loser blocks here until
                    // the winner commits, then sees a non-open period.
                    $p = $pdo->prepare("SELECT id, status FROM payroll_periods WHERE id = ? AND school_id = ? FOR UPDATE");
                    $p->execute([$periodId, $schoolId]);
                    $period = $p->fetch();
                    if (!$period) throw new RuntimeException('Payroll period not found in this school.');

                    if ($period['status'] !== 'open') {
                        $pdo->rollBack();
                        setFlashMessage('warning', 'That payroll period is no longer open and was left unchanged.');
                    } else {
                        $created = 0;
                        $stmt = $pdo->prepare("SELECT * FROM salary_structures WHERE school_id = ? AND is_active = 1");
                        $stmt->execute([$schoolId]);
                        $structures = $stmt->fetchAll();
                        $ins = $pdo->prepare("INSERT INTO payroll_items (school_id, period_id, user_id, gross_salary, deductions, tax_amount, net_salary)
                            VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id = id");
                        foreach ($structures as $s) {
                            $gross = (float)$s['basic_salary'] + (float)$s['housing_allowance'] + (float)$s['transport_allowance'] + (float)$s['other_allowance'];
                            $tax = round($gross * (float)$s['tax_rate'] / 100, 2);
                            $deductions = 0.0;
                            $net = round($gross - $tax - $deductions, 2);
                            $ins->execute([$schoolId, $periodId, (int)$s['user_id'], $gross, $deductions, $tax, $net]);
                            $created += $ins->rowCount();
                        }
                        $pdo->prepare("UPDATE payroll_periods SET status = 'processed' WHERE id = ? AND school_id = ? AND status = 'open'")->execute([$periodId, $schoolId]);
                        $pdo->commit();
                        setFlashMessage('success', "Payroll processed. $created new payslip(s) generated (existing entries were kept).");
                    }
                } catch (Throwable $inner) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $inner;
                }

            } elseif ($action === 'approve_item') {
                $itemId = (int)($_POST['item_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE payroll_items SET status = 'approved' WHERE id = ? AND school_id = ? AND status = 'draft'");
                $stmt->execute([$itemId, $schoolId]);
                setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Payslip approved.' : 'Payslip not found or not in draft.');

            } elseif ($action === 'pay_item') {
                $itemId = (int)($_POST['item_id'] ?? 0);
                $ref = trim((string)($_POST['payment_reference'] ?? ''));
                if ($ref === '') throw new RuntimeException('A payment reference is required to mark payroll as paid.');
                $stmt = $pdo->prepare("UPDATE payroll_items SET status = 'paid', paid_at = NOW(), payment_reference = ? WHERE id = ? AND school_id = ? AND status = 'approved'");
                $stmt->execute([$ref, $itemId, $schoolId]);
                setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Payslip marked paid.' : 'Payslip must be approved first.');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->errorInfo[1] === 1062 ? 'That payroll period already exists for this date range.' : 'Database error while saving payroll.');
            error_log('hr payroll: ' . $ex->getMessage());
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->getMessage());
        }
    }
    header('Location: payroll.php' . (isset($_POST['period_id']) ? '?period=' . (int)$_POST['period_id'] : ''));
    exit;
}

$periods = $structures = $items = $staffUsers = [];
$selectedPeriod = (int)($_GET['period'] ?? 0);
try {
    $stmt = $pdo->prepare("SELECT * FROM payroll_periods WHERE school_id = ? ORDER BY start_date DESC, id DESC");
    $stmt->execute([$schoolId]);
    $periods = $stmt->fetchAll();
    if ($selectedPeriod <= 0 && $periods) $selectedPeriod = (int)$periods[0]['id'];

    $stmt = $pdo->prepare("SELECT ss.*, u.full_name FROM salary_structures ss JOIN users u ON u.id = ss.user_id WHERE ss.school_id = ? ORDER BY u.full_name");
    $stmt->execute([$schoolId]);
    $structures = $stmt->fetchAll();

    if ($selectedPeriod > 0) {
        $stmt = $pdo->prepare("SELECT pi.*, u.full_name FROM payroll_items pi JOIN users u ON u.id = pi.user_id WHERE pi.school_id = ? AND pi.period_id = ? ORDER BY u.full_name");
        $stmt->execute([$schoolId, $selectedPeriod]);
        $items = $stmt->fetchAll();
    }

    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE school_id = ? AND is_active = 1 AND role <> 'student' AND role <> 'parent' ORDER BY full_name");
    $stmt->execute([$schoolId]);
    $staffUsers = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('hr payroll load: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
$manage = can('payroll.manage');
$totals = ['net' => 0.0, 'paid' => 0.0];
foreach ($items as $it) { $totals['net'] += (float)$it['net_salary']; if ($it['status'] === 'paid') $totals['paid'] += (float)$it['net_salary']; }
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-money-check-dollar me-2 text-primary"></i>Payroll</h2>
        <p class="text-muted mb-0 small">Salary structures, payroll periods, processing and payment.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>HR Workspace</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['text']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($manage): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Salary Structure</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="save_structure">
                    <div class="col-12">
                        <select name="user_id" class="form-select form-select-sm" required>
                            <option value="">Select staff user…</option>
                            <?php foreach ($staffUsers as $su): ?><option value="<?php echo (int)$su['id']; ?>"><?php echo e($su['full_name'] . ' (' . tenant_role_label((string)$su['role']) . ')'); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small mb-1">Basic</label><input type="number" step="0.01" min="0" name="basic_salary" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small mb-1">Housing</label><input type="number" step="0.01" min="0" name="housing_allowance" class="form-control form-control-sm" value="0"></div>
                    <div class="col-6"><label class="form-label small mb-1">Transport</label><input type="number" step="0.01" min="0" name="transport_allowance" class="form-control form-control-sm" value="0"></div>
                    <div class="col-6"><label class="form-label small mb-1">Other</label><input type="number" step="0.01" min="0" name="other_allowance" class="form-control form-control-sm" value="0"></div>
                    <div class="col-6"><label class="form-label small mb-1">Tax rate %</label><input type="number" step="0.01" min="0" max="100" name="tax_rate" class="form-control form-control-sm" value="0"></div>
                    <div class="col-6 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100"><i class="fas fa-save me-1"></i>Save</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-calendar-plus me-2 text-success"></i>New Payroll Period</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="create_period">
                    <div class="col-12"><input type="text" name="period_label" class="form-control form-control-sm" placeholder="e.g. December 2026" required maxlength="60"></div>
                    <div class="col-6"><label class="form-label small mb-1">Start</label><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><label class="form-label small mb-1">End</label><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100"><i class="fas fa-plus me-1"></i>Create Period</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-layer-group me-2 text-primary"></i>Payroll Periods</h5></div>
    <div class="card-body p-0">
        <?php if (empty($periods)): ?>
        <p class="text-muted text-center py-4 mb-0">No payroll periods yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Period</th><th>Range</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($periods as $p): ?>
                    <tr class="<?php echo (int)$p['id'] === $selectedPeriod ? 'table-active' : ''; ?>">
                        <td class="small fw-medium"><?php echo e($p['period_label']); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($p['start_date']) . ' → ' . formatDate($p['end_date'])); ?></td>
                        <td><span class="badge bg-<?php echo ['open' => 'info', 'processed' => 'warning', 'paid' => 'success'][$p['status']] ?? 'secondary'; ?>"><?php echo e(ucfirst($p['status'])); ?></span></td>
                        <td class="text-end">
                            <a href="payroll.php?period=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-primary" title="View payslips"><i class="fas fa-eye"></i></a>
                            <?php if ($manage && $p['status'] === 'open'): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Process payroll for this period?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="process_period">
                                <input type="hidden" name="period_id" value="<?php echo (int)$p['id']; ?>">
                                <button class="btn btn-sm btn-outline-success" title="Process payroll"><i class="fas fa-cogs"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="fas fa-receipt me-2 text-primary"></i>Payslips<?php echo $selectedPeriod ? ' — Period #' . $selectedPeriod : ''; ?></h5>
        <?php if ($items): ?>
        <span class="small text-muted">Net total: <strong><?php echo number_format($totals['net'], 2); ?></strong> · Paid: <strong class="text-success"><?php echo number_format($totals['paid'], 2); ?></strong></span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($items)): ?>
        <p class="text-muted text-center py-4 mb-0">No payslips for this period. Process the period to generate them.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Employee</th><th class="text-end">Gross</th><th class="text-end">Tax</th><th class="text-end">Net</th><th>Status</th><th>Reference</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($it['full_name']); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$it['gross_salary'], 2); ?></td>
                        <td class="text-end small text-danger"><?php echo number_format((float)$it['tax_amount'], 2); ?></td>
                        <td class="text-end small fw-semibold"><?php echo number_format((float)$it['net_salary'], 2); ?></td>
                        <td><span class="badge bg-<?php echo ['draft' => 'secondary', 'approved' => 'warning', 'paid' => 'success'][$it['status']] ?? 'secondary'; ?>"><?php echo e(ucfirst($it['status'])); ?></span></td>
                        <td class="small text-muted"><?php echo e($it['payment_reference'] ?: '—'); ?></td>
                        <td class="text-end">
                            <?php if ($manage && $it['status'] === 'draft'): ?>
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="approve_item">
                                <input type="hidden" name="item_id" value="<?php echo (int)$it['id']; ?>">
                                <input type="hidden" name="period_id" value="<?php echo $selectedPeriod; ?>">
                                <button class="btn btn-sm btn-outline-warning" title="Approve"><i class="fas fa-check"></i></button>
                            </form>
                            <?php elseif ($manage && $it['status'] === 'approved'): ?>
                            <form method="post" class="d-inline-flex gap-1">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="pay_item">
                                <input type="hidden" name="item_id" value="<?php echo (int)$it['id']; ?>">
                                <input type="hidden" name="period_id" value="<?php echo $selectedPeriod; ?>">
                                <input type="text" name="payment_reference" class="form-control form-control-sm" placeholder="Payment ref" style="width:110px;" required>
                                <button class="btn btn-sm btn-outline-success" title="Mark paid"><i class="fas fa-money-bill"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-file-invoice-dollar me-2 text-success"></i>Active Salary Structures (<?php echo count($structures); ?>)</h5></div>
    <div class="card-body p-0">
        <?php if (empty($structures)): ?>
        <p class="text-muted text-center py-4 mb-0">No salary structures configured.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Employee</th><th class="text-end">Basic</th><th class="text-end">Housing</th><th class="text-end">Transport</th><th class="text-end">Other</th><th class="text-end">Tax %</th><th class="text-end">Gross</th></tr></thead>
                <tbody>
                    <?php foreach ($structures as $s):
                        $gross = (float)$s['basic_salary'] + (float)$s['housing_allowance'] + (float)$s['transport_allowance'] + (float)$s['other_allowance'];
                    ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($s['full_name']); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$s['basic_salary'], 2); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$s['housing_allowance'], 2); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$s['transport_allowance'], 2); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$s['other_allowance'], 2); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$s['tax_rate'], 2); ?></td>
                        <td class="text-end small fw-semibold"><?php echo number_format($gross, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
