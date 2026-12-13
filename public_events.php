<?php
/**
 * Public School Calendar & Events Portal
 *
 * Tenant safety: this page resolves exactly one school and scopes every query
 * to that school's id. With no ?code= / ?school= / subdomain context it sends
 * the visitor to the school directory instead of showing everyone's events.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tenant.php';
require_once __DIR__ . '/includes/saas.php';
startSecureSession();
require_once __DIR__ . '/config/db.php';

$code = strtoupper(trim($_GET['code'] ?? ($_GET['school'] ?? '')));
$contextSchool = saas_bootstrap_school_context($pdo);
$school = $code !== '' ? school_by_code($pdo, $code, false) : $contextSchool;

if (!$school) {
    // No tenant context: never fall back to an unscoped (cross-school) query.
    http_response_code(200);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Public Academic Calendar</title></head><body style="font-family:system-ui;background:#F6F7F9">'
        . '<div style="max-width:720px;margin:10vh auto;background:#fff;border-radius:16px;padding:48px;text-align:center;box-shadow:0 10px 30px rgba(15,23,42,.08)">'
        . '<h2 style="margin:0 0 8px">Choose a school</h2>'
        . '<p style="color:#667085;margin:0 0 24px">Public academic calendars are published per school. Select a school to view its schedule.</p>'
        . '<a href="public/index.php" style="display:inline-block;background:#14243B;color:#fff;text-decoration:none;padding:10px 22px;border-radius:999px;font-weight:600">Open school directory</a>'
        . '</div></body></html>';
    exit;
}

$accessState = saas_school_access_state($school);
if (!$accessState['allowed']) {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><title>School calendar unavailable</title>'
        . '<div style="font-family:system-ui;padding:60px;text-align:center;max-width:560px;margin:0 auto">'
        . '<h2>School calendar unavailable</h2><p style="color:#64748b">'
        . e(saas_access_message($accessState['reason']))
        . '</p><a href="public/index.php">Back to school directory</a></div>';
    exit;
}

$schoolId = (int)$school['id'];
$typeFilter = trim($_GET['type'] ?? '');

$where = ["school_id = ?", "status != 'Cancelled'"];
$params = [$schoolId];
if ($typeFilter !== '') {
    if ($typeFilter === 'Holiday') {
        $where[] = 'is_holiday = 1';
    } else {
        $where[] = 'event_type = ?';
        $params[] = $typeFilter;
    }
}

$stmt = $pdo->prepare('SELECT * FROM school_events WHERE ' . implode(' AND ', $where) . ' ORDER BY event_date ASC');
$stmt->execute($params);
$events = $stmt->fetchAll();

// Counts (always scoped to this school)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM school_events WHERE school_id = ? AND status != 'Cancelled'");
$countStmt->execute([$schoolId]);
$totalCount = $countStmt->fetchColumn();

$holidayStmt = $pdo->prepare("SELECT COUNT(*) FROM school_events WHERE school_id = ? AND is_holiday = 1 AND status != 'Cancelled'");
$holidayStmt->execute([$schoolId]);
$holidayCount = $holidayStmt->fetchColumn();

$functionStmt = $pdo->prepare("SELECT COUNT(*) FROM school_events WHERE school_id = ? AND event_type = 'Function' AND status != 'Cancelled'");
$functionStmt->execute([$schoolId]);
$functionCount = $functionStmt->fetchColumn();

$examStmt = $pdo->prepare("SELECT COUNT(*) FROM school_events WHERE school_id = ? AND event_type = 'Exam' AND status != 'Cancelled'");
$examStmt->execute([$schoolId]);
$examCount = $examStmt->fetchColumn();

// Preserve the school code across filter links
$filterBase = 'public_events.php?code=' . urlencode($school['school_code']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo htmlspecialchars($school['school_name'] . ' — Public Academic Calendar'); ?></title>
    <meta name="description" content="Public academic calendar for <?php echo htmlspecialchars($school['school_name']); ?> — scheduled events, examinations and gazetted holidays">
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
            <?php echo htmlspecialchars($school['school_name'] . ' — Public Academic Calendar'); ?>
        </h2>
        <p class="small">
            Public academic calendar for <?php echo htmlspecialchars($school['school_name']); ?>
        </p>
    </div>
</section>

<!-- ========== EVENTS GRID ========== -->
<div class="container py-5">
    <div class="text-center mb-5">
        <!-- Filter Pills -->
        <div class="filter-pills d-flex gap-2 justify-content-center flex-wrap">
            <a href="<?php echo $filterBase; ?>" class="btn btn-primary <?php echo empty($typeFilter) ? 'active' : ''; ?> rounded-pill px-3 py-2">
                All Scheduled Dates (<?php echo (int)$totalCount; ?>)
            </a>
            <a href="<?php echo $filterBase; ?>&type=Holiday" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-sun me-1"></i> Gazetted Holidays &amp; School Off (<?php echo (int)$holidayCount; ?>)
            </a>
            <a href="<?php echo $filterBase; ?>&type=Function" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-trophy me-1"></i> Functions &amp; Galas (<?php echo (int)$functionCount; ?>)
            </a>
            <a href="<?php echo $filterBase; ?>&type=Exam" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2">
                <i class="fas fa-file-alt me-1"></i> Examinations (<?php echo (int)$examCount; ?>)
            </a>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-check fa-3x text-muted mb-3 opacity-50"></i>
            <h5>No events currently listed</h5>
            <p>Check back later or contact administration office for details.</p>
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
                        <?php echo htmlspecialchars($ev['event_type']); ?>
                    </div>
                    <h5 class="event-title"><?php echo htmlspecialchars($ev['title']); ?></h5>
                    <div class="event-date">
                        <i class="fas fa-calendar-alt text-primary me-1"></i>
                        <strong><?php echo formatDate($ev['event_date'], 'l, F j, Y'); ?></strong>
                        <?php if (!empty($ev['end_date'])): ?>
                            <br><i class="fas fa-arrow-right text-muted me-1"></i> Ending: <?php echo formatDate($ev['end_date'], 'F j, Y'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="event-type">
                        <span class="event-type-badge" style="background:<?php echo $badgeBg; ?>;">
                            <?php echo htmlspecialchars(ucfirst($ev['event_type'])); ?>
                        </span>
                        <?php echo $tag; ?>
                    </div>
                    <?php if (!empty($ev['description'])): ?>
                        <p class="event-type" style="font-size:0.7rem;color:#667085;margin-top:0.25rem;">
                            <?php echo nl2br(htmlspecialchars($ev['description'])); ?>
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