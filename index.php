<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/site.php';
require_once __DIR__ . '/includes/stats.php';
require_once __DIR__ . '/includes/public_render.php';

$visitorId = ensure_visitor_id();
record_page_visit($visitorId);

$site = load_site();
render_public_page($site, false);
