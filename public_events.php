<?php
/** Public, tenant-scoped academic calendar. */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tenant.php';
require_once __DIR__ . '/includes/saas.php';
require_once __DIR__ . '/includes/public_calendar.php';
require_once __DIR__ . '/config/db.php';
startSecureSession();
$is_public = true;

$school = saas_bootstrap_school_context($pdo);
$code = is_string($_GET['code'] ?? null) ? strtoupper(trim($_GET['code'])) : '';
if (isset($_GET['code']) && !is_string($_GET['code'])) {
    http_response_code(404);
    $calendarError = 'School not found.';
} elseif ($code !== '') {
    // A school subdomain is authoritative. On the platform domain, require
    // an explicit valid school code or an authenticated user's own school.
    $requestedSchool = school_by_code($pdo, $code, false);
    if (!$requestedSchool || ($school && (int)$school['id'] !== (int)$requestedSchool['id'])) {
        http_response_code(404);
        $school = null;
        $calendarError = 'School not found.';
    } else {
        $school = $requestedSchool;
    }
} elseif (!$school && isLoggedIn() && currentSchoolId() !== null) {
    // Public event data is still limited to an explicitly selected school.
    $school = school_by_id($pdo, (int) currentSchoolId());
}

if ($school && !saas_school_is_accessible($school)) {
    http_response_code(403);
    $school = null;
    $calendarError = 'This school calendar is unavailable.';
}
if (!empty($calendarError)) $school = null;

$typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!in_array($typeFilter, ['Holiday', 'Function', 'Exam'], true)) $typeFilter = '';
extract(public_calendar_data($pdo, $school ? (int)$school['id'] : null, $typeFilter), EXTR_SKIP);
$schoolName = (string)($school['school_name'] ?? APP_NAME);
$filterUrl = static fn (string $type = ''): string => public_calendar_filter_url($school, $type);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo e($schoolName . ' — Public Academic Calendar'); ?></title>
    <meta name="description" content="Public academic calendar for <?php echo e($schoolName); ?> — scheduled events, examinations and gazetted holidays">
    <link rel="icon" type="image/svg+xml" href="assets/img/academics-mark.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #14243B;
            --primary-blue: #315EAA;
            --accent-teal: #168F8A;
            --bg-light: #F6F7F9;
            --white: #FFFFFF;
            --text-main: #182230;
            --text-secondary: #667085;
            --border: #E5E8ED;
            --danger: #DC3545;
            --warning: #FFC107;
            --success: #198754;
            --info: #6C757D;
        }

        *{margin:0;padding:0;box-sizing:border-box}
        html{font-size:16px}
        @media(max-width:768px){html{font-size:15px}}

        body{
            font-family:'Inter',system-ui,sans-serif;
            background:#F6F7F9;
            color:#182230
        }

        h1,h2,h3,.display-6,.fw-bold{font-family:'Plus Jakarta Sans';letter-spacing:-.02em}
        p{margin-bottom:1.2rem}

        a{color:inherit;text-decoration:none}
        a:hover{color:var(--primary-blue)}

        img{max-width:100%;height:auto}

        /* --- Navbar --- */
        .saas-navbar{
            background:#FFFFFF;
            border-bottom:1px solid var(--border);
            padding:0.75rem 0;
            position:fixed;
            width:100%;
            top:0;
            z-index:1000
        }

        .saas-navbar .container{
            max-width:1200px;
            margin:0 auto;
            display:flex;
            align-items:center;
            justify-content:space-between
        }

        .saas-navbar .brand{
            display:flex;
            align-items:center;
            gap:0.5rem
        }

        .saas-navbar .brand img{
            width:40px;
            height:40px;
            border-radius:6px
        }

        .saas-navbar .brand .fw-bold{
            font-weight:800;
            font-size:1.25rem
        }

        .saas-navbar .brand .text-muted{
            font-size:0.65rem;
            text-transform:uppercase;
            letter-spacing:.05em
        }

        .saas-navbar .nav-link{
            font-size:0.75rem;
            font-weight:500;
            color:#667085;
            padding:0!important;
            margin:0 0.25rem;
            transition:.15s ease
        }

        .saas-navbar .nav-link:hover{
            color:#14243B
        }

        .saas-navbar .btn{
            font-size:0.75rem;
            padding:0.4rem 0.75rem;
            border-radius:6px
        }

        /* --- Page Title --- */
        .ac-page-title{
            padding:6rem 0 2rem;
            background:var(--bg-light);
        }

        .ac-page-title .container{
            max-width:1200px;
            margin:0 auto
        }

        .ac-page-title .display-6{
            font-size:clamp(2rem, 4vw, 2.5rem);
            font-weight:800;
            margin-bottom:0.5rem
        }

        .ac-page-title .small{
            font-size:0.875rem;
            color:#667085
        }

        /* --- Filter Pills --- */
        .filter-pills .btn{
            font-size:0.75rem;
            padding:0.5rem 0.875rem;
            border-radius:20px;
            margin:0 0.25rem;
            font-weight:500;
            transition:.15s ease;
            border:1px solid var(--border)
        }

        .filter-pills .btn-active,.filter-pills .btn:hover{
            background:var(--primary);
            color:#FFFFFF;
            border-color:#14243B
        }

        /* --- Event Cards --- */
        .event-card{
            background:#FFFFFF;
            border:1px solid var(--border);
            border-top:4px solid;
            border-radius:10px;
            overflow:hidden;
            transition:.2s ease
        }

        .event-card:hover{
            border-color:#E5E8ED;
            transform:translateY(-2px)
        }

        .event-card .event-badge{
            padding:0.25rem 0.5rem;
            font-size:0.65rem;
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:.05em
        }

        .event-card .event-type-badge{
            padding:0.15rem 0.4rem;
            font-size:0.6rem;
            font-weight:600;
            border-radius:4px;
            text-transform:uppercase;
            letter-spacing:.03em
        }

        .event-card .event-title{
            font-size:0.875rem;
            font-weight:600;
            margin:0.5rem 0
        }

        .event-card .event-date{
            font-size:0.75rem;
            color:#667085
        }

        .event-card .event-type{
            font-size:0.65rem;
            text-transform:uppercase;
            letter-spacing:.05em;
            color:#667085
        }

        /* --- Empty State --- */
        .empty-state{
            text-align:center;
            padding:8rem 2rem
        }

        .empty-state .fa{
            font-size:4rem;
            color:#E5E8ED;
            margin-bottom:1rem
        }

        .empty-state h3{
            font-family:'Plus Jakarta Sans';
            font-size:1.25rem;
            font-weight:700;
            color:#182230;
            margin-bottom:0.5rem
        }

        .empty-state p{
            color:#667085;
            font-size:0.875rem
        }

        /* --- Alert Banner --- */
        .alert-banner{
            background:#FFF3F3;
            border:1px solid #F8D7DA;
            border-radius:8px;
            padding:1rem 1.25rem;
            margin-bottom:1.5rem;
            font-size:0.875rem
        }

        .alert-banner .badge{
            font-size:0.75rem;
            padding:0.25rem 0.5rem
        }

        /* --- Guidelines Box --- */
        .guidelines-box{
            background:#F8FBFF;
            border:1px solid #E0E7FF;
            border-radius:10px;
            padding:1.5rem;
            margin-top:1.5rem
        }

        .guidelines-box h5{
            font-family:'Plus Jakarta Sans';
            font-size:0.875rem;
            font-weight:600;
            color:#14243B;
            margin-bottom:0.5rem
        }

        .guidelines-box p{
            font-size:0.75rem;
            color:#667085;
            line-height:1.5
        }

        /* --- Responsive --- */
        @media(max-width:1024px){
            .saas-navbar .nav-link{padding:0 0.5rem!important}
        }

        @media(max-width:768px){
            .saas-navbar{padding:0.5rem 0}
            .saas-navbar .container{padding:0 1rem}
            .ac-page-title{padding:4rem 0 1rem}
            .ac-page-title .display-6{font-size:clamp(1.5rem, 5vw, 2rem)}
            .filter-pills .btn{font-size:0.65rem;padding:0.3rem 0.5rem}
            .event-card .event-title{font-size:0.75rem}
            .event-card .event-date{font-size:0.65rem}
            .guidelines-box{padding:1rem}
        }

        @media(max-width:375px){
            .filter-pills{overflow-x:auto;padding-bottom:0.5rem}
            .filter-pills .btn{white-space:nowrap;padding:0.2rem 0.4rem;font-size:0.55rem}
        }
    </style>
    <link rel="stylesheet" href="assets/css/public-premium.css">
</head>
<body>

<!-- ========== NAVBAR ========== -->
<nav class="saas-navbar">
    <div class="container">
        <a class="brand d-flex align-items-center gap-2" href="index.php">
            <img src="assets/img/academics-mark.svg" alt="" width="40" height="40" class="rounded-3 shadow-sm">
            <div>
                <span class="fw-bold fs-5 text-dark d-block lh-1"><?php echo htmlspecialchars(APP_NAME); ?></span>
                <span class="text-muted small fw-semibold" style="font-size: 0.65rem;">Academic Schedule</span>
            </div>
        </a>

        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="index.php" class="btn btn-outline-secondary btn-sm px-3 rounded-pill"><i class="fas fa-home me-1"></i> School Home</a>
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php" class="btn btn-primary btn-sm px-3 rounded-pill"><i class="fas fa-th-large me-1"></i> My Dashboard</a>
            <?php else: ?>
                <a href="auth/login.php" class="btn btn-primary btn-sm px-3 rounded-pill"><i class="fas fa-sign-in-alt me-1"></i> Portal Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- ========== PAGE TITLE ========== -->
<section class="ac-page-title">
    <div class="container">
        <h2 class="display-6 fw-bold text-dark">
            <?php echo e($schoolName . ' — Public Academic Calendar'); ?>
        </h2>
        <p class="small">
            Public academic calendar for <?php echo e($schoolName); ?>
        </p>
    </div>
</section>

<!-- ========== EVENTS GRID ========== -->
<div class="container py-5">
    <div class="text-center mb-5">
        <!-- Filter Pills -->
        <div class="filter-pills d-flex gap-2 justify-content-center flex-wrap">
            <a href="<?php echo e($filterUrl()); ?>" class="btn btn-primary <?php echo empty($typeFilter) ? 'active' : ''; ?> rounded-pill px-3 py-2">
                All Scheduled Dates (<?php echo (int)$totalCount; ?>)
            </a>
            <a href="<?php echo e($filterUrl('Holiday')); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-sun me-1"></i> Gazetted Holidays &amp; School Off (<?php echo (int)$holidayCount; ?>)
            </a>
            <a href="<?php echo e($filterUrl('Function')); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-trophy me-1"></i> Functions &amp; Galas (<?php echo (int)$functionCount; ?>)
            </a>
            <a href="<?php echo e($filterUrl('Exam')); ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-file-alt me-1"></i> Examinations (<?php echo (int)$examCount; ?>)
            </a>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-check fa-3x text-muted mb-3 opacity-50"></i>
            <?php if (!empty($calendarError)): ?>
                <h5><?php echo e($calendarError); ?></h5>
                <p><a href="public/index.php">Browse available schools</a>.</p>
            <?php elseif (!$school): ?>
                <h5>Select a school to view its calendar</h5>
                <p><a href="public/index.php">Browse available schools</a> and open the school's calendar.</p>
            <?php else: ?>
                <h5>No events currently listed</h5>
                <p>Check back later or contact the administration office for details.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($events as $ev): 
                $today = date('Y-m-d');
                $evDate = $ev['event_date'];
                $diff = (int)round((strtotime($evDate) - strtotime($today)) / 86400);

                if ($diff === 0) {
                    $tag = '<span class="event-badge bg-danger">HAPPENING TODAY</span>';
                } elseif ($diff === 1) {
                    $tag = '<span class="event-badge bg-warning text-dark">TOMORROW</span>';
                } elseif ($diff > 1) {
                    $tag = '<span class="event-badge bg-light text-dark border">In ' . $diff . ' days</span>';
                } else {
                    $tag = '<span class="event-badge bg-secondary">Past Event</span>';
                }

                $badgeBg = match($ev['event_type']) {
                    'Holiday' => 'bg-danger',
                    'Function' => 'bg-primary',
                    'Exam' => 'bg-warning text-dark',
                    'Meeting' => 'bg-info text-dark',
                    default => 'bg-secondary'
                };
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="event-card border-top border-<?php echo $ev['is_holiday'] ? 'danger' : 'primary'; ?>">
                    <div class="event-badge" style="background:<?php echo $badgeBg; ?>;color:white">
                        <?php echo e($ev['event_type']); ?>
                    </div>
                    <h5 class="event-title"><?php echo e($ev['title']); ?></h5>
                    <div class="event-date">
                        <i class="fas fa-calendar-alt text-primary me-1"></i>
                        <strong><?php echo formatDate($ev['event_date'], 'l, F j, Y'); ?></strong>
                        <?php if (!empty($ev['end_date'])): ?>
                            <br><i class="fas fa-arrow-right text-muted me-1"></i> Ending: <?php echo formatDate($ev['end_date'], 'F j, Y'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="event-type">
                        <span class="event-type-badge" style="background:<?php echo $badgeBg; ?>;">
                            <?php echo e(ucfirst((string)($ev['event_type'] ?? ''))); ?>
                        </span>
                        <?php echo $tag; ?>
                    </div>
                    <?php if (!empty($ev['description'])): ?>
                        <p class="event-type" style="font-size:0.7rem;color:#667085;margin-top:0.25rem;">
                            <?php echo nl2br(e($ev['description'])); ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($ev['is_holiday']): ?>
                        <div class="p-2 rounded bg-danger bg-opacity-10 text-danger small fw-semibold mt-2">
                            <i class="fas fa-sun me-1"></i> <strong>School Holiday:</strong> Campus Closed
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ========== PARENT GUIDELINES BOX ========== -->
<div class="guidelines-box">
    <div class="row align-items-center g-3">
        <div class="col-md-8">
            <h5 class="fw-bold text-dark mb-1"><i class="fas fa-info-circle text-primary me-2"></i>Note for Parents &amp; Guardians</h5>
            <p class="text-muted small mb-0">Gazetted holiday notifications are synchronized with provincial government advisories. In case of unexpected weather disruptions or emergency campus closures, verified notifications will be broadcasted live on this portal.</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="auth/login.php" class="btn btn-primary btn-sm px-4 py-2 rounded-pill"><i class="fas fa-user-lock me-1"></i> Student Portal Sign In</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>

<!-- ========== SCRIPTS ========== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Filter pill active state
        document.querySelectorAll('.filter-pills .btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-pills .btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Mobile nav close on link click
        const navLinks = document.querySelectorAll('.saas-navbar .nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                const navbarToggler = document.querySelector('.saas-navbar .navbar-toggler');
                const collapseElement = document.querySelector('#learnifyNavMain');
                if (collapseElement && collapseElement.classList.contains('show')) {
                    collapseElement.classList.remove('show');
                }
            });
        });
    });
</script>
</body>
</html>