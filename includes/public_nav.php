<nav class="ac-navbar navbar-expand-lg learnify-nav learnify-nav-sticky">
    <div class="container py-2">
        <a class="learnify-brand d-flex align-items-center gap-2" href="index.php">
            <img class="learnify-brand-mark" src="assets/img/academics-mark.svg" alt="" width="38" height="38">
            <span class="learnify-brand-text" style="font-weight: 800; font-size: 1.72rem; letter-spacing: -0.04em;">Academics</span>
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