<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Schools Directory — Academics</title>
    <meta name="description" content="Academics — modern school management platform for admissions, academics, attendance, fees and parent communication. Find and connect with schools on one secure platform.">
    <link rel="icon" type="image/svg+xml" href="assets/img/academics-mark.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --nav-bg: #ffffff;
            --primary: #14243B;
            --primary-blue: #315EAA;
            --accent-teal: #168F8A;
            --bg-light: #F6F7F9;
            --white: #FFFFFF;
            --text-main: #182230;
            --text-secondary: #667085;
            --border: #E5E8ED;
            --success-bg: #D1E7DD;
            --success-text: #0F5132;
            --info-bg: #D6E4F0;
            --info-text: #0C5460;
        }

        *{margin:0;padding:0;box-sizing:border-box}
        html{font-size:16px}
        @media(max-width:768px){html{font-size:15px}}

        body{
            font-family:'Inter',system-ui,sans-serif;
            background:#F6F7F9;
            color:#182230;
            line-height:1.6
        }

        h1,h2,h3,.brand, .ac-section-title{font-family:'Plus Jakarta Sans';letter-spacing:-.02em}
        p{margin-bottom:1.2rem}

        a{color:inherit;text-decoration:none}
        a:hover{color:var(--primary-blue)}

        img{max-width:100%;height:auto}

        /* --- Header --- */
        .ac-navbar{
            background:var(--nav-bg);
            border-bottom:1px solid var(--border);
            padding:1rem 0;
            position:fixed;
            width:100%;
            top:0;
            z-index:1000;
        }

        .ac-navbar .container{
            max-width:1200px;
            margin:0 auto;
            display:flex;
            align-items:center;
            justify-content:space-between
        }

        .ac-navbar .learnify-brand{
            display:flex;
            align-items:center;
            gap:0.5rem
        }

        .ac-navbar .learnify-brand-mark{
            width:32px;
            height:32px
        }

        .ac-navbar .learnify-brand-text{
            font-weight:800;
            font-size:1.5rem;
            letter-spacing:-.03em
        }

        .ac-navbar .navbar-nav .nav-link{
            font-size:0.875rem;
            font-weight:500;
            color:#667085;
            transition:.2s ease;
            padding:0.5rem 0.75rem!important
        }

        .ac-navbar .navbar-nav .nav-link:hover{
            color:#14243B
        }

        .ac-navbar .navbar-nav .nav-link.active{
            color:#14243B;
            position:relative
        }

        .ac-navbar .navbar-nav .nav-link.active::after{
            content:'';
            position:absolute;
            bottom:-2px;
            left:0;
            width:100%;
            height:2px;
            background:#14243B
        }

        .ac-navbar .dropdown .dropdown-menu{
            border:1px solid var(--border);
            border-radius:8px;
            padding:0.5rem 0
        }

        .ac-navbar .dropdown .dropdown-item{
            font-size:0.8125rem;
            padding:0.4rem 1rem;
            transition:.15s ease
        }

        .ac-navbar .dropdown .dropdown-item:hover{
            background:#F1F3F5;
            color:#14243B
        }

        .ac-navbar .btn{
            font-size:0.8125rem;
            font-weight:500;
            padding:0.5rem 1rem;
            border-radius:6px;
            transition:.2s ease
        }

        /* --- Hero Section --- */
        .ac-hero{
            padding:140px 0 80px;
            background:var(--bg-light);
            margin-top:60px; /* account for fixed header */
        }

        .ac-hero .container{
            max-width:1200px;
            margin:0 auto;
            padding:0 2rem
        }

        .ac-hero .ac-section-title{
            font-size:clamp(2.25rem, 4vw, 3.5rem);
            font-weight:800;
            margin-bottom:1rem;
            line-height:1.2
        }

        .ac-hero .ac-subtitle{
            font-size:1.125rem;
            color:#667085;
            max-width:600px;
            margin-bottom:2rem;
            line-height:1.6
        }

        .ac-hero .ac-cta-primary{
            display:inline-block;
            font-family:'Plus Jakarta Sans';
            font-size:0.9375rem;
            font-weight:700;
            letter-spacing:-.01em;
            text-transform:uppercase;
            padding:0.875rem 1.75rem;
            background:#14243B;
            color:#FFFFFF;
            border-radius:6px;
            margin-right:1rem;
            transition:.2s ease
        }

        .ac-hero .ac-cta-primary:hover{
            background:#1D3557;
            color:#FFFFFF
        }

        .ac-hero .ac-cta-secondary{
            display:inline-block;
            font-size:0.9375rem;
            color:#14243B;
            border:1px solid #14243B;
            border-radius:6px;
            padding:0.875rem 1.75rem;
            font-weight:500;
            transition:.2s ease
        }

        .ac-hero .ac-cta-secondary:hover{
            background:#F1F3F5;
            color:#14243B
        }

        /* --- School Showcase --- */
        .ac-showcase{
            padding:60px 0;
        }

        .ac-showcase .ac-section-title{
            font-size:clamp(1.75rem, 3vw, 2rem);
            font-weight:700;
            margin-bottom:3rem;
        }

        .ac-school-card{
            background:#FFFFFF;
            border:1px solid var(--border);
            border-radius:10px;
            padding:1.5rem;
            transition:.2s ease;
            height:100%;
            display:flex;
            flex-direction:column;
        }

        .ac-school-card:hover{
            border-color:#E5E8ED;
            transform:translateY(-4px)
        }

        .ac-school-card .ac-school-header{
            display:flex;
            align-items:center;
            gap:0.75rem;
            margin-bottom:0.75rem
        }

        .ac-school-card .ac-school-avatar{
            width:48px;
            height:48px;
            border-radius:8px;
            display:grid;
            place-items:center;
            font-weight:700;
            font-size:0.8125rem;
            color:#FFFFFF;
            flex-shrink:0
        }

        .ac-school-card .ac-school-info h3{
            font-size:1rem;
            font-weight:700;
            margin-bottom0.25rem
        }

        .ac-school-card .ac-school-info span{
            font-size:0.75rem;
            color:#667085;
            letter-spacing:.05em;
            text-transform:uppercase
        }

        .ac-school-card .ac-school-desc{
            color:#667085;
            font-size:0.8125rem;
            line-height:1.5;
            flex:1
        }

        .ac-school-card .ac-school-actions{
            margin-top:0.75rem;
            display:flex;
            gap:0.5rem;
            align-items:center
        }

        .ac-school-card .ac-school-visit{
            flex:1;
            font-size:0.75rem;
            font-weight:600;
            letter-spacing:.05em;
            text-transform:uppercase;
            padding:0.5rem 0.75rem;
            background:#F1F3F5;
            color:#14243B;
            border-radius:6px;
            text-align:center;
            transition:.2s ease
        }

        .ac-school-card .ac-school-visit:hover{
            background:#E5E8ED;
            color:#14243B
        }

        .ac-school-card .ac-school-stats{
            margin-top:auto;
            display:flex;
            gap:1rem;
            font-size:0.75rem;
            color:#667085
        }

        .ac-school-card .ac-school-stat{
            display:flex;
            align-items:center;
            gap:0.35rem
        }

        /* --- Features Grid --- */
        .ac-features{
            padding:60px 0;
        }

        .ac-features .ac-section-title{
            font-size:clamp(1.75rem, 3vw, 2rem);
            font-weight:700;
            margin-bottom:3rem;
        }

        .ac-feature-item{
            padding:1.5rem;
            background:#FFFFFF;
            border:1px solid var(--border);
            border-radius:10px;
            transition:.2s ease;
            margin-bottom:1rem
        }

        .ac-feature-item:hover{
            border-color:#E5E8ED;
            transform:translateY(-2px)
        }

        .ac-feature-item .ac-feature-icon{
            width:40px;
            height:40px;
            background:#F1F3F5;
            border-radius:8px;
            display:grid;
            place-items:center;
            margin-bottom:0.75rem;
            font-size:1.25rem
        }

        .ac-feature-item .ac-feature-title{
            font-family:'Plus Jakarta Sans';
            font-size:0.9375rem;
            font-weight:600;
            margin-bottom:0.25rem
        }

        .ac-feature-item .ac-feature-desc{
            font-size:0.75rem;
            color:#667085;
            line-height:1.5
        }

        /* --- CTA Section --- */
        .ac-cta{
            background:#14243B;
            color:#FFFFFF;
            padding:80px 0;
            margin:40px 0
        }

        .ac-cta .container{
            max-width:1200px;
            margin:0 auto
        }

        .ac-cta .ac-section-title{
            font-size:clamp(2rem, 4vw, 2.75rem);
            font-weight:800;
            margin-bottom:1rem
        }

        .ac-cta p{
            color:rgba(255,255,255,0.8);
            font-size:1.0625rem;
            max-width:550px;
            margin-bottom:2rem
        }

        .ac-cta .ac-cta-primary{
            display:inline-block;
            font-family:'Plus Jakarta Sans';
            font-size:0.9375rem;
            font-weight:700;
            letter-spacing:-.01em;
            text-transform:uppercase;
            padding:0.875rem 1.75rem;
            background:#FFFFFF;
            color:#14243B;
            border-radius:6px;
            margin-right:1rem;
            transition:.2s ease
        }

        .ac-cta .ac-cta-primary:hover{
            background:#F1F3F5;
            color:#14243B
        }

        /* --- Responsive --- */
        @media(max-width:1024px){
            .ac-hero{padding:100px 0 60px}
            .ac-hero .ac-subtitle{font-size:1rem}
            .ac-school-card{padding:1.25rem}
        }

        @media(max-width:768px){
            .ac-hero{padding:80px 0 40px}
            .ac-hero .ac-section-title{font-size:clamp(1.875rem, 5vw, 2.25rem)}
            .ac-hero .ac-subtitle{font-size:0.9375rem;max-width:100%}
            .ac-hero .ac-cta-primary,.ac-hero .ac-cta-secondary{font-size:0.8125rem;padding:0.75rem 1.25rem}
            .ac-showcase .ac-section-title{font-size:1.5rem;margin-bottom:2rem}
            .ac-school-card{padding:1rem}
            .ac-feature-item{padding:1rem}
            .ac-feature-item .ac-feature-icon{width:32px;height:32px;margin-bottom:0.5rem;font-size:1rem}
        }

        @media(max-width:375px){
            .ac-hero .ac-section-title{font-size:clamp(1.5rem, 6vw, 1.875rem)}
            .ac-hero .ac-cta-primary,.ac-hero .ac-cta-secondary{font-size:0.75rem;padding:0.6rem 1rem}
        }
    </style>
</head>
<body>

<!-- ========== NAVIGATION ========== -->
<nav class="ac-navbar">
    <div class="container">
        <a class="learnify-brand d-flex align-items-center gap-2" href="index.php">
            <img class="learnify-brand-mark" src="assets/img/academics-mark.svg" alt="" width="38" height="38">
            <span class="learnify-brand-text">Academics</span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#learnifyNavMain" aria-controls="learnifyNavMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="learnifyNavMain">
            <ul class="navbar-nav mx-auto mb-0 mb-lg-0 fw-normal">
                <li class="nav-item"><a class="nav-link px-3" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="#pricing">Pricing</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="public/index.php">Schools</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="public_events.php">Events</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="auth/login.php">Login</a></li>
            </ul>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if (isLoggedIn()): ?>
                <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold" style="border-color: #cbd5e1; font-size: 0.9rem;">
                    <i class="fas fa-th-large me-1"></i> Dashboard
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold" style="border-color: #cbd5e1; font-size: 0.9rem;">
                    <i class="fas fa-calendar-check me-1"></i> Start Free Month
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- ========== HERO SECTION ========== -->
<section class="ac-hero">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6">
                <h1 class="ac-hero-ac-section-title">Run Your School With Clarity.</h1>
                <p class="ac-hero-ac-subtitle">Bring admissions, academics, attendance, fees, staff, and parent communication together in one connected school management platform. Trusted by schools worldwide.</p>
                <div>
                    <a href="register.php" class="ac-cta-primary">Start Your Free Month</a>
                    <a href="public/index.php#features" class="ac-cta-secondary">Explore the Platform</a>
                </div>
            </div>
            <div class="col-lg-6">
                <!-- Product preview using actual data structure -->
                <div class="ac-hero-preview">
                    <div class="ac-hero-preview-frame">
                        <div class="ac-hero-preview-header">
                            <div class="ac-hero-preview-title">Academics Dashboard</div>
                            <div class="ac-hero-preview-tabs">
                                <span class="ac-hero-preview-tab active">Dashboard</span>
                                <span class="ac-hero-preview-tab">Students</span>
                                <span class="ac-hero-preview-tab">Attendance</span>
                            </div>
                        </div>
                        <div class="ac-hero-preview-content">
                            <div class="ac-hero-widget">
                                <div class="ac-hero-widget-header">
                                    <span class="ac-hero-widget-label">Total Students</span>
                                    <span class="ac-hero-widget-value">2,438</span>
                                </div>
                            </div>
                            <div class="ac-hero-widget">
                                <div class="ac-hero-widget-header">
                                    <span class="ac-hero-widget-label">Active Courses</span>
                                    <span class="ac-hero-widget-value">342</span>
                                </div>
                            </div>
                            <div class="ac-hero-widget">
                                <div class="ac-hero-widget-header">
                                    <span class="ac-hero-widget-label">This Week</span>
                                    <span class="ac-hero-widget-value">1,245</span>
                                </div>
                            </div>
                        </div>
                        <div class="ac-hero-preview-footer">
                            <small>Real-time data · School-wide visibility · Secure & private</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========== SCHOOL SHOWCASE ========== -->
<section class="ac-showcase">
    <div class="container">
        <h2 class="ac-section-title">Schools Currently Using Academics</h2>
        <p class="text-muted mb-4">Connect with schools similar to yours. Every school has its own secure portal, academic workspace, and communication tools.</p>
        <div class="row g-4 g-lg-5">
            <!-- School cards will be populated by PHP -->
            <?php
            require_once __DIR__ . '/../includes/functions.php';
            require_once __DIR__ . '/../includes/tenant.php';
            startSecureSession();
            require_once __DIR__ . '/../config/db.php';

            $q = trim($_GET['q'] ?? '');
            $sql = "SELECT s.*,
                    (SELECT COUNT(*) FROM students st WHERE st.school_id = s.id AND st.status='Active') AS student_count,
                    (SELECT COUNT(*) FROM users u WHERE u.school_id = s.id AND u.role='teacher' AND u.is_active=1) AS teacher_count
                    FROM schools s
                    WHERE s.is_active = 1
                      AND (s.status IS NULL OR s.status <> 'suspended')
                      AND (s.status <> 'trial' OR s.trial_ends_at IS NULL OR s.trial_ends_at >= NOW())";
            $params = [];
            if ($q !== '') {
                $sql .= " AND (s.school_name LIKE ? OR s.school_code LIKE ? OR s.school_address LIKE ?)";
                $like = '%' . $q . '%';
                $params = [$like, $like, $like];
            }
            $sql .= " ORDER BY s.school_name";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $schools = $stmt->fetchAll();
            ?>

            <?php if (!empty($schools)): ?>
            <?php foreach ($schools as $s): ?>
            <div class="col-md-6 col-lg-4">
                <div class="ac-school-card">
                    <div class="ac-school-header">
                        <div class="ac-school-avatar" style="background:linear-gradient(135deg, #315EAA, #168F8A);">
                            <?php echo strtoupper(substr(preg_replace('/[^A-Za-z]/','',$s['school_name']),0,2)); ?>
                        </div>
                        <div>
                            <h3><?php echo htmlspecialchars($s['school_name']); ?></h3>
                            <span class="code"><?php echo htmlspecialchars($s['school_code']); ?></span>
                        </div>
                    </div>
                    <p class="ac-school-desc"><?php echo htmlspecialchars($s['motto'] ?: 'A proud member of the Academics network.'); ?></p>
                    <div class="ac-school-actions">
                        <a class="ac-school-visit" href="school.php?code=<?php echo urlencode($s['school_code']); ?>">Visit School</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php if (empty($schools)): ?>
            <div class="col-12">
                <div class="ac-school-card text-center py-5">
                    <h4>No schools found</h4>
                    <p>Try a different search term below.</p>
                    <div class="ac-school-stats mt-3">
                        <form method="get" action="index.php" class="mb-0">
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search by school name or code..." style="border-radius: 6px; border: 1px solid var(--border);">
                            <button type="submit" class="btn btn-sm btn-primary mt-2">Search</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ========== FEATURES SECTION ========== -->
<section class="ac-features" id="features">
    <div class="container">
        <h2 class="ac-section-title">Platform Features</h2>
        <div class="row g-4 g-lg-5">
            <!-- Academic Operations -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-graduation-cap"></i></div>
                    <h4 class="ac-feature-title">Academic Operations</h4>
                    <p class="ac-feature-desc">Manage courses, subjects, timetables, and academic records across all grade levels.</p>
                </div>
            </div>

            <!-- School Administration -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-users-cog"></i></div>
                    <h4 class="ac-feature-title">School Administration</h4>
                    <p class="ac-feature-desc">Student records, admissions, teacher and staff management, and multi-school oversight.</p>
                </div>
            </div>

            <!-- Daily Operations -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-check-circle"></i></div>
                    <h4 class="ac-feature-title">Daily Operations</h4>
                    <p class="ac-feature-desc">Attendance tracking, task management, announcements, and parent communication tools.</p>
                </div>
            </div>

            <!-- Finance and Reporting -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-chart-bar"></i></div>
                    <h4 class="ac-feature-title">Finance &amp; Reporting</h4>
                    <p class="ac-feature-desc">Fee management, financial records, reports, and administrative insights with offline payment support.</p>
                </div>
            </div>

            <!-- Parent Communication -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-envelope"></i></div>
                    <h4 class="ac-feature-title">Parent Communication</h4>
                    <p class="ac-feature-desc">Secure messaging, notification system, and parent portal access for real-time updates.</p>
                </div>
            </div>

            <!-- Scheduling -->
            <div class="col-12 col-md-6 col-lg-4">
                <div class="ac-feature-item">
                    <div class="ac-feature-icon"><i class="fas fa-calendar-week"></i></div>
                    <h4 class="ac-feature-title">Scheduling</h4>
                    <p class="ac-feature-desc">Timetable management, exam scheduling, and event calendar integration.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========== CTA SECTION ========== -->
<section class="ac-cta">
    <div class="container">
        <h2>Ready to Transform Your School?</h2>
        <p>Join hundreds of schools already using Academics to streamline operations, improve communication, and focus on what matters most — student success.</p>
        <a href="register.php" class="ac-cta-primary">Start Your Free Month</a>
    </div>
</section>

<footer class="ac-footer" style="margin-top:40px;">
    <!-- Simplified footer for homepage -->
    <div class="container" style="max-width:1200px;margin:0 auto;padding:3rem 2rem 2rem;background:#FFFFFF">
        <div class="row g-4 g-lg-5" style="border-top:1px solid #E5E8ED;padding-top:3rem">
            <div class="col-lg-4">
                <a href="index.php" class="ac-footer-brand" style="margin-bottom:1rem;">
                    <img src="assets/img/academics-mark.svg" alt="" width="46" height="46">
                    <span>Academics</span>
                </a>
                <p class="ac-footer-about" style="color:#667085;font-size:0.875rem;line-height:1.6;">
                    The all-in-one school platform for admissions, attendance, courses, tasks and parent communication &mdash; built to keep every classroom in sync.
                </p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 style="font-size:0.8125rem;font-weight:600;margin-bottom:1rem;">Platform</h6>
                <ul class="ac-footer-links" style="font-size:0.75rem;color:#667085;line-height:1.8;">
                    <li><a href="index.php#features" style="color:#667085;text-decoration:none;">Features</a></li>
                    <li><a href="index.php#pricing" style="color:#667085;text-decoration:none;">Pricing</a></li>
                    <li><a href="public/index.php" style="color:#667085;text-decoration:none;">Schools</a></li>
                    <li><a href="public_events.php" style="color:#667085;text-decoration:none;">Events</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 style="font-size:0.8125rem;font-weight:600;margin-bottom:1rem;">Get started</h6>
                <ul class="ac-footer-links" style="font-size:0.75rem;color:#667085;line-height:1.8;">
                    <li><a href="register.php" style="color:#667085;text-decoration:none;">Start free month</a></li>
                    <li><a href="auth/login.php" style="color:#667085;text-decoration:none;">Sign in</a></li>
                    <li><a href="contact.php" style="color:#667085;text-decoration:none;">Contact us</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <p style="font-size:0.75rem;color:#667085;line-height:1.6;">
                    &copy; <?php echo date('Y'); ?> Academics. Built for modern schools.
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- ========== FOOTER SCRIPTS ========== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Mobile nav toggle
    document.addEventListener('DOMContentLoaded', function() {
        const navToggler = document.querySelector('.navbar-toggler');
        const navCollapse = document.querySelector('#learnifyNavMain');

        if (navToggler && navCollapse) {
            navToggler.addEventListener('click', function() {
                navCollapse.classList.toggle('show');
            });
        }

        // Close mobile nav on link click
        document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (navCollapse.classList.contains('show')) {
                    navCollapse.classList.remove('show');
                }
            });
        });
    });
</script>
</body>
</html>