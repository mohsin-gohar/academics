<?php http_response_code(404); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found | <?php echo defined('APP_NAME') ? APP_NAME : 'Academics'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/edustudy-theme.css">
    <script>
    (function(){try{var t=localStorage.getItem('es_theme');if(t==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();
    </script>
</head>
<body>
    <div class="auth-wrapper" role="main">
        <div class="auth-card text-center" style="max-width: 500px;">
            <div class="auth-body py-5">
                <i class="fas fa-search fa-4x text-warning mb-3"></i>
                <h1 class="display-4 fw-bold">404</h1>
                <h4 class="mb-3">Page Not Found</h4>
                <p class="text-muted mb-4">The page you are looking for doesn't exist or has been moved.</p>
                <a href="../dashboard.php" class="btn btn-primary"><i class="fas fa-home me-1"></i> Go to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
