<?php
$page_title = 'Library Management';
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

$section = $_GET['section'] ?? 'books';

if ($section === 'books') {
    $books = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT b.*, GROUP_CONCAT(DISTINCT c.id SEPARATOR ',') as copy_ids FROM books b LEFT JOIN copies c ON b.id = c.book_id GROUP BY b.id ORDER BY b.title");
        $stmt->execute([$schoolId]);
        $books = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-book me-2 text-primary"></i> Books</h4>
        <?php if ($canManage): ?>
        <a href="?section=add-book" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Book</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($books)): ?>
        <p class="text-muted">No books found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Title</th><th>Author</th><th>ISBN</th><th>Copies</th><th>Available</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                <?php
                    $availableCopies = 0;
                    $totalCopies = 0;
                    if (!empty($b['copy_ids'])) {
                        $copyIds = explode(',', $b['copy_ids']);
                        $cStmt = $pdo->prepare("SELECT id, status FROM copies WHERE book_id = ? AND school_id = ?");
                        $cStmt->execute([$b['id'], $schoolId]);
                        $copies = $cStmt->fetchAll();
                        $totalCopies = count($copies);
                        foreach ($copies as $c) {
                            if ($c['status'] === 'Available') $availableCopies++;
                        }
                    }
                ?>
                <tr>
                    <td><?php echo e($b['title']); ?></td>
                    <td><?php echo e($b['author'] ?: '-'); ?></td>
                    <td><?php echo e($b['isbn'] ?: '-'); ?></td>
                    <td><?php echo e($totalCopies); ?></td>
                    <td><?php echo e($availableCopies); ?></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=edit-book&id=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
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

if ($section === 'add-book') {
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-book me-2 text-primary"></i> Add Book</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../create.php?section=book">
            <div class="mb-3">
                <label class="form-label small fw-medium">Title</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Author</label>
                <input type="text" name="author" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">ISBN</label>
                <input type="text" name="isbn" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Description</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add Book</button>
            <a href="library.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'copies') {
    $bookId = (int)($_GET['book_id'] ?? 0);
    if ($bookId <= 0) {
        echo "Book not found.";
        exit;
    }

    // Get book details
    $book = null;
    $bStmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND school_id = ?");
    $bStmt->execute([$bookId, $schoolId]);
    $book = $bStmt->fetch();

    if (!$book) {
        echo "Book not found.";
        exit;
    }

    $copies = [];
    $cStmt = $pdo->prepare("SELECT * FROM copies WHERE book_id = ? AND school_id = ?");
    $cStmt->execute([$bookId, $schoolId]);
    $copies = $cStmt->fetchAll();
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-book me-2 text-primary"></i> Copies - <?php echo e($book['title']); ?></h4>
    </div>
    <div class="card-body p-0">
        <p>Book: <strong><?php echo e($book['title']); ?></strong> by <?php echo e($book['author']); ?> (ISBN: <?php echo e($book['isbn'] ?: '-'); ?>)</p>
        
        <?php if (empty($copies)): ?>
        <p class="text-muted">No copies found for this book.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <th>Copy #</th><th>Status</th><th>Issued To</th><th>Issue Date</th><th>Due Date</th><th>Actions</th>
            </thead>
            <tbody>
                <?php foreach ($copies as $c): ?>
                <tr>
                    <td><?php echo e($c['copy_number']); ?></td>
                    <td><span class="badge bg-<?php echo $c['status']; ?>"><?php echo e($c['status']); ?></span></td>
                    <td><?php echo e($c['issued_to'] ?: 'None'); ?></td>
                    <td><?php echo e($c['issue_date'] ?: '-'); ?></td>
                    <td><?php echo e($c['due_date'] ?: '-'); ?></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=return&copy_id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary" title="Return"><i class="fas fa-undo"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        
        <h6>Issue this book</h6>
        <form method="post" action="../issue.php">
            <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
            <input type="hidden" name="copy_id" value="">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $sStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
                    $sStmt->execute([$schoolId]);
                    foreach ($sStmt->fetchAll() as $s) {
                        echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Issue Book</button>
            <a href="?section=copies&book_id=<?php echo $book['id']; ?>" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'issue') {
    $bookId = (int)($_GET['book_id'] ?? 0);
    $copyId = (int)($_GET['copy_id'] ?? 0);
    $studentId = (int)($_POST['student_id'] ?? 0);
    
    if ($bookId > 0 && $copyId > 0 && $studentId > 0) {
        // Check if copy is available
        $cStmt = $pdo->prepare("SELECT status FROM copies WHERE id = ? AND school_id = ?");
        $cStmt->execute([$copyId, $schoolId]);
        $copy = $cStmt->fetch();
        
        if ($copy && $copy['status'] === 'Available') {
            // Issue the book - start a transaction
            $pdo->beginTransaction();
            try {
                $issueDate = date('Y-m-d');
                $dueDate = date('Y-m-d', strtotime('+14 days')); // 14 days loan
                
                $stmt = $pdo->prepare("INSERT INTO issues (book_id, copy_id, student_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, ?, 'issued')");
                $stmt->execute([$bookId, $copyId, $studentId, $issueDate, $dueDate]);
                
                // Update copy status to issued
                $pdo->prepare("UPDATE copies SET status = 'Issued', issued_to = ?, issue_date = ?, due_date = ? WHERE id = ?")
                    ->execute([$studentId, $issueDate, $dueDate, $copyId]);
                
                $pdo->commit();
                echo "<div class='alert alert-success'>Book issued successfully! Due date: " . e($dueDate) . "</div>";
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<div class='alert alert-danger'>Error issuing book: " . e($e->getMessage()) . "</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>This copy is not available for borrowing.</div>";
        }
    }
    
    // Refresh copies list
    $cStmt = $pdo->prepare("SELECT * FROM copies WHERE book_id = ? AND school_id = ?");
    $cStmt->execute([$bookId, $schoolId]);
    $copies = $cStmt->fetchAll();
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-book me-2 text-primary"></i> Issue Book - <?php echo e($book ? $book['title'] : 'Unknown'); ?></h4>
    </div>
    <div class="card-body p-0">
        <p>Student: <?php echo e($studentId > 0 ? 'Selected' : 'Select a student'); ?></p>
        <p>Copy #<?php echo e($copyId); ?> status: <?php echo e($copy['status'] ?? 'Unknown'); ?></p>
        
        <?php if ($copy && $copy['status'] !== 'Available'): ?>
        <div class="alert alert-warning">
            This copy is currently <?php echo e($copy['status']); ?> and cannot be borrowed.
        </div>
        <?php endif; ?>
        
        <form method="post" action="?section=issue&book_id=<?php echo $bookId; ?>&copy_id=<?php echo $copyId; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $sStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
                    $sStmt->execute([$schoolId]);
                    foreach ($sStmt->fetchAll() as $s) {
                        echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Issue Book</button>
            <a href="?section=copies&book_id=<?php echo $bookId; ?>" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'return') {
    $copyId = (int)($_GET['copy_id'] ?? 0);
    
    if ($copyId > 0) {
        // Check out the copy details first
        $cStmt = $pdo->prepare("SELECT c.*, b.title, s.full_name as student_name FROM copies c LEFT JOIN books b ON c.book_id = b.id LEFT JOIN students s ON c.issued_to = s.id WHERE c.id = ? AND c.school_id = ?");
        $cStmt->execute([$copyId, $schoolId]);
        $copy = $cStmt->fetch();
        
        if ($copy && $copy['status'] !== 'Available') {
            // Process the return
            $pdo->beginTransaction();
            try {
                $returnDate = date('Y-m-d');
                
                // Update copy status back to available
                $pdo->prepare("UPDATE copies SET status = 'Available', issued_to = NULL, issue_date = NULL, due_date = NULL WHERE id = ?")
                    ->execute([$copyId]);
                
                // Check if there's an active issue record
                $iStmt = $pdo->prepare("SELECT id, due_date FROM issues WHERE copy_id = ? AND status = 'issued' ORDER BY issue_date DESC LIMIT 1");
                $iStmt->execute([$copyId]);
                $issue = $iStmt->fetch();
                
                if ($issue) {
                    // Calculate any overdue fine
                    $dueDate = $issue['due_date'];
                    $fine = 0;
                    if ($dueDate) {
                        $daysOverdue = (strtotime($returnDate) - strtotime($dueDate)) / 86400;
                        if ($daysOverdue > 0) {
                            $fine = $daysOverdue * 2; // $2 per day fine
                        }
                    }
                    
                    // Update issue record
                    $pdo->prepare("UPDATE issues SET status = 'returned', return_date = ? WHERE id = ?")
                        ->execute([$returnDate, $issue['id']]);
                    
                    if ($fine > 0) {
                        // Create fine record
                        $pdo->prepare("INSERT INTO fine_records (issue_id, student_id, amount, description, created_at) VALUES (?, ?, ?, ?, NOW())")
                            ->execute([$issue['id'], $issue['student_id'], $fine, 'Overdue fine for: ' . $copy['title']]);
                    }
                }
                
                $pdo->commit();
                echo "<div class='alert alert-success'>Book returned successfully!</div>";
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<div class='alert alert-danger'>Error returning book: " . e($e->getMessage()) . "</div>";
            }
        } else {
            echo "<div class='alert alertdanger'>This copy is already available.</div>";
        }
    }
    
    // Refresh copies list
    $bookId = (int)($_GET['book_id'] ?? 0);
    $cStmt = $pdo->prepare("SELECT c.*, b.title FROM copies c LEFT JOIN books b ON c.book_id = b.id WHERE c.book_id = ? AND c.school_id = ?");
    $cStmt->execute([$bookId, $schoolId]);
    $copies = $cStmt->fetchAll();
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-book me-2 text-primary"></i> Return Book - <?php echo e($copyId > 0 ? 'Copy #' . $copyId : 'Unknown'); ?></h4>
    </div>
    <div class="card-body p-0">
        <?php if ($copy && $copy['status'] !== 'Available'): ?>
        <p>Copy #<?php echo e($copy['copy_number']); ?> is currently issued to: <?php echo e($copy['student_name']); ?></p>
        <p>Original due date: <?php echo e($copy['due_date']); ?></p>
        <form method="post" action="?section=return&copy_id=<?php echo $copyId; ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-undo me-1"></i> Return Book</button>
        </form>
        <?php else: ?>
        <p>This copy is already available.</p>
        <?php endif; ?>
        
        <a href="?section=copies&book_id=<?php echo $bookId; ?>" class="btn btn-outline-secondary">Back to Copies</a>
    </div>
</div>
<?php
}

if ($section === 'lost-damaged') {
    $copyId = (int)($_GET['copy_id'] ?? 0);
    $action = $_GET['action'] ?? 'select';
    
    // Get copy details with book info
    $cStmt = $pdo->prepare("SELECT c.*, b.title, b.author FROM copies c LEFT JOIN books b ON c.book_id = b.id WHERE c.id = ? AND c.school_id = ?");
    $cStmt->execute([$copyId, $schoolId]);
    $copy = $cStmt->fetch();
    
    if (!$copy) {
        echo "Copy not found.";
        exit;
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-exclamation-triangle me-2 text-warning"></i> Lost/Damaged Book</h4>
    </div>
    <div class="card-body p-0">
        <p>Book: <strong><?php echo e($copy['title']); ?></strong> by <?php echo e($copy['author']); ?></p>
        <p>Copy #: <?php echo e($copy['copy_number']); ?></p>
        <p>Current status: <span class="badge bg-<?php echo $copy['status']; ?>"><?php echo e($copy['status']); ?></span></p>
        
        <?php if ($action === 'select'): ?>
        <form method="post" action="?section=lost-damaged&copy_id=<?php echo $copyId; ?>&action=report">
            <div class="mb-3">
                <label class="form-label small fw-medium">Issue Type</label>
                <select name="issue_type" class="form-select" required>
                    <option value="lost">Lost</option>
                    <option value="damaged">Damaged</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Description</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Replacement Cost</label>
                <input type="number" name="replacement_cost" class="form-control" min="0" step="0.01" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Report</button>
            <a href="?section=copies&book_id=<?php echo $copy['book_id']; ?>" class="btn btn-outline-secondary">Cancel</a>
        </form>
        <?php endif; ?>
        
        <?php if ($action === 'report'): ?>
        <?php
            $issueType = $_POST['issue_type'] ?? '';
            $description = trim($_POST['description'] ?? '');
            $replacementCost = (float)($_POST['replacement_cost'] ?? 0);
            
            // Update copy status - lost/damaged copies must never become available
            $newStatus = ($issueType === 'lost') ? 'Lost' : 'Damaged';
            
            $pdo->beginTransaction();
            try {
                // Update copy status
                $pdo->prepare("UPDATE copies SET status = ?, is_available = 0 WHERE id = ?")
                    ->execute([$newStatus, $copyId]);
                
                // Record the lost/damaged status
                $pdo->prepare("INSERT INTO lost_damaged_records (copy_id, issue_type, description, replacement_cost, reported_at, school_id) VALUES (?, ?, ?, ?, NOW(), ?)")
                    ->execute([$copyId, $issueType, $description, $replacementCost, $schoolId]);
                
                // If lost, create a fee record
                if ($issueType === 'lost') {
                    $pdo->prepare("INSERT INTO fine_records (student_id, amount, description, created_at) VALUES (?, ?, ?, NOW())")
                        ->execute([$copy['issued_to'], $replacementCost, 'Lost book replacement: ' . $copy['title']]);
                }
                
                $pdo->commit();
                echo "<div class='alert alert-success'>Book marked as " . ucfirst($issueType) . ". The copy will no longer be available for borrowing.</div>";
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<div class='alert alert-danger'>Error: " . e($e->getMessage()) . "</div>";
            }
        ?>
        <div class="mt-3">
            <a href="?section=copies&book_id=<?php echo $copy['book_id']; ?>" class="btn btn-primary">Back to Copies</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php
}

require_once '../includes/footer.php';