<?php
declare(strict_types=1);

require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/customize.php';
require_once __DIR__ . '/auth.php';

const SITE_JSON_PATH = __DIR__ . '/../data/site.json';

/** @return list<string> */
function allowed_themes(): array
{
    return ['minimal', 'midnight', 'ocean', 'forest', 'contrast', 'kit', 'orchid', 'linen'];
}

/**
 * @return array{
 *   title: string,
 *   description: string,
 *   theme: string,
 *   custom: array{
 *     bg: string, heading_color: string, description_color: string, link_text: string,
 *     link_bg: string, link_border: string, heading_font: string, description_font: string,
 *     link_font: string, button_shape: string, button_depth: string
 *   },
 *   links: list<array{label: string, url: string}>
 * }
 */
function default_site(): array
{
    return [
        'title' => 'Your name',
        'description' => 'Add a short line about you.',
        'theme' => 'minimal',
        'custom' => default_custom(),
        'links' => [
            ['label' => 'Example link', 'url' => 'https://example.com'],
        ],
    ];
}

/**
 * @param mixed $data
 * @return array{
 *   title: string,
 *   description: string,
 *   theme: string,
 *   custom: array{
 *     bg: string, heading_color: string, description_color: string, link_text: string,
 *     link_bg: string, link_border: string, heading_font: string, description_font: string,
 *     link_font: string, button_shape: string, button_depth: string
 *   },
 *   links: list<array{label: string, url: string}>
 * }|null
 */
function validate_site_array(mixed $data): ?array
{
    if (!is_array($data)) {
        return null;
    }
    $title = isset($data['title']) && is_string($data['title']) ? trim($data['title']) : '';
    $desc = isset($data['description']) && is_string($data['description']) ? trim($data['description']) : '';
    $theme = isset($data['theme']) && is_string($data['theme']) ? $data['theme'] : 'minimal';
    if (!in_array($theme, allowed_themes(), true)) {
        $theme = 'minimal';
    }
    $custom = isset($data['custom']) ? validate_custom_array($data['custom']) : default_custom();
    $links = [];
    if (isset($data['links']) && is_array($data['links'])) {
        foreach ($data['links'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = isset($row['label']) && is_string($row['label']) ? trim($row['label']) : '';
            $url = isset($row['url']) && is_string($row['url']) ? trim($row['url']) : '';
            if ($label === '' || $url === '') {
                continue;
            }
            if (!is_valid_public_url($url)) {
                continue;
            }
            $links[] = ['label' => $label, 'url' => $url];
        }
    }
    if ($title === '') {
        $title = 'Untitled';
    }
    return [
        'title' => $title,
        'description' => $desc,
        'theme' => $theme,
        'custom' => $custom,
        'links' => $links,
    ];
}

function is_valid_public_url(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}

/**
 * @return array{
 *   title: string,
 *   description: string,
 *   theme: string,
 *   custom: array,
 *   links: list<array{label: string, url: string}>
 * }
 */
function load_site(): array
{
    $path = SITE_JSON_PATH;
    if (!is_readable($path)) {
        return default_site();
    }
    $raw = file_get_contents($path);
    if ($raw === false || $raw === '') {
        return default_site();
    }
    $decoded = json_decode($raw, true);
    $valid = validate_site_array($decoded);
    if ($valid === null) {
        return default_site();
    }
    return $valid;
}

/**
 * Build site array from admin form POST (before validation).
 *
 * @param array<string, mixed> $post
 * @return array{title: string, description: string, theme: string, links: list<array{label: string, url: string}>}|null
 */
function site_from_form(array $post): ?array
{
    $title = isset($post['title']) && is_string($post['title']) ? trim($post['title']) : '';
    $description = isset($post['description']) && is_string($post['description']) ? trim($post['description']) : '';
    $theme = isset($post['theme']) && is_string($post['theme']) ? trim($post['theme']) : 'minimal';
    /** @var list<mixed> */
    $labels = isset($post['link_label']) && is_array($post['link_label']) ? $post['link_label'] : [];
    /** @var list<mixed> */
    $urls = isset($post['link_url']) && is_array($post['link_url']) ? $post['link_url'] : [];
    $rawLinks = [];
    $n = max(count($labels), count($urls));
    for ($i = 0; $i < $n; $i++) {
        $lab = isset($labels[$i]) && is_string($labels[$i]) ? trim($labels[$i]) : '';
        $u = isset($urls[$i]) && is_string($urls[$i]) ? trim($urls[$i]) : '';
        if ($lab === '' && $u === '') {
            continue;
        }
        $rawLinks[] = ['label' => $lab, 'url' => $u];
    }
    return validate_site_array([
        'title' => $title,
        'description' => $description,
        'theme' => $theme,
        'custom' => custom_from_form($post),
        'links' => $rawLinks,
    ]);
}

/**
 * @param array<string, mixed> $payload Decoded JSON object
 */
function site_from_json_payload(array $payload): ?array
{
    return validate_site_array($payload);
}

function save_site(array $site): bool
{
    $path = SITE_JSON_PATH;
    $dir = dirname($path);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
    }
    $json = json_encode($site, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $tmp = $path . '.tmp';
    $fh = fopen($tmp, 'c+');
    if ($fh === false) {
        return false;
    }
    if (!flock($fh, LOCK_EX)) {
        fclose($fh);
        @unlink($tmp);
        return false;
    }
    ftruncate($fh, 0);
    $written = fwrite($fh, $json);
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    if ($written === false || $written !== strlen($json)) {
        @unlink($tmp);
        return false;
    }
    if (!rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/**
 * Store draft for live preview (admin). Same shape as load_site.
 *
 * @param array{title: string, description: string, theme: string, links: list<array{label: string, url: string}>}|null $site
 */
function set_preview_site(?array $site): void
{
    auth_bootstrap();
    if ($site === null) {
        unset($_SESSION['admin_preview']);
        return;
    }
    $_SESSION['admin_preview'] = $site;
}

/**
 * @return array{title: string, description: string, theme: string, links: list<array{label: string, url: string}>}|null
 */
function get_preview_site(): ?array
{
    auth_bootstrap();
    if (empty($_SESSION['admin_preview']) || !is_array($_SESSION['admin_preview'])) {
        return null;
    }
    return validate_site_array($_SESSION['admin_preview']);
}
