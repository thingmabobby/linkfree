<?php
declare(strict_types=1);

require_once __DIR__ . '/paths.php';

const STATS_JSON_PATH = __DIR__ . '/../data/stats.json';
const VISITOR_COOKIE_NAME = 'lf_vid';

/**
 * @return array{page_views: int, visitors: array<string, int>, links: array<string, array<string, int>>}
 */
function stats_default(): array
{
    return [
        'page_views' => 0,
        'visitors' => [],
        'links' => [],
    ];
}

/**
 * @param mixed $data
 * @return array{page_views: int, visitors: array<string, int>, links: array<string, array<string, int>>}
 */
function stats_normalize(mixed $data): array
{
    $out = stats_default();
    if (!is_array($data)) {
        return $out;
    }
    if (isset($data['page_views']) && is_int($data['page_views']) && $data['page_views'] >= 0) {
        $out['page_views'] = $data['page_views'];
    }
    if (isset($data['visitors']) && is_array($data['visitors'])) {
        foreach ($data['visitors'] as $k => $v) {
            if (is_string($k) && preg_match('/^[a-f0-9]{32}$/', $k)) {
                $out['visitors'][$k] = 1;
            }
        }
    }
    if (isset($data['links']) && is_array($data['links'])) {
        foreach ($data['links'] as $idx => $vis) {
            if (!is_array($vis)) {
                continue;
            }
            $linkKey = null;
            if (is_int($idx)) {
                $linkKey = (string) $idx;
            } elseif (is_string($idx) && preg_match('/^\d+$/', $idx)) {
                $linkKey = $idx;
            } else {
                continue;
            }
            $linkSet = [];
            foreach ($vis as $vk => $vv) {
                if (is_string($vk) && preg_match('/^[a-f0-9]{32}$/', $vk)) {
                    $linkSet[$vk] = 1;
                }
            }
            $out['links'][$linkKey] = $linkSet;
        }
    }
    return $out;
}

/**
 * @param callable(array): array $mutator
 */
function stats_transaction(callable $mutator): bool
{
    $path = STATS_JSON_PATH;
    $dir = dirname($path);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
    }
    $fh = fopen($path, 'c+');
    if ($fh === false) {
        return false;
    }
    if (!flock($fh, LOCK_EX)) {
        fclose($fh);
        return false;
    }
    $raw = stream_get_contents($fh);
    $stats = ($raw !== false && $raw !== '') ? json_decode($raw, true) : null;
    $stats = stats_normalize(is_array($stats) ? $stats : []);
    try {
        $next = $mutator($stats);
    } catch (Throwable) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    if (!is_array($next)) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    $next = stats_normalize($next);
    try {
        $json = json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }
    ftruncate($fh, 0);
    rewind($fh);
    $written = fwrite($fh, $json);
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $written !== false && $written === strlen($json);
}

function is_valid_visitor_id(string $id): bool
{
    return preg_match('/^[a-f0-9]{32}$/', $id) === 1;
}

/** Issue or reuse a stable visitor id (HttpOnly cookie). Call before any output. */
function ensure_visitor_id(): string
{
    $name = VISITOR_COOKIE_NAME;
    if (isset($_COOKIE[$name]) && is_string($_COOKIE[$name]) && is_valid_visitor_id($_COOKIE[$name])) {
        return $_COOKIE[$name];
    }
    $id = bin2hex(random_bytes(16));
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    setcookie($name, $id, [
        'expires' => time() + 365 * 24 * 60 * 60,
        'path' => app_cookie_path(),
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$name] = $id;
    return $id;
}

function record_page_visit(string $visitorId): void
{
    if (!is_valid_visitor_id($visitorId)) {
        return;
    }
    stats_transaction(static function (array $s) use ($visitorId): array {
        $s['page_views']++;
        if (!isset($s['visitors'][$visitorId])) {
            $s['visitors'][$visitorId] = 1;
        }
        return $s;
    });
}

function stats_reset_all(): bool
{
    return stats_transaction(static function (array $_): array {
        return stats_default();
    });
}

function stats_reset_link_clicks(int $linkIndex): bool
{
    if ($linkIndex < 0) {
        return false;
    }
    $key = (string) $linkIndex;
    return stats_transaction(static function (array $s) use ($key): array {
        unset($s['links'][$key]);
        return $s;
    });
}

function record_link_click(int $linkIndex, string $visitorId): void
{
    if ($linkIndex < 0 || !is_valid_visitor_id($visitorId)) {
        return;
    }
    $key = (string) $linkIndex;
    stats_transaction(static function (array $s) use ($key, $visitorId): array {
        if (!isset($s['links'][$key]) || !is_array($s['links'][$key])) {
            $s['links'][$key] = [];
        }
        if (!isset($s['links'][$key][$visitorId])) {
            $s['links'][$key][$visitorId] = 1;
        }
        return $s;
    });
}

/**
 * @return array{
 *   page_views: int,
 *   unique_visitors: int,
 *   link_unique_clicks: list<array{index: int, label: string, url: string, unique_clicks: int}>
 * }
 */
function stats_summary_for_site(array $site): array
{
    $raw = @file_get_contents(STATS_JSON_PATH);
    $decoded = ($raw !== false && $raw !== '') ? json_decode($raw, true) : null;
    $s = stats_normalize(is_array($decoded) ? $decoded : []);
    $linkStats = [];
    foreach ($site['links'] as $idx => $link) {
        $k = (string) $idx;
        $set = isset($s['links'][$k]) && is_array($s['links'][$k]) ? $s['links'][$k] : [];
        $linkStats[] = [
            'index' => $idx,
            'label' => $link['label'],
            'url' => $link['url'],
            'unique_clicks' => count($set),
        ];
    }
    return [
        'page_views' => $s['page_views'],
        'unique_visitors' => count($s['visitors']),
        'link_unique_clicks' => $linkStats,
    ];
}
