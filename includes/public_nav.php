<?php $publicNavActive = $publicNavActive ?? 'home'; ?>
<nav class="navbar navbar-expand-lg ac-navbar learnify-nav learnify-nav-sticky">
    <div class="container">
        <a class="navbar-brand learnify-brand d-flex align-items-center gap-2" href="index.php">
            <img class="learnify-brand-mark" src="assets/img/academics-mark.svg" alt="" width="36" height="36">
            <span class="learnify-brand-text">Academics</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#learnifyNavMain" aria-controls="learnifyNavMain" aria-expanded="false" aria-label="Toggle navigation">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        <div class="collapse navbar-collapse" id="learnifyNavMain">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link<?php echo $publicNavActive === 'home' ? ' active' : ''; ?>" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php#pricing">Pricing</a></li>
                <li class="nav-item"><a class="nav-link" href="public/index.php">Schools</a></li>
                <li class="nav-item"><a class="nav-link" href="public_events.php">Events</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link" href="auth/login.php">Login</a></li>
            </ul>

            <div class="nav-actions d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="btn btn-nav-cta">
                        <i class="fas fa-th-large me-1"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-nav-cta">
                        <i class="fas fa-rocket me-1"></i> Start free month
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
