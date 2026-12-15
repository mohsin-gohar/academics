<?php
/**
 * Public Contact Page
 * Renders the contact form and the feedback returned by contact_process.php.
 */
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

$success = (($_GET['contact_success'] ?? '') === '1');
$error = isset($_GET['contact_error']) ? (string)$_GET['contact_error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Contact Us — Academics</title>
    <meta name="description" content="Contact Academics support — questions about onboarding, data isolation, or bringing your school onto the platform">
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
            --success: #198754;
            --info-bg: #D6E4F0;
            --info-text: #0C5460;
        }

        *{margin:0;padding:0;box-sizing:border-box}
        html{font-size:16px}
        @media(max-width:768px){html{font-size:15px}}

        body{
            font-family:'Inter',system-ui,sans-serif;
            background:#F6F7F9;
            color:#182230
        }

        h1,h2,h3,.fs-1,.fs-2,.fs-3,.fs-4,.fw-bold{font-family:'Plus Jakarta Sans';letter-spacing:-.02em}
        p{margin-bottom:1.2rem}

        a{color:inherit;text-decoration:none}
        a:hover{color:var(--primary-blue)}

        img{max-width:100%;height:auto}

        /* --- Page Layout --- */
        .learnify-public-page{
            max-width:1200px;
            margin:0 auto;
            padding:0 2rem
        }

        /* --- Nav --- */
        .public-nav{
            padding:1.5rem 0;
            border-bottom:1px solid var(--border);
            margin-bottom:2rem
        }

        .public-nav .nav-link{
            font-size:0.8125rem;
            font-weight:500;
            color:#667085;
            padding:0 0.5rem;
            border-radius:4px;
            transition:.15s ease
        }

        .public-nav .nav-link.active{
            color:#14243B;
            background:rgba(20,36,59,0.05)
        }

        .public-nav .nav-link:hover{
            color:#14243B
        }

        /* --- Contact Section --- */
        .es-contact-section{
            background:var(--bg-light);
            margin-top:4rem
        }

        .es-contact-section .container{
            max-width:1200px
        }

        .es-eyebrow{
            display:inline-block;
            font-size:0.75rem;
            text-transform:uppercase;
            letter-spacing:.1em;
            color:#14243B;
            margin-bottom:0.5rem
        }

        .es-contact-card{
            background:#FFFFFF;
            border:1px solid var(--border);
            border-radius:10px;
            padding:2rem
        }

        .es-contact-card h1{
            font-family:'Plus Jakarta Sans';
            font-size:clamp(1.75rem, 4vw, 2.2rem);
            font-weight:700;
            margin-bottom:0.5rem
        }

        .es-contact-card p{
            color:#667085;
            font-size:0.9375rem;
            line-height:1.6;
            margin-bottom:1.5rem
        }

        .es-contact-card small{
            font-size:0.75rem;
            color:#667085
        }

        .alert-success{
            background:#D1E7DD;
            border:1px solid #198754;
            border-radius:6px;
            padding:0.875rem 1.25rem;
            color:#0F5132;
            margin-bottom:1rem
        }

        .alert-danger{
            background:#F8D7DA;
            border:1px solid #DC3545;
            border-radius:6px;
            padding:0.875rem 1.25rem;
            color:#721C24;
            margin-bottom:1rem
        }

        /* --- Contact Card Layout --- */
        .es-contact-info{
            padding:0 2rem 2rem
        }

        .es-contact-info .es-eyebrow{
            display:block;
            margin-bottom:0.5rem
        }

        .es-contact-info h1{
            margin-bottom:0.25rem
        }

        .es-contact-info p{
            margin-bottom:1rem
        }

        .es-contact-details{
            margin-top:1.5rem
        }

        .es-contact-detail{
            display:flex;
            align-items:center;
            gap:0.75rem;
            margin-bottom:0.75rem;
            font-size:0.875rem
        }

        .es-contact-detail .es-contact-icon{
            width:24px;
            height:24px;
            background:#F1F3F5;
            border-radius:50%;
            display:grid;
            place-items:center;
            flex-shrink:0
        }

        .es-contact-detail span{
            flex:1
        }

        .es-contact-detail .fw-semibold{
            color:#14243B
        }

        .es-contact-detail .text-muted{
            color:#667085
        }

        /* --- Form --- */
        .es-form .form-label{
            font-size:0.8125rem;
            font-weight:500;
            color:#14243B;
            margin-bottom:0.25rem
        }

        .es-form .form-control{
            border:1px solid var(--border);
            border-radius:6px;
            padding:0.625rem 0.875rem;
            font-size:0.875rem;
            transition:.15s ease
        }

        .es-form .form-control:focus{
            border-color:#14243B;
            box-shadow:0 0 0 0.2rem rgba(20,36,59,.08)
        }

        .es-form .form-control:disabled,.es-form .form-control[readonly]{
            background:#F1F3F5
        }

        .es-form .form-text{
            font-size:0.75rem;
            color:#667085
        }

        .es-form .btn{
            font-family:'Plus Jakarta Sans';
            font-size:0.875rem;
            font-weight:600;
            letter-spacing:-.01em;
            text-transform:uppercase;
            padding:0.75rem 1.5rem;
            border-radius:6px;
            width:100%;
            transition:.15s ease
        }

        .es-form .btn-primary{
            background:#14243B;
            color:#FFFFFF
        }

        .es-form .btn-primary:hover{
            background:#1D3557
        }

        .es-form .btn-secondary{
            background:#FFFFFF;
            color:#14243B;
            border:1px solid #14243B
        }

        .es-form .btn-secondary:hover{
            background:#F1F3F5
        }

        /* --- Success/Error States --- */
        .contact-success{
            background:#D1E7DD;
            border:1px solid #198754;
            border-radius:6px;
            padding:0.875rem 1.25rem;
            color:#0F5132;
            margin-bottom:1rem;
            display:none
        }

        .contact-error{
            background:#F8D7DA;
            border:1px solid #DC3545;
            border-radius:6px;
            padding:0.875rem 1.25rem;
            color:#721C24;
            margin-bottom:1rem;
            display:none
        }

        /* --- Responsive --- */
        @media(max-width:768px){
            .es-contact-section{margin-top:2rem}
            .es-contact-card{padding:1.5rem}
            .es-form .btn{font-size:0.75rem;padding:0.6rem}
        }
    </style>
    <link rel="stylesheet" href="assets/css/public-premium.css">
</head>
<body>

<!-- ========== NAVIGATION ========== -->
<nav class="public-nav">
    <div class="container">
        <a class="learnify-brand d-flex align-items-center gap-2" href="index.php">
            <img src="assets/img/academics-mark.svg" alt="" width="30" height="30">
            <span class="fw-bold" style="font-weight: 800; font-size: 1.5rem; letter-spacing: -0.04em;">Academics</span>
        </a>

        <div class="d-flex gap-3 flex-wrap justify-content-end">
            <a class="nav-link" href="index.php">Home</a>
            <a class="nav-link active" href="contact.php">Contact</a>
            <a class="nav-link" href="public/index.php">Schools</a>
            <a class="nav-link" href="public_events.php">Events</a>
            <a class="nav-link" href="auth/login.php">Login</a>
        </div>
    </div>
</nav>

<!-- ========== CONTACT SECTION ========== -->
<section class="es-contact-section">
    <div class="learnify-public-page">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="es-eyebrow">Contact us</span>
                <h1 class="fw-bold mb-3" style="font-size: clamp(2rem, 4vw, 2.8rem); letter-spacing: -0.03em; color: var(--text-main);">We'd love to hear from you</h1>
                <p class="text-muted mb-4" style="line-height: 1.8;">Questions about onboarding, data isolation or bringing your school onto Academics? Send us a message and the team will get back to you.</p>

                <div class="d-flex flex-column gap-3" style="margin-top:1rem">
                    <div class="d-flex align-items-center gap-3">
                        <span class="es-contact-icon"><i class="fas fa-envelope"></i></span>
                        <div><div class="fw-semibold">Email</div><div class="text-muted small"><?php echo e(defined('APP_SUPPORT_EMAIL') ? APP_SUPPORT_EMAIL : 'support@academics.app'); ?></div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="es-contact-icon"><i class="fas fa-clock"></i></span>
                        <div><div class="fw-semibold">Support hours</div><div class="text-muted small">Monday–Friday, 9:00–18:00 PKT</div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="es-contact-icon"><i class="fas fa-rocket"></i></span>
                        <div><div class="fw-semibold">Ready to start?</div><div class="text-muted small"><a href="register.php" class="text-decoration-none">Start your free month</a></div></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="es-contact-card" id="contact-form">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Thanks! Your message has been sent. We will reply soon.</div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo e($error); ?></div>
                    <?php endif; ?>

                    <form action="contact_process.php" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <input type="hidden" name="redirect" value="contact">
                        <div style="position:absolute;left:-9999px;" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Your name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required maxlength="100" placeholder="Your name" aria-label="Your name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required maxlength="150" placeholder="you@example.com" aria-label="Email address">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subject</label>
                                <input type="text" name="subject" class="form-control" maxlength="150" placeholder="How can we help?" aria-label="Subject">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message <span class="text-danger">*</span></label>
                                <textarea name="message" class="form-control" rows="6" required minlength="10" maxlength="5000" placeholder="Tell us a little about your school..." aria-label="Message"></textarea>
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill"><i class="fas fa-paper-plane me-2"></i>Send message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ========== FOOTER ========== -->
<?php require __DIR__ . '/includes/footer.php'; ?>

<!-- ========== SCRIPTS ========== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form submission feedback
        const contactForm = document.getElementById('contact-form');
        const successAlert = contactForm.querySelector('.alert-success');
        const errorAlert = contactForm.querySelector('.alert-danger');

        // Show success/error from URL params
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('contact_success') === '1') {
            successAlert.style.display = 'block';
        }
        if (urlParams.get('contact_error')) {
            errorAlert.style.display = 'block';
        }

        // Mobile nav toggle
        const menuBtn = document.querySelector('.public-nav .d-flex');
        if (menuBtn) {
            const toggler = document.querySelector('.navbar-toggler');
            const collapse = document.querySelector('#learnifyNavMain');
            if (toggler && collapse) {
                toggler.addEventListener('click', () => {
                    collapse.classList.toggle('show');
                });
            }
        }

        // Focus state for form controls
        const formControls = document.querySelectorAll('.form-control, .form-select');
        formControls.forEach(input => {
            input.addEventListener('focus', () => {
                input.style.borderColor = '#14243B';
                input.style.boxShadow = '0 0 0 0.2rem rgba(20,36,59,.08)';
            });
            input.addEventListener('blur', () => {
                input.style.borderColor = '#E5E8ED';
                input.style.boxShadow = 'none';
            });
        });
    });
</script>
</body>
</html>