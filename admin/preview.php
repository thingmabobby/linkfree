<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/public_render.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $raw = file_get_contents('php://input');
    $data = $raw !== false && $raw !== '' ? json_decode($raw, true) : null;
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $csrfHeader = '';
    if (is_array($headers)) {
        foreach ($headers as $k => $v) {
            if (strtolower((string) $k) === 'x-csrf-token') {
                $csrfHeader = is_string($v) ? $v : '';
                break;
            }
        }
    }
    if ($csrfHeader === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $csrfHeader = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
    }
    if (!csrf_verify($csrfHeader !== '' ? $csrfHeader : null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'csrf']);
        exit;
    }
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'json']);
        exit;
    }
    $site = site_from_json_payload($data);
    if ($site === null) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'invalid']);
        exit;
    }
    set_preview_site($site);
    echo json_encode(['ok' => true]);
    exit;
}

$preview = get_preview_site();
$site = $preview ?? load_site();
render_public_page($site, true);
