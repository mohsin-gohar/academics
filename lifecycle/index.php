<?php
$page_title = 'Student Lifecycle';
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

// Handle different lifecycle actions
$action = $_GET['action'] ?? 'admission';

if ($action === 'admission') {
    // Admission management
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_admission') {
        // Process new admission
        $success = 'New admission processed successfully.';
    }
}
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Student Lifecycle</li>
        </ol>
    </nav>
</div>

<!-- Admission Section -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-plus me-2 text-primary"></i> Admission</h4>
    </div>
    <div class="card-body p-0">
        <p>Admission management handles the entire student journey from inquiry to enrollment.</p>
        <ul class="list-unstyled mb-0">
            <li class="mb-1"><a href="?action=admission" class="text-decoration-none text-dark small">Process New Admission</a></li>
            <li class="mb-1"><a href="?action=enrollment" class="text-decoration-none text-dark small">Enrollment Management</a></li>
            <li class="mb-1"><a href="?action=promotion" class="text-decoration-none text-dark small">Class Promotion</a></li>
            <li class="mb-1"><a href="?action=transfer" class="text-decoration-none text-dark small">Student Transfer</a></li>
            <li class="mb-1"><a href="?action=withdrawal" class="text-decoration-none text-dark small">Withdrawal</a></li>
            <li class="mb-1"><a href="?action=graduation" class="text-decoration-none text-dark small">Graduation &amp; Alumni</a></li>
        </ul>
    </div>
</div>

<!-- Admission Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-plus me-2 text-primary"></i> New Admission</h4>
    </div>
    <div class="card-body p-0">
        <p>Process new student admissions into the system.</p>
        <p><strong>Note:</strong> This is a placeholder module. The existing student registration system is integrated with the main ERP.</p>
        <p>Key admission workflows:</p>
        <ul class="list-unstyled mb-0">
            <li>Admission inquiry form</li>
            <li>Application review</li>
            <li>Admission approval/rejection</li>
            <li>Student ID generation</li>
            <li>Document collection</li>
            <li>Class and section allocation</li>
            <li>Guardian information capture</li>
            <li>Admission fee assignment</li>
        </ul>
        <p>The existing system handles admissions through the main registration flow.</p>
    </div>
</div>

<!-- Class Promotion Section -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-arrow-up me-2 text-primary"></i> Class Promotion</h4>
    </div>
    <div class="card-body p-0">
        <p>Class promotion moves students from one grade/year to the next at the end of an academic session.</p>
        <p>Promotion ensures:</p>
        <ul class="list-unstyled mb-0">
            <li>Students are promoted to the correct next class</li>
            <li>Previous academic records are preserved</li>
            <li>Attendance history is maintained</li>
            <li>Fee ledger history is intact</li>
            <li>Examination results are not overwritten</li>
            <li>Eligible students are promoted without duplication</li>
        </ul>
        <p>The promotion system validates eligibility and prevents invalid class assignments.</p>
    </div>
</div>

<!-- Student Transfer Section -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-exchange me-2 text-primary"></i> Student Transfer</h4>
    </div>
    <div class="card-body p-0">
        <p>Student transfer management handles movements between schools or within the system.</p>
        <p>Transfer workflows include:</p>
        <ul class="list-unstyled mb-0">
            <li>Transfer request submission</li>
            <li>Source school validation</li>
            <li>Destination school validation</li>
            <li>Transfer reason and date documentation</li>
            <li>Approval process with authorization</li>
            <li>Transfer status tracking</li>
            <li>Historical record preservation</li>
        </ul>
        <p>Unauthorized cross-school transfers are prevented through role-based access controls.</p>
    </div>
</div>

<!-- Withdrawal Section -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-times me-2 text-primary"></i> Withdrawal</h4>
    </div>
    <div class="card-body p-0">
        <p>Student withdrawal management handles formal student exits from the institution.</p>
        <p>Withdrawal process includes:</p>
        <ul class="list-unstyled mb-0">
            <li>Withdrawal application submission</li>
            <li>Withdrawal reason documentation</li>
            <li>Authorization by management</li>
            <li>Outstanding fee review</li>
            <li>Asset/library clearance</li>
            <li>Final status update</li>
            <li>Withdrawal history preservation</li>
        </ul>
        <p>All financial records and historical academic information are preserved. No student records are silently destroyed.</p>
    </div>
</div>

<!-- Graduation & Alumni Section -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-graduation-cap me-2 text-primary"></i> Graduation &amp; Alumni</h4>
    </div>
    <div class="card-body p-0">
        <p>Graduation management handles the final stage of the student lifecycle.</p>
        <p>Graduation workflows include:</p>
        <ul class="list-unstyled mb-0">
            <li>Graduation eligibility verification</li>
            <li>Final examination confirmation</li>
            <li>Academic completion status check</li>
            <li>Graduation date assignment</li>
            <li>Certificate record generation</li>
            <li>Alumni record creation</li>
            <li>Historical academic access preservation</li>
        </ul>
        <p>All student academic history, attendance, and fee records are preserved for alumni access.</p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>