<?php
/**
 * Public online admission application.
 *
 * The school is selected with ?school=SCHOOL_CODE (the same code shown on the
 * public school directory). No authenticated session is required, but every
 * write is CSRF protected, rate limited and validated server-side.
 */
require_once '../includes/functions.php';
require_once '../includes/tenant.php';
require_once '../includes/admissions.php';
startSecureSession();
require_once '../config/db.php';

$schoolCode = strtoupper(trim((string)($_GET['school'] ?? $_POST['school'] ?? '')));
$school = $schoolCode !== '' ? school_by_code($pdo, $schoolCode, true) : null;
$errors = [];
$success = null;
$form = [];
$years = [];
$classes = [];

if ($school) {
    $years = admission_years($pdo, (int)$school['id']);
    $classes = admission_classes($pdo, (int)$school['id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $school) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } elseif (rate_limit_exceeded($pdo, 'admission_public', (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . (int)$school['id'], 10, 900)) {
        $errors[] = 'Too many applications from this connection. Please try again later.';
    } else {
        $form = $_POST;
        try {
            $applicationId = admission_create_application($pdo, (int)$school['id'], [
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
                'status' => 'submitted',
            ], null);
            $application = admission_get($pdo, (int)$school['id'], $applicationId);
            $success = [
                'reference' => $application['reference_number'] ?? '',
                'number' => $application['admission_number'] ?? '',
                'name' => $application['applicant_name'] ?? '',
            ];
            if (!empty($_FILES['document']) && is_array($_FILES['document']) && (int)($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    admission_attach_document($pdo, (int)$school['id'], $applicationId, $_FILES['document'], null, 'supporting');
                } catch (Throwable $uploadError) {
                    $errors[] = 'Application received, but the document could not be stored: ' . $uploadError->getMessage();
                }
            }
            $form = [];
        } catch (InvalidArgumentException | RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$schoolName = $school['school_name'] ?? 'School admissions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Apply for admission · <?php echo e($schoolName); ?></title>
<link rel="icon" type="image/svg+xml" href="../assets/img/academics-mark.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
body{background:#f4f7fb;color:#0f172a;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
.hero{background:radial-gradient(700px 320px at 85% -30%,rgba(79,70,229,.22),transparent 60%),#fff;border-bottom:1px solid #e2e8f0;padding:40px 0 30px}
.hero h1{font-weight:800;letter-spacing:-.03em}
.card{border:1px solid #e6eaf2;border-radius:16px;box-shadow:0 18px 45px rgba(15,23,42,.06)}
.form-label{font-weight:600;font-size:.9rem}
.form-text{font-size:.8rem}
.section-title{font-size:.78rem;letter-spacing:.12em;text-transform:uppercase;color:#64748b;font-weight:700}
</style>
</head>
<body>
<header class="hero">
    <div class="container">
        <a href="index.php" class="text-decoration-none text-muted small"><i class="fas fa-arrow-left me-1"></i>Back to school directory</a>
        <h1 class="mt-2 mb-1"><?php echo $school ? e($schoolName) : 'Online admission application'; ?></h1>
        <p class="text-muted mb-0"><?php echo $school ? 'Submit an application for the current admission cycle. You will receive a reference number instantly.' : 'Enter your school code to open the correct application form.'; ?></p>
    </div>
</header>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <?php if (!$school): ?>
                <div class="card"><div class="card-body p-4">
                    <h5 class="mb-3"><i class="fas fa-school me-2 text-primary"></i>Find your school</h5>
                    <form method="get" class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="school_code">School code</label>
                            <input class="form-control" id="school_code" name="school" placeholder="e.g. SCH001" value="<?php echo e($schoolCode); ?>" required>
                            <div class="form-text">The code is shown on the public school directory.</div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button class="btn btn-primary w-100" type="submit">Continue</button>
                        </div>
                    </form>
                    <?php if ($schoolCode !== ''): ?>
                    <div class="alert alert-warning mt-3 mb-0">No active school was found for code <strong><?php echo e($schoolCode); ?></strong>.</div>
                    <?php endif; ?>
                </div></div>
            </div>
            <?php else: ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <h5 class="alert-heading"><i class="fas fa-check-circle me-2"></i>Application submitted</h5>
                    <p class="mb-1">Thank you, <?php echo e($success['name']); ?>. Your application has been received.</p>
                    <p class="mb-0">Reference: <strong><?php echo e($success['reference']); ?></strong> · Admission number: <strong><?php echo e($success['number']); ?></strong></p>
                    <hr>
                    <p class="mb-0 small">Keep this reference. The admissions office will contact you after review.</p>
                </div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <?php if (!$years || !$classes): ?>
                    <div class="alert alert-warning">This school has not opened its admission cycle yet. Please check back later or contact the school office.</div>
                <?php else: ?>
                <form method="post" enctype="multipart/form-data" class="card" novalidate>
                    <div class="card-body p-4">
                        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                        <input type="hidden" name="school" value="<?php echo e($schoolCode); ?>">
                        <div class="section-title mb-2">Student information</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="applicant_name">Full name <span class="text-danger">*</span></label>
                                <input class="form-control" id="applicant_name" name="applicant_name" required maxlength="150" value="<?php echo e($form['applicant_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="applicant_email">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="applicant_email" name="applicant_email" required maxlength="150" value="<?php echo e($form['applicant_email'] ?? ''); ?>">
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
                                <label class="form-label" for="previous_school_year">Previous year</label>
                                <input class="form-control" id="previous_school_year" name="previous_school_year" maxlength="20" value="<?php echo e($form['previous_school_year'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="section-title mb-2">Guardian information</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="guardian_name">Guardian name <span class="text-danger">*</span></label>
                                <input class="form-control" id="guardian_name" name="guardian_name" required maxlength="150" value="<?php echo e($form['guardian_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="guardian_email">Guardian email</label>
                                <input type="email" class="form-control" id="guardian_email" name="guardian_email" maxlength="150" value="<?php echo e($form['guardian_email'] ?? ''); ?>">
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

                        <div class="section-title mb-2">Placement</div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="academic_year_id">Academic year <span class="text-danger">*</span></label>
                                <select class="form-select" id="academic_year_id" name="academic_year_id" required>
                                    <option value="">Select year</option>
                                    <?php foreach ($years as $year): ?>
                                    <option value="<?php echo (int)$year['id']; ?>" <?php echo (int)($form['academic_year_id'] ?? 0) === (int)$year['id'] ? 'selected' : ''; ?>><?php echo e($year['year_label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="class_id">Class / section <span class="text-danger">*</span></label>
                                <select class="form-select" id="class_id" name="class_id" required>
                                    <option value="">Select class</option>
                                    <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo (int)$class['id']; ?>" data-year="<?php echo (int)$class['academic_year_id']; ?>" <?php echo (int)($form['class_id'] ?? 0) === (int)$class['id'] ? 'selected' : ''; ?>>
                                        Grade <?php echo (int)$class['grade_level']; ?>-<?php echo e($class['section']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="document">Supporting document (optional)</label>
                                <input type="file" class="form-control" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                <div class="form-text">PDF/JPG/PNG/DOC/DOCX, max 5 MB. Stored privately and reviewed by staff only.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="remarks">Anything else we should know?</label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3" maxlength="2000"><?php echo e($form['remarks'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane me-1"></i>Submit application</button>
                        </div>
                        <p class="text-muted small mt-3 mb-0">By submitting, you confirm the information is accurate. The school will contact you using the details provided.</p>
                    </div>
                </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const year = document.getElementById('academic_year_id');
    const classes = document.getElementById('class_id');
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
})();
</script>
</body>
</html>
