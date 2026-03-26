<?php
declare(strict_types=1);

function base_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $docReal = $docRoot !== '' ? realpath($docRoot) : false;
    $appReal = realpath(__DIR__ . '/..');
    if ($docReal === false || $appReal === false) {
        $cached = '';
        return $cached;
    }
    $docS = str_replace('\\', '/', $docReal);
    $appS = str_replace('\\', '/', $appReal);
    if (!str_starts_with($appS, rtrim($docS, '/'))) {
        $cached = '';
        return $cached;
    }
    $rel = substr($appS, strlen(rtrim($docS, '/')));
    $cached = $rel === '' ? '' : $rel;
    return $cached;
}

function app_url(string $path): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $b = base_url();
    $prefix = $b === '' ? '' : rtrim($b, '/');
    return ($prefix === '' ? '' : $prefix) . '/' . $path;
}

/** Cookie path so the visitor id is scoped to this app when installed in a subdirectory. */
function app_cookie_path(): string
{
    $b = base_url();
    if ($b === '') {
        return '/';
    }
    return rtrim($b, '/') . '/';
}
