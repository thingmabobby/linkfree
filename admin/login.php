<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';

auth_bootstrap();

if (is_admin_authenticated()) {
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ct = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    if (!csrf_verify($ct)) {
        $error = 'Session expired. Refresh this page and try again.';
    } else {
        $pass = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if (admin_login($pass)) {
            set_preview_site(null);
            header('Location: ' . app_url('admin/index.php'), true, 302);
            exit;
        }
        $error = 'That password is not correct. Try again.';
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Admin login - Link page</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('assets/admin.css'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
</head>
<body class="admin-body admin-login-page">
    <div class="admin-login-card">
        <h1 class="admin-login-title">Admin</h1>
        <p class="admin-login-hint">Enter the password to edit your link page.</p>
        <?php if ($error !== '') { ?>
            <p class="admin-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></p>
        <?php } ?>
        <form method="post" action="<?= htmlspecialchars(app_url('admin/login.php'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" class="admin-login-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
            <label class="admin-label" for="password">Password</label>
            <input class="admin-input" id="password" name="password" type="password" autocomplete="current-password" required autofocus>
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-block">Sign in</button>
        </form>
        <p class="admin-login-footer"><a href="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">View public page</a></p>
    </div>
</body>
</html>
