<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/stats.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('admin/index.php'), true, 302);
    exit;
}

$token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
if (!csrf_verify($token)) {
    set_flash('Could not reset stats. Refresh the page and try again.');
    header('Location: ' . app_url('admin/index.php?open_stats=1'), true, 302);
    exit;
}

$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

if ($action === 'reset_all') {
    if (stats_reset_all()) {
        set_flash('All stats have been reset.');
    } else {
        set_flash('Could not save stats. Check that the server can write to the data folder.');
    }
} elseif ($action === 'reset_link') {
    $idx = isset($_POST['link_index']) ? (int) $_POST['link_index'] : -1;
    $site = load_site();
    if ($idx >= 0 && $idx < count($site['links'])) {
        if (stats_reset_link_clicks($idx)) {
            set_flash('That link’s click count has been reset.');
        } else {
            set_flash('Could not save stats.');
        }
    } else {
        set_flash('That link could not be found.');
    }
} else {
    set_flash('Nothing was reset.');
}

header('Location: ' . app_url('admin/index.php?open_stats=1'), true, 302);
exit;
