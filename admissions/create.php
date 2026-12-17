<?php
$page_title = 'New Admission Application';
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
$applicationId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$editing = $applicationId > 0 ? admission_get($pdo, $schoolId, $applicationId) : null;
if ($applicationId > 0 && !$editing) {
    setFlashMessage('error', 'Application not found.');
    header('Location: index.php');
    exit;
}
if ($editing && !admission_is_editable((string)$editing['status'])) {
    setFlashMessage('error', 'Only draft applications can be edited.');
    header('Location: review.php?id=' . $applicationId);
    exit;
}

$errors = [];
$form = $editing ?: [
    'applicant_name' => '', 'applicant_email' => '', 'applicant_phone' => '',
    'date_of_birth' => '', 'gender' => '', 'nationality' => '', 'address' => '',
    'current_school' => '', 'current_grade' => '', 'previous_school_year' => '',
    'guardian_name' => '', 'guardian_email' => '', 'guardian_phone' => '',
    'guardian_relationship' => 'Parent', 'academic_year_id' => 0, 'class_id' => 0,
    'remarks' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $form = array_merge($form, $_POST);
        $submit = (($_POST['action'] ?? '') === 'submit');
        $payload = [
            'applicant_name' => $_POST['applicant_name'] ?? '',
            'applicant_email' => $_POST['applicant_email'] ?? '',
            'applicant_phone' => $_POST['applicant_phone'] ?? '',
            'date_of_birth' => $_POST['date_of_birth'] ?? '',
            'gender' => $_POST['gender'] ?? '',
            'nationality' => $_POST['nationality'] ?? '',
            'address' => $_POST['address'] ?? '',
            'current_school' => $_POST['current_school'] ?? '',
            'current_grade' => $_POST['current_grade'] ?? '',
            'previous_school_year' => $_POST['previous_school_year'] ?? '',
            'guardian_name' => $_POST['guardian_name'] ?? '',
            'guardian_email' => $_POST['guardian_email'] ?? '',
            'guardian_phone' => $_POST['guardian_phone'] ?? '',
            'guardian_relationship' => $_POST['guardian_relationship'] ?? 'Parent',
            'academic_year_id' => (int)($_POST['academic_year_id'] ?? 0),
            'class_id' => (int)($_POST['class_id'] ?? 0),
            'remarks' => $_POST['remarks'] ?? '',
            'status' => $submit ? 'submitted' : 'draft',
        ];
        try {
            if ($editing) {
                admission_update_draft($pdo, $schoolId, $applicationId, $payload, $actorId);
                setFlashMessage('success', $submit ? 'Application updated and submitted.' : 'Draft application updated.');
                header('Location: review.php?id=' . $applicationId);
                exit;
            }
            $newId = admission_create_application($pdo, $schoolId, $payload, $actorId);
            setFlashMessage('success', $submit ? 'Application submitted successfully.' : 'Draft application created.');
            header('Location: review.php?id=' . $newId);
            exit;
        } catch (InvalidArgumentException | RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$years = admission_years($pdo, $schoolId);
$classes = admission_classes($pdo, $schoolId);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i><?php echo $editing ? 'Edit Draft Application' : 'New Admission Application'; ?></h4>
        <p class="text-muted mb-0">Staff-assisted application. You can save a draft and submit it for review later.</p>
    </div>
    <a href="<?php echo $editing ? 'review.php?id=' . (int)$applicationId : 'index.php'; ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>Please correct the following:</strong>
    <ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (!$years || !$classes): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle me-2"></i>
    Admissions need an academic year and class before applications can be recorded.
    <?php if (isSchoolManagement()): ?>
    <a href="../academic/years/index.php" class="alert-link">Create an academic year</a> and
    <a href="../academic/classes/index.php" class="alert-link">add a class</a> first.
    <?php endif; ?>
</div>
<?php endif; ?>

<form method="post" class="card" novalidate>
    <div class="card-header"><i class="fas fa-id-card me-2 text-primary"></i>Student Information</div>
    <div class="card-body">
        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
        <input type="hidden" name="id" value="<?php echo (int)$applicationId; ?>">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="applicant_name">Applicant full name <span class="text-danger">*</span></label>
                <input class="form-control" id="applicant_name" name="applicant_name" required maxlength="150" value="<?php echo e($form['applicant_name'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="applicant_email">Applicant email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="applicant_email" name="applicant_email" required maxlength="150" value="<?php echo e($form['applicant_email'] ?? ''); ?>">
                <div class="form-text">Used for the student account and duplicate application checks.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="applicant_phone">Phone</label>
                <input class="form-control" id="applicant_phone" name="applicant_phone" maxlength="30" value="<?php echo e($form['applicant_phone'] ?? ''); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="date_of_birth">Date of birth</label>
                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?php echo e($form['date_of_birth'] ?? ''); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="gender">Gender</label>
                <select class="form-select" id="gender" name="gender">
                    <option value="">Prefer not to say</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $gender): ?>
                    <option value="<?php echo e($gender); ?>" <?php echo ($form['gender'] ?? '') === $gender ? 'selected' : ''; ?>><?php echo e($gender); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nationality">Nationality</label>
                <input class="form-control" id="nationality" name="nationality" maxlength="80" value="<?php echo e($form['nationality'] ?? ''); ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="address">Address</label>
                <input class="form-control" id="address" name="address" maxlength="255" value="<?php echo e($form['address'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="current_school">Current school</label>
                <input class="form-control" id="current_school" name="current_school" maxlength="150" value="<?php echo e($form['current_school'] ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="current_grade">Current grade</label>
                <input class="form-control" id="current_grade" name="current_grade" maxlength="30" value="<?php echo e($form['current_grade'] ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="previous_school_year">Previous school year</label>
                <input class="form-control" id="previous_school_year" name="previous_school_year" maxlength="20" placeholder="2024-2025" value="<?php echo e($form['previous_school_year'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <div class="card-header border-top"><i class="fas fa-people-roof me-2 text-primary"></i>Guardian Information</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="guardian_name">Guardian full name <span class="text-danger">*</span></label>
                <input class="form-control" id="guardian_name" name="guardian_name" required maxlength="150" value="<?php echo e($form['guardian_name'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="guardian_email">Guardian email</label>
                <input type="email" class="form-control" id="guardian_email" name="guardian_email" maxlength="150" value="<?php echo e($form['guardian_email'] ?? ''); ?>">
                <div class="form-text">A parent portal account is created and linked when the student is admitted.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="guardian_phone">Guardian phone</label>
                <input class="form-control" id="guardian_phone" name="guardian_phone" maxlength="30" value="<?php echo e($form['guardian_phone'] ?? ''); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="guardian_relationship">Relationship</label>
                <select class="form-select" id="guardian_relationship" name="guardian_relationship">
                    <?php foreach (['Parent', 'Mother', 'Father', 'Guardian', 'Other'] as $relationship): ?>
                    <option value="<?php echo e($relationship); ?>" <?php echo ($form['guardian_relationship'] ?? 'Parent') === $relationship ? 'selected' : ''; ?>><?php echo e($relationship); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="card-header border-top"><i class="fas fa-school me-2 text-primary"></i>Placement</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label" for="academic_year_id">Academic year <span class="text-danger">*</span></label>
                <select class="form-select" id="academic_year_id" name="academic_year_id" required>
                    <option value="">Select academic year</option>
                    <?php foreach ($years as $year): ?>
                    <option value="<?php echo (int)$year['id']; ?>" <?php echo (int)($form['academic_year_id'] ?? 0) === (int)$year['id'] ? 'selected' : ''; ?>>
                        <?php echo e($year['year_label']); ?><?php echo (int)$year['is_active'] === 1 ? ' (active)' : ''; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="class_id">Class / section <span class="text-danger">*</span></label>
                <select class="form-select" id="class_id" name="class_id" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo (int)$class['id']; ?>"
                            data-year="<?php echo (int)$class['academic_year_id']; ?>"
                            <?php echo (int)($form['class_id'] ?? 0) === (int)$class['id'] ? 'selected' : ''; ?>>
                        Grade <?php echo (int)$class['grade_level']; ?>-<?php echo e($class['section']); ?>
                        (<?php echo (int)$class['enrolled']; ?><?php echo (int)$class['capacity'] > 0 ? '/' . (int)$class['capacity'] : ''; ?> seats)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="form-control-plaintext small text-muted">Capacity is checked again at approval.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="remarks">Internal remarks</label>
                <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="2000"><?php echo e($form['remarks'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
        <a href="<?php echo $editing ? 'review.php?id=' . (int)$applicationId : 'index.php'; ?>" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" name="action" value="draft" class="btn btn-outline-primary"><i class="fas fa-save me-1"></i> Save Draft</button>
        <button type="submit" name="action" value="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Save &amp; Submit</button>
    </div>
</form>

<script>
(function () {
    const year = document.getElementById('academic_year_id');
    const classes = document.getElementById('class_id');
    if (!year || !classes) return;
    const refresh = function () {
        const selectedYear = year.value;
        let selectedStillVisible = false;
        Array.from(classes.options).forEach(function (option) {
            if (!option.value) return;
            const visible = option.dataset.year === selectedYear;
            option.hidden = !visible;
            option.disabled = !visible;
            if (visible && option.selected) selectedStillVisible = true;
        });
        if (!selectedStillVisible && classes.selectedOptions.length && classes.selectedOptions[0].value) {
            classes.value = '';
        }
    };
    year.addEventListener('change', refresh);
    refresh();
})();
</script>

<?php require_once '../includes/footer.php'; ?>
