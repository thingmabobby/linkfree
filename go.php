<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/site.php';
require_once __DIR__ . '/includes/stats.php';

$idx = isset($_GET['i']) ? (int) $_GET['i'] : -1;
$site = load_site();

if ($idx < 0 || $idx >= count($site['links'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Link not found.';
    exit;
}

$target = $site['links'][$idx]['url'];
if (!is_valid_public_url($target)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Invalid link.';
    exit;
}

$vid = ensure_visitor_id();
record_link_click($idx, $vid);

header('Location: ' . $target, true, 302);
exit;
