<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/stats.php';

auth_bootstrap();
if (!is_admin_authenticated()) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=UTF-8');
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

$site = load_site();
$stats = stats_summary_for_site($site);

$statsLinkMaxClicks = 0;
foreach ($stats['link_unique_clicks'] as $_linkStat) {
    if ($_linkStat['unique_clicks'] > $statsLinkMaxClicks) {
        $statsLinkMaxClicks = $_linkStat['unique_clicks'];
    }
}

require __DIR__ . '/../includes/stats_modal_inner.php';
