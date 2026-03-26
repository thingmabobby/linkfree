<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

$token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
if (!csrf_verify($token)) {
    set_flash('Could not save (security check failed). Please refresh and try again.');
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

$site = site_from_form($_POST);
if ($site === null) {
    set_flash('Could not save: invalid data.');
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

if (!save_site($site)) {
    set_flash('Could not write the file. Check that the server can write to the data folder.');
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

set_preview_site($site);
set_flash('Saved. Your public page is updated.');
header('Location: ' . app_url('admin/index.php'), true, 302);
exit;
