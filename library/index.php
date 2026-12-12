<?php
/**
 * Library Workspace — catalogue, copies, circulation and fines.
 * Rules enforced:
 *  - A copy can never be issued while unavailable (row lock inside a transaction).
 *  - Lost/damaged copies become permanently unavailable.
 *  - Every issue/return keeps its history.
 */
$page_title = 'Library';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['librarian', 'school_admin', 'admin', 'super_admin']);

define('LIBRARY_FINE_PER_DAY', 5.00);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token.');
    } elseif (!can('library.manage')) {
        setFlashMessage('danger', 'You are not allowed to manage the library.');
    } else {
        $action = trim((string)$_POST['action']);
        try {
            if ($action === 'add_book') {
                $title = trim((string)($_POST['title'] ?? ''));
                $author = trim((string)($_POST['author'] ?? ''));
                $category = trim((string)($_POST['category'] ?? ''));
                $isbn = trim((string)($_POST['isbn'] ?? ''));
                if ($title === '') throw new RuntimeException('Book title is required.');

                $authorId = $categoryId = null;
                if ($author !== '') {
                    $pdo->prepare("INSERT INTO library_authors (school_id, name) VALUES (?,?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)")->execute([$schoolId, $author]);
                    $authorId = (int)$pdo->lastInsertId();
                }
                if ($category !== '') {
                    $pdo->prepare("INSERT INTO library_categories (school_id, name) VALUES (?,?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)")->execute([$schoolId, $category]);
                    $categoryId = (int)$pdo->lastInsertId();
                }
                $stmt = $pdo->prepare("INSERT INTO library_books (school_id, category_id, author_id, title, isbn) VALUES (?,?,?,?,?)");
                $stmt->execute([$schoolId, $categoryId, $authorId, $title, $isbn !== '' ? $isbn : null]);
                setFlashMessage('success', 'Book added to the catalogue.');

            } elseif ($action === 'add_copy') {
                $bookId = (int)($_POST['book_id'] ?? 0);
                $copyCode = trim((string)($_POST['copy_code'] ?? ''));
                $b = $pdo->prepare("SELECT id FROM library_books WHERE id = ? AND school_id = ?");
                $b->execute([$bookId, $schoolId]);
                if (!$b->fetchColumn()) throw new RuntimeException('Book not found in this school.');
                if ($copyCode === '') throw new RuntimeException('Copy code is required.');
                $stmt = $pdo->prepare("INSERT INTO library_copies (school_id, book_id, copy_code) VALUES (?,?,?)");
                $stmt->execute([$schoolId, $bookId, $copyCode]);
                setFlashMessage('success', 'Copy added.');

            } elseif ($action === 'issue') {
                $copyId = (int)($_POST['copy_id'] ?? 0);
                $memberId = (int)($_POST['member_user_id'] ?? 0);
                $due = trim((string)($_POST['due_date'] ?? ''));
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) || $due < date('Y-m-d')) throw new RuntimeException('A valid due date (today or later) is required.');

                $pdo->beginTransaction();
                $c = $pdo->prepare("SELECT id, status FROM library_copies WHERE id = ? AND school_id = ? FOR UPDATE");
                $c->execute([$copyId, $schoolId]);
                $copy = $c->fetch();
                if (!$copy || $copy['status'] !== 'available') {
                    throw new RuntimeException('That copy is not available for issue.');
                }
                $active = $pdo->prepare("SELECT COUNT(*) FROM library_issues WHERE copy_id = ? AND status = 'active'");
                $active->execute([$copyId]);
                if ((int)$active->fetchColumn() > 0) throw new RuntimeException('This copy already has an active issue.');
                $m = $pdo->prepare("SELECT id FROM users WHERE id = ? AND school_id = ?");
                $m->execute([$memberId, $schoolId]);
                if (!$m->fetchColumn()) throw new RuntimeException('Member does not belong to this school.');

                $ins = $pdo->prepare("INSERT INTO library_issues (school_id, copy_id, member_user_id, issued_by, due_date) VALUES (?,?,?,?,?)");
                $ins->execute([$schoolId, $copyId, $memberId, $userId, $due]);
                $pdo->prepare("UPDATE library_copies SET status = 'issued' WHERE id = ? AND school_id = ?")->execute([$copyId, $schoolId]);
                $pdo->commit();
                setFlashMessage('success', 'Book issued.');

            } elseif (in_array($action, ['return', 'mark_lost', 'mark_damaged'], true)) {
                $issueId = (int)($_POST['issue_id'] ?? 0);

                $pdo->beginTransaction();
                $q = $pdo->prepare("SELECT * FROM library_issues WHERE id = ? AND school_id = ? AND status = 'active' FOR UPDATE");
                $q->execute([$issueId, $schoolId]);
                $issue = $q->fetch();
                if (!$issue) throw new RuntimeException('Active issue record not found.');

                $copyId = (int)$issue['copy_id'];
                if ($action === 'return') {
                    $lateDays = max(0, (int)floor((strtotime(date('Y-m-d')) - strtotime((string)$issue['due_date'])) / 86400));
                    $fine = round($lateDays * LIBRARY_FINE_PER_DAY, 2);
                    $pdo->prepare("UPDATE library_issues SET status = 'returned', returned_at = NOW(), fine_amount = ? WHERE id = ? AND school_id = ?")->execute([$fine, $issueId, $schoolId]);
                    $pdo->prepare("UPDATE library_copies SET status = 'available' WHERE id = ? AND school_id = ? AND status = 'issued'")->execute([$copyId, $schoolId]);
                    $pdo->commit();
                    setFlashMessage('success', $fine > 0 ? "Book returned. Late fine: " . number_format($fine, 2) : 'Book returned on time.');
                } else {
                    // Lost/damaged copies are permanently unavailable.
                    $newStatus = $action === 'mark_lost' ? 'lost' : 'damaged';
                    $pdo->prepare("UPDATE library_issues SET status = 'lost' WHERE id = ? AND school_id = ?")->execute([$issueId, $schoolId]);
                    $pdo->prepare("UPDATE library_copies SET status = ? WHERE id = ? AND school_id = ?")->execute([$newStatus, $copyId, $schoolId]);
                    $pdo->commit();
                    setFlashMessage('warning', "Copy marked as {$newStatus}. It is now permanently unavailable.");
                }

            } elseif ($action === 'pay_fine') {
                $issueId = (int)($_POST['issue_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE library_issues SET fine_paid = 1 WHERE id = ? AND school_id = ? AND fine_amount > 0 AND fine_paid = 0");
                $stmt->execute([$issueId, $schoolId]);
                setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Fine marked as paid.' : 'No outstanding fine for that record.');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->errorInfo[1] === 1062 ? 'That copy code already exists.' : 'Database error while saving.');
            error_log('library: ' . $ex->getMessage());
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->getMessage());
        }
    }
    header('Location: index.php');
    exit;
}

$books = $availableCopies = $activeIssues = $history = $members = [];
try {
    $stmt = $pdo->prepare("SELECT b.*, c.name AS category_name, a.name AS author_name,
        (SELECT COUNT(*) FROM library_copies cp WHERE cp.book_id = b.id) AS copies_total,
        (SELECT COUNT(*) FROM library_copies cp WHERE cp.book_id = b.id AND cp.status = 'available') AS copies_available
        FROM library_books b
        LEFT JOIN library_categories c ON c.id = b.category_id
        LEFT JOIN library_authors a ON a.id = b.author_id
        WHERE b.school_id = ? ORDER BY b.title");
    $stmt->execute([$schoolId]);
    $books = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT cp.id, cp.copy_code, b.title FROM library_copies cp JOIN library_books b ON b.id = cp.book_id WHERE cp.school_id = ? AND cp.status = 'available' ORDER BY b.title, cp.copy_code");
    $stmt->execute([$schoolId]);
    $availableCopies = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT li.*, cp.copy_code, b.title, u.full_name AS member_name,
        DATEDIFF(CURDATE(), li.due_date) AS days_late
        FROM library_issues li
        JOIN library_copies cp ON cp.id = li.copy_id
        JOIN library_books b ON b.id = cp.book_id
        JOIN users u ON u.id = li.member_user_id
        WHERE li.school_id = ? AND li.status = 'active'
        ORDER BY li.due_date ASC");
    $stmt->execute([$schoolId]);
    $activeIssues = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT li.*, cp.copy_code, b.title, u.full_name AS member_name
        FROM library_issues li
        JOIN library_copies cp ON cp.id = li.copy_id
        JOIN library_books b ON b.id = cp.book_id
        JOIN users u ON u.id = li.member_user_id
        WHERE li.school_id = ? AND li.status <> 'active'
        ORDER BY li.returned_at DESC, li.id DESC LIMIT 15");
    $stmt->execute([$schoolId]);
    $history = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE school_id = ? AND is_active = 1 ORDER BY full_name");
    $stmt->execute([$schoolId]);
    $members = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('library load: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
$manage = can('library.manage');
$overdueCount = 0;
foreach ($activeIssues as $ai) { if ((int)$ai['days_late'] > 0) $overdueCount++; }
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-book me-2 text-primary"></i>Library</h2>
        <p class="text-muted mb-0 small">Catalogue, circulation, overdue tracking and fines.</p>
    </div>
    <a href="../dashboard/librarian.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-chart-pie me-1"></i>Library Dashboard</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['text']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Titles</div><div class="fw-bold fs-4"><?php echo count($books); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Available Copies</div><div class="fw-bold fs-4 text-success"><?php echo count($availableCopies); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Issued</div><div class="fw-bold fs-4 text-warning"><?php echo count($activeIssues); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Overdue</div><div class="fw-bold fs-4 text-danger"><?php echo $overdueCount; ?></div></div></div></div>
</div>

<?php if ($manage): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-book-medical me-2 text-primary"></i>Add Book</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_book">
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Title" required maxlength="200"></div>
                    <div class="col-6"><input type="text" name="author" class="form-control form-control-sm" placeholder="Author" maxlength="120"></div>
                    <div class="col-6"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category" maxlength="100"></div>
                    <div class="col-12"><input type="text" name="isbn" class="form-control form-control-sm" placeholder="ISBN" maxlength="20"></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="fas fa-plus me-1"></i>Add Book</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-copy me-2 text-success"></i>Add Copy</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_copy">
                    <div class="col-12">
                        <select name="book_id" class="form-select form-select-sm" required>
                            <option value="">Select book…</option>
                            <?php foreach ($books as $b): ?><option value="<?php echo (int)$b['id']; ?>"><?php echo e($b['title']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="copy_code" class="form-control form-control-sm" placeholder="Copy code e.g. MATH-001-C1" required maxlength="50"></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100"><i class="fas fa-plus me-1"></i>Add Copy</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-book-open-reader me-2 text-warning"></i>Issue Book</h6></div>
            <div class="card-body">
                <?php if (empty($availableCopies) || empty($members)): ?>
                <p class="text-muted small mb-0">Add an available copy and a member first.</p>
                <?php else: ?>
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="issue">
                    <div class="col-12">
                        <select name="copy_id" class="form-select form-select-sm" required>
                            <option value="">Select copy…</option>
                            <?php foreach ($availableCopies as $c): ?><option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['title'] . ' — ' . $c['copy_code']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="member_user_id" class="form-select form-select-sm" required>
                            <option value="">Select member…</option>
                            <?php foreach ($members as $m): ?><option value="<?php echo (int)$m['id']; ?>"><?php echo e($m['full_name'] . ' (' . tenant_role_label((string)$m['role']) . ')'); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="date" name="due_date" class="form-control form-control-sm" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required></div>
                    <div class="col-12"><button class="btn btn-sm btn-warning w-100"><i class="fas fa-hand-holding me-1"></i>Issue</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-book-open-reader me-2 text-warning"></i>Active Issues (<?php echo count($activeIssues); ?>)</h5></div>
    <div class="card-body p-0">
        <?php if (empty($activeIssues)): ?>
        <div class="text-center text-muted py-4"><i class="fas fa-book fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">No books currently issued</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Book</th><th>Copy</th><th>Member</th><th>Issued</th><th>Due</th><th>Status</th><?php if ($manage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($activeIssues as $li): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($li['title']); ?></td>
                        <td class="small text-muted"><?php echo e($li['copy_code']); ?></td>
                        <td class="small"><?php echo e($li['member_name']); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($li['issued_at'])); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($li['due_date'])); ?></td>
                        <td>
                            <?php if ((int)$li['days_late'] > 0): ?>
                            <span class="badge bg-danger">Overdue <?php echo (int)$li['days_late']; ?>d</span>
                            <?php else: ?>
                            <span class="badge bg-success">On time</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($manage): ?>
                        <td class="text-end">
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="issue_id" value="<?php echo (int)$li['id']; ?>">
                                <button type="submit" name="action" value="return" class="btn btn-sm btn-outline-success" title="Return"><i class="fas fa-rotate-left"></i></button>
                                <button type="submit" name="action" value="mark_lost" class="btn btn-sm btn-outline-danger" title="Mark lost" onclick="return confirm('Mark this copy as lost? It becomes permanently unavailable.');"><i class="fas fa-question"></i></button>
                                <button type="submit" name="action" value="mark_damaged" class="btn btn-sm btn-outline-warning" title="Mark damaged" onclick="return confirm('Mark this copy as damaged? It becomes permanently unavailable.');"><i class="fas fa-triangle-exclamation"></i></button>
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

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-book me-2 text-primary"></i>Catalogue (<?php echo count($books); ?>)</h5></div>
    <div class="card-body p-0">
        <?php if (empty($books)): ?>
        <div class="text-center text-muted py-4"><i class="fas fa-book fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">No books in the catalogue</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Title</th><th>Author</th><th>Category</th><th>ISBN</th><th class="text-end">Copies</th><th class="text-end">Available</th></tr></thead>
                <tbody>
                    <?php foreach ($books as $b): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($b['title']); ?></td>
                        <td class="small text-muted"><?php echo e($b['author_name'] ?: '—'); ?></td>
                        <td class="small text-muted"><?php echo e($b['category_name'] ?: '—'); ?></td>
                        <td class="small text-muted"><?php echo e($b['isbn'] ?: '—'); ?></td>
                        <td class="text-end small"><?php echo (int)$b['copies_total']; ?></td>
                        <td class="text-end"><span class="badge bg-<?php echo (int)$b['copies_available'] > 0 ? 'success' : 'secondary'; ?>"><?php echo (int)$b['copies_available']; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-clock-rotate-left me-2 text-secondary"></i>Recent History &amp; Fines</h5></div>
    <div class="card-body p-0">
        <?php if (empty($history)): ?>
        <p class="text-muted text-center py-4 mb-0">No return history yet.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Book</th><th>Member</th><th>Returned</th><th>Status</th><th class="text-end">Fine</th><th class="text-end">Fine Paid</th></tr></thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($h['title']); ?></td>
                        <td class="small"><?php echo e($h['member_name']); ?></td>
                        <td class="small text-muted"><?php echo e($h['returned_at'] ? formatDate($h['returned_at']) : '—'); ?></td>
                        <td><span class="badge bg-<?php echo $h['status'] === 'returned' ? 'success' : 'danger'; ?>"><?php echo e(ucfirst($h['status'])); ?></span></td>
                        <td class="text-end small"><?php echo number_format((float)$h['fine_amount'], 2); ?></td>
                        <td class="text-end">
                            <?php if ((float)$h['fine_amount'] > 0 && !(int)$h['fine_paid'] && $manage): ?>
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="pay_fine">
                                <input type="hidden" name="issue_id" value="<?php echo (int)$h['id']; ?>">
                                <button class="btn btn-sm btn-outline-success" title="Mark fine paid"><i class="fas fa-coins"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="small text-muted"><?php echo (int)$h['fine_paid'] ? 'Paid' : ((float)$h['fine_amount'] > 0 ? 'Unpaid' : '—'); ?></span>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
