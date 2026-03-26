<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';

auth_bootstrap();
admin_logout();
header('Location: ' . app_url('admin/login.php'), true, 302);
exit;
