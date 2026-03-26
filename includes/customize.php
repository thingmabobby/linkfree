<?php
declare(strict_types=1);

/**
 * User-facing style options (no technical jargon in admin labels - see admin/index.php).
 */

/**
 * @return array<string, array{family: string, google: ?string}>
 */
function customize_font_presets(): array
{
    return [
        '' => ['family' => '', 'google' => null],
        'simple' => ['family' => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif', 'google' => null],
        'clean' => ['family' => '"Inter", system-ui, sans-serif', 'google' => 'Inter'],
        'warm' => ['family' => '"Nunito", system-ui, sans-serif', 'google' => 'Nunito'],
        'reading' => ['family' => '"Merriweather", Georgia, serif', 'google' => 'Merriweather'],
        'fancy' => ['family' => '"Playfair Display", Georgia, serif', 'google' => 'Playfair Display'],
        'loud' => ['family' => '"Oswald", system-ui, sans-serif', 'google' => 'Oswald'],
    ];
}

/** @return list<string> */
function customize_font_keys(): array
{
    return array_keys(customize_font_presets());
}

/**
 * @return array<string, array{radius: string}>
 */
function customize_button_shapes(): array
{
    return [
        '' => ['radius' => ''],
        'sharp' => ['radius' => '0.25rem'],
        'rounded' => ['radius' => '0.875rem'],
        'pill' => ['radius' => '999px'],
    ];
}

/**
 * @return array<string, array{shadow: string, shadow_hover: string}>
 */
function customize_button_depths(): array
{
    return [
        '' => ['shadow' => '', 'shadow_hover' => ''],
        'flat' => ['shadow' => 'none', 'shadow_hover' => 'none'],
        'soft' => ['shadow' => '0 2px 10px rgba(0,0,0,0.08)', 'shadow_hover' => '0 8px 24px rgba(0,0,0,0.12)'],
        'deep' => ['shadow' => '0 6px 20px rgba(0,0,0,0.18)', 'shadow_hover' => '0 14px 36px rgba(0,0,0,0.22)'],
    ];
}

/**
 * @return array{
 *   bg: string, heading_color: string, description_color: string, link_text: string,
 *   link_bg: string, link_border: string, heading_font: string, description_font: string,
 *   link_font: string, button_shape: string, button_depth: string
 * }
 */
function default_custom(): array
{
    return [
        'bg' => '',
        'heading_color' => '',
        'description_color' => '',
        'link_text' => '',
        'link_bg' => '',
        'link_border' => '',
        'heading_font' => '',
        'description_font' => '',
        'link_font' => '',
        'button_shape' => '',
        'button_depth' => '',
    ];
}

function normalize_hex_color(?string $s): ?string
{
    if ($s === null || $s === '') {
        return null;
    }
    $s = trim($s);
    if (preg_match('/^#([0-9A-Fa-f]{3})$/', $s, $m)) {
        $x = $m[1];
        return '#' . $x[0] . $x[0] . $x[1] . $x[1] . $x[2] . $x[2];
    }
    if (preg_match('/^#([0-9A-Fa-f]{6})$/', $s, $m)) {
        return '#' . strtolower($m[1]);
    }
    return null;
}

/**
 * @param mixed $data
 * @return array{
 *   bg: string, heading_color: string, description_color: string, link_text: string,
 *   link_bg: string, link_border: string, heading_font: string, description_font: string,
 *   link_font: string, button_shape: string, button_depth: string
 * }
 */
function validate_custom_array(mixed $data): array
{
    $out = default_custom();
    if (!is_array($data)) {
        return $out;
    }
    $fontKeys = customize_font_keys();
    $shapeKeys = array_keys(customize_button_shapes());
    $depthKeys = array_keys(customize_button_depths());

    $hexFields = ['bg', 'heading_color', 'description_color', 'link_text', 'link_bg', 'link_border'];
    foreach ($hexFields as $f) {
        if (!isset($data[$f]) || !is_string($data[$f])) {
            continue;
        }
        $h = normalize_hex_color($data[$f]);
        if ($h !== null) {
            $out[$f] = $h;
        }
    }

    foreach (['heading_font', 'description_font', 'link_font'] as $f) {
        if (!isset($data[$f]) || !is_string($data[$f])) {
            continue;
        }
        $k = $data[$f];
        if ($k === '' || in_array($k, $fontKeys, true)) {
            $out[$f] = $k;
        }
    }

    if (isset($data['button_shape']) && is_string($data['button_shape'])) {
        $k = $data['button_shape'];
        if ($k === '' || in_array($k, $shapeKeys, true)) {
            $out['button_shape'] = $k;
        }
    }
    if (isset($data['button_depth']) && is_string($data['button_depth'])) {
        $k = $data['button_depth'];
        if ($k === '' || in_array($k, $depthKeys, true)) {
            $out['button_depth'] = $k;
        }
    }

    return $out;
}

/**
 * @param array<string, mixed> $post
 * @return array{
 *   bg: string, heading_color: string, description_color: string, link_text: string,
 *   link_bg: string, link_border: string, heading_font: string, description_font: string,
 *   link_font: string, button_shape: string, button_depth: string
 * }
 */
function custom_from_form(array $post): array
{
    $raw = [];
    $pairs = [
        'bg' => 'custom_use_bg',
        'heading_color' => 'custom_use_heading_color',
        'description_color' => 'custom_use_description_color',
        'link_text' => 'custom_use_link_text',
        'link_bg' => 'custom_use_link_bg',
        'link_border' => 'custom_use_link_border',
    ];
    foreach ($pairs as $field => $toggle) {
        if (!empty($post[$toggle]) && isset($post['custom_' . $field]) && is_string($post['custom_' . $field])) {
            $raw[$field] = $post['custom_' . $field];
        }
    }

    if (isset($post['custom_heading_font']) && is_string($post['custom_heading_font'])) {
        $raw['heading_font'] = $post['custom_heading_font'];
    }
    if (isset($post['custom_description_font']) && is_string($post['custom_description_font'])) {
        $raw['description_font'] = $post['custom_description_font'];
    }
    if (isset($post['custom_link_font']) && is_string($post['custom_link_font'])) {
        $raw['link_font'] = $post['custom_link_font'];
    }
    if (isset($post['custom_button_shape']) && is_string($post['custom_button_shape'])) {
        $raw['button_shape'] = $post['custom_button_shape'];
    }
    if (isset($post['custom_button_depth']) && is_string($post['custom_button_depth'])) {
        $raw['button_depth'] = $post['custom_button_depth'];
    }

    return validate_custom_array($raw);
}

/**
 * @param array{
 *   bg: string, heading_color: string, description_color: string, link_text: string,
 *   link_bg: string, link_border: string, heading_font: string, description_font: string,
 *   link_font: string, button_shape: string, button_depth: string
 * } $c
 * @return list<string>
 */
function customize_google_font_urls(array $c): array
{
    $presets = customize_font_presets();
    $need = [];
    foreach (['heading_font', 'description_font', 'link_font'] as $key) {
        $k = $c[$key] ?? '';
        if ($k !== '' && isset($presets[$k]['google']) && $presets[$k]['google'] !== null) {
            $need[$presets[$k]['google']] = true;
        }
    }
    $urls = [];
    foreach (array_keys($need) as $name) {
        $q = rawurlencode($name);
        $urls[] = 'https://fonts.googleapis.com/css2?family=' . $q . ':wght@400;600;700&display=swap';
    }
    return $urls;
}

/**
 * @param array{
 *   bg: string, heading_color: string, description_color: string, link_text: string,
 *   link_bg: string, link_border: string, heading_font: string, description_font: string,
 *   link_font: string, button_shape: string, button_depth: string
 * } $c
 */
function public_custom_style_attr(array $c): string
{
    $presets = customize_font_presets();
    $shapes = customize_button_shapes();
    $depths = customize_button_depths();

    $parts = [];
    if ($c['bg'] !== '') {
        $parts[] = '--bg:' . $c['bg'];
    }
    if ($c['heading_color'] !== '') {
        $parts[] = '--heading-color:' . $c['heading_color'];
    }
    if ($c['description_color'] !== '') {
        $parts[] = '--description-color:' . $c['description_color'];
    }
    if ($c['link_text'] !== '') {
        $parts[] = '--link-text:' . $c['link_text'];
    }
    if ($c['link_bg'] !== '') {
        $parts[] = '--link-bg:' . $c['link_bg'];
        $parts[] = '--link-bg-hover:color-mix(in srgb,' . $c['link_bg'] . ' 88%,#000)';
    }
    if ($c['link_border'] !== '') {
        $parts[] = '--link-border:' . $c['link_border'];
    }

    foreach (['heading_font' => '--font-heading', 'description_font' => '--font-description', 'link_font' => '--font-links'] as $key => $var) {
        $k = $c[$key];
        if ($k !== '' && isset($presets[$k]['family']) && $presets[$k]['family'] !== '') {
            $parts[] = $var . ':' . $presets[$k]['family'];
        }
    }

    if ($c['button_shape'] !== '' && isset($shapes[$c['button_shape']]['radius']) && $shapes[$c['button_shape']]['radius'] !== '') {
        $parts[] = '--radius:' . $shapes[$c['button_shape']]['radius'];
    }
    if ($c['button_depth'] !== '' && isset($depths[$c['button_depth']])) {
        $d = $depths[$c['button_depth']];
        if ($d['shadow'] !== '') {
            $parts[] = '--link-shadow:' . $d['shadow'];
        }
        if ($d['shadow_hover'] !== '') {
            $parts[] = '--link-shadow-hover:' . $d['shadow_hover'];
        }
    }

    return implode(';', $parts);
}

function has_any_custom_style(array $c): bool
{
    foreach ($c as $v) {
        if (is_string($v) && $v !== '') {
            return true;
        }
    }
    return false;
}
