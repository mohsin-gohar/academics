<?php
$page_title = 'Application Review';
require_once '../includes/header.php';
require_once '../includes/admissions.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    setFlashMessage('error', 'A school context is required to manage admissions.');
    header('Location: ../dashboard.php');
    exit;
}
$actorId = (int)($_SESSION['user_id'] ?? 0);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$application = $id > 0 ? admission_get($pdo, $schoolId, $id) : null;
if (!$application) {
    setFlashMessage('error', 'Application not found.');
    header('Location: index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            switch ($action) {
                case 'submit':
                    admission_submit($pdo, $schoolId, $id, $actorId);
                    setFlashMessage('success', 'Application submitted for review.');
                    header('Location: review.php?id=' . $id);
                    exit;
                case 'review':
                    admission_mark_under_review($pdo, $schoolId, $id, $actorId, $_POST['remarks'] ?? null);
                    setFlashMessage('success', 'Application marked as under review.');
                    header('Location: review.php?id=' . $id);
                    exit;
                case 'waitlist':
                    admission_waitlist($pdo, $schoolId, $id, $actorId, $_POST['remarks'] ?? null);
                    setFlashMessage('success', 'Application moved to the waitlist.');
                    header('Location: review.php?id=' . $id);
                    exit;
                case 'reject':
                    $reason = trim((string)($_POST['rejection_reason'] ?? ''));
                    if ($reason === '') {
                        throw new InvalidArgumentException('A rejection reason is required.');
                    }
                    admission_reject($pdo, $schoolId, $id, $actorId, $reason);
                    setFlashMessage('success', 'Application rejected.');
                    header('Location: review.php?id=' . $id);
                    exit;
                case 'withdraw':
                    admission_withdraw($pdo, $schoolId, $id, $actorId, $_POST['remarks'] ?? null);
                    setFlashMessage('success', 'Application withdrawn.');
                    header('Location: review.php?id=' . $id);
                    exit;
                case 'accept':
                    $result = admission_accept_application($pdo, $schoolId, $id, $actorId, $_POST['remarks'] ?? null);
                    setFlashMessage('success', $result['created'] ? 'Application accepted and student enrolled.' : 'Application was already converted; existing student reopened.');
                    header('Location: ../students/show.php?id=' . (int)$result['student_id']);
                    exit;
                case 'upload_document':
                    if (empty($_FILES['document']) || !is_array($_FILES['document'])) {
                        throw new InvalidArgumentException('Choose a document to upload.');
                    }
                    admission_attach_document(
                        $pdo,
                        $schoolId,
                        $id,
                        $_FILES['document'],
                        $actorId,
                        trim((string)($_POST['document_type'] ?? 'supporting')) ?: 'supporting'
                    );
                    setFlashMessage('success', 'Document uploaded.');
                    header('Location: review.php?id=' . $id);
                    exit;
                default:
                    throw new InvalidArgumentException('Unknown action.');
            }
        } catch (InvalidArgumentException | RuntimeException $e) {
            $errors[] = $e->getMessage();
            $application = admission_get($pdo, $schoolId, $id) ?: $application;
        }
    }
}

$documents = admission_documents($pdo, $schoolId, $id);
$audit = admission_audit_trail($pdo, $schoolId, $id);
$capacity = admission_class_capacity($pdo, $schoolId, (int)$application['class_id'], (int)$application['academic_year_id']);
$transitions = admission_status_transitions()[(string)$application['status']] ?? [];
$status = (string)$application['status'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h4 class="mb-1"><i class="fas fa-file-lines me-2 text-primary"></i><?php echo e($application['reference_number']); ?></h4>
        <div class="text-muted"><?php echo e($application['applicant_name']); ?> · <?php echo e($application['year_label'] ?: 'No year'); ?> · Grade <?php echo $application['grade_level'] !== null ? (int)$application['grade_level'] . '-' . e($application['class_section']) : '—'; ?></div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-<?php echo e(admission_status_badge($status)); ?> fs-6"><?php echo e(admission_status_label($status)); ?></span>
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Applications</a>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-id-card me-2 text-primary"></i>Application details</span>
                <?php if (admission_is_editable($status)): ?>
                <a href="create.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-edit me-1"></i> Edit draft</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Applicant</div>
                        <div class="fw-semibold"><?php echo e($application['applicant_name']); ?></div>
                        <div><?php echo e($application['applicant_email']); ?></div>
                        <div><?php echo e($application['applicant_phone'] ?: 'No phone'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Guardian</div>
                        <div class="fw-semibold"><?php echo e($application['guardian_name']); ?> (<?php echo e($application['guardian_relationship']); ?>)</div>
                        <div><?php echo e($application['guardian_email'] ?: 'No guardian email'); ?></div>
                        <div><?php echo e($application['guardian_phone'] ?: 'No guardian phone'); ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small text-uppercase">Date of birth</div>
                        <div><?php echo $application['date_of_birth'] ? e(formatDate($application['date_of_birth'])) : '—'; ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small text-uppercase">Gender</div>
                        <div><?php echo e($application['gender'] ?: '—'); ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small text-uppercase">Nationality</div>
                        <div><?php echo e($application['nationality'] ?: '—'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Current school / grade</div>
                        <div><?php echo e($application['current_school'] ?: '—'); ?><?php echo $application['current_grade'] ? ' · ' . e($application['current_grade']) : ''; ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Address</div>
                        <div><?php echo e($application['address'] ?: '—'); ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Placement</div>
                        <div><?php echo e($application['year_label'] ?: '—'); ?> · Grade <?php echo $application['grade_level'] !== null ? (int)$application['grade_level'] . '-' . e($application['class_section']) : '—'; ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small text-uppercase">Admission number</div>
                        <div><code><?php echo e($application['admission_number']); ?></code></div>
                    </div>
                    <?php if ($application['remarks']): ?>
                    <div class="col-12">
                        <div class="text-muted small text-uppercase">Remarks</div>
                        <div><?php echo nl2br(e($application['remarks'])); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($application['rejection_reason']): ?>
                    <div class="col-12">
                        <div class="text-muted small text-uppercase">Rejection reason</div>
                        <div class="text-danger"><?php echo e($application['rejection_reason']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($application['student_id']): ?>
                    <div class="col-12">
                        <div class="alert alert-success mb-0">
                            <i class="fas fa-user-graduate me-2"></i>
                            Converted to student #<?php echo (int)$application['student_id']; ?> (<?php echo e($application['student_number']); ?>).
                            <a href="../students/show.php?id=<?php echo (int)$application['student_id']; ?>" class="alert-link">Open student profile</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-paperclip me-2 text-primary"></i>Documents (<?php echo count($documents); ?>)</div>
            <div class="card-body">
                <?php if ($documents): ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-3">
                        <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Uploaded</th><th class="text-end">Download</th></tr></thead>
                        <tbody>
                        <?php foreach ($documents as $document): ?>
                            <tr>
                                <td><?php echo e($document['original_name']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo e($document['document_type']); ?></span></td>
                                <td><?php echo number_format(((int)$document['file_size']) / 1024, 1); ?> KB</td>
                                <td><small><?php echo e(formatDateTime($document['created_at'])); ?><?php echo $document['uploaded_by_name'] ? ' · ' . e($document['uploaded_by_name']) : ''; ?></small></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="document.php?admission_id=<?php echo $id; ?>&id=<?php echo (int)$document['id']; ?>"><i class="fas fa-download"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted mb-3">No documents uploaded.</p>
                <?php endif; ?>

                <?php if (!in_array($status, ['rejected', 'withdrawn'], true)): ?>
                <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <input type="hidden" name="action" value="upload_document">
                    <div class="col-md-4">
                        <label class="form-label" for="document">Add document</label>
                        <input type="file" class="form-control" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="document_type">Type</label>
                        <select class="form-select" id="document_type" name="document_type">
                            <option value="birth_certificate">Birth certificate</option>
                            <option value="previous_report">Previous report</option>
                            <option value="identification">Identification</option>
                            <option value="supporting" selected>Supporting document</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-primary" type="submit"><i class="fas fa-upload me-1"></i> Upload</button>
                        <div class="form-text">PDF/JPG/PNG/DOC/DOCX, max 5 MB.</div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Audit trail</div>
            <div class="card-body">
                <?php if (!$audit): ?>
                <p class="text-muted mb-0">No audit entries yet.</p>
                <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($audit as $entry): ?>
                    <li class="d-flex gap-3 py-2 border-bottom">
                        <div class="text-muted small text-nowrap"><?php echo e(formatDateTime($entry['created_at'])); ?></div>
                        <div>
                            <div><?php echo e($entry['description']); ?></div>
                            <div class="small text-muted"><?php echo e($entry['action']); ?><?php echo $entry['actor_name'] ? ' · ' . e($entry['actor_name']) : ''; ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-gavel me-2 text-primary"></i>Review actions</div>
            <div class="card-body">
                <?php if ($capacity['exists']): ?>
                <div class="small text-muted mb-3">
                    Class capacity:
                    <strong><?php echo (int)$capacity['enrolled']; ?></strong>
                    <?php if ((int)$capacity['capacity'] > 0): ?>/ <strong><?php echo (int)$capacity['capacity']; ?></strong> seats used<?php else: ?> students (no fixed limit)<?php endif; ?>
                    <?php if ($capacity['available'] !== null): ?>
                    <div class="progress mt-2" style="height:6px;"><div class="progress-bar bg-<?php echo $capacity['available'] > 0 ? 'success' : 'danger'; ?>" style="width:<?php echo min(100, (int)round($capacity['enrolled'] / max(1, (int)$capacity['capacity']) * 100)); ?>%"></div></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if (in_array('accepted', $transitions, true)): ?>
                <form method="post" class="mb-2" onsubmit="return confirm('Accept this application and create the student account?');">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <input type="hidden" name="action" value="accept">
                    <div class="mb-2">
                        <label class="form-label small" for="accept_remarks">Acceptance remarks</label>
                        <textarea class="form-control form-control-sm" id="accept_remarks" name="remarks" rows="2" maxlength="1000"></textarea>
                    </div>
                    <button class="btn btn-success w-100" type="submit" <?php echo $capacity['available'] === 0 ? 'disabled title="Class is full"' : ''; ?>>
                        <i class="fas fa-check me-1"></i> Accept &amp; enrol student
                    </button>
                    <?php if ($capacity['available'] === 0): ?><div class="form-text text-danger">Class is full. Move the application to the waitlist or free a seat.</div><?php endif; ?>
                </form>
                <?php endif; ?>

                <?php if ($transitions): ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                    <div class="mb-2">
                        <label class="form-label small" for="remarks">Review remarks</label>
                        <textarea class="form-control form-control-sm" id="remarks" name="remarks" rows="2" maxlength="2000"></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small" for="rejection_reason">Rejection reason (required to reject)</label>
                        <input class="form-control form-control-sm" id="rejection_reason" name="rejection_reason" maxlength="255">
                    </div>
                    <div class="d-grid gap-2">
                        <?php if (in_array('submitted', $transitions, true)): ?>
                        <button class="btn btn-primary btn-sm" name="action" value="submit"><i class="fas fa-paper-plane me-1"></i> Submit application</button>
                        <?php endif; ?>
                        <?php if (in_array('under_review', $transitions, true)): ?>
                        <button class="btn btn-info btn-sm text-white" name="action" value="review"><i class="fas fa-magnifying-glass me-1"></i> Mark under review</button>
                        <?php endif; ?>
                        <?php if (in_array('waitlisted', $transitions, true)): ?>
                        <button class="btn btn-warning btn-sm" name="action" value="waitlist"><i class="fas fa-hourglass-half me-1"></i> Move to waitlist</button>
                        <?php endif; ?>
                        <?php if (in_array('rejected', $transitions, true)): ?>
                        <button class="btn btn-danger btn-sm" name="action" value="reject" onclick="return confirm('Reject this application?');"><i class="fas fa-times me-1"></i> Reject application</button>
                        <?php endif; ?>
                        <?php if (in_array('withdrawn', $transitions, true)): ?>
                        <button class="btn btn-outline-secondary btn-sm" name="action" value="withdraw" onclick="return confirm('Withdraw this application?');"><i class="fas fa-ban me-1"></i> Withdraw application</button>
                        <?php endif; ?>
                    </div>
                </form>
                <?php elseif ($status === 'accepted'): ?>
                <p class="text-success mb-0"><i class="fas fa-check-circle me-1"></i> This application has been accepted.</p>
                <?php else: ?>
                <p class="text-muted mb-0">No further review actions for status <?php echo e(admission_status_label($status)); ?>.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-timeline me-2 text-primary"></i>Status timeline</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between"><span>Created</span><span><?php echo e(formatDateTime($application['created_at'])); ?></span></div>
                <div class="d-flex justify-content-between"><span>Submitted</span><span><?php echo $application['submitted_at'] ? e(formatDateTime($application['submitted_at'])) : '—'; ?></span></div>
                <div class="d-flex justify-content-between"><span>Reviewed</span><span><?php echo $application['reviewed_at'] ? e(formatDateTime($application['reviewed_at'])) : '—'; ?></span></div>
                <div class="d-flex justify-content-between"><span>Accepted</span><span><?php echo $application['accepted_at'] ? e(formatDateTime($application['accepted_at'])) : '—'; ?></span></div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
