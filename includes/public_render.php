<?php
declare(strict_types=1);

require_once __DIR__ . '/site.php';

/**
 * @param array{title: string, description: string, theme: string, links: list<array{label: string, url: string}>} $site
 */
function esc_html(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * @param array{title: string, description: string, theme: string, custom?: array, links: list<array{label: string, url: string}>} $site
 */
function render_public_page(array $site, bool $isPreview = false): void
{
    $theme = $site['theme'];
    if (!in_array($theme, allowed_themes(), true)) {
        $theme = 'minimal';
    }
    $custom = isset($site['custom']) && is_array($site['custom']) ? validate_custom_array($site['custom']) : default_custom();
    $customStyle = public_custom_style_attr($custom);
    $bodyStyle = $customStyle !== '' ? ' style="' . htmlspecialchars($customStyle, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"' : '';
    $previewAttr = $isPreview ? ' data-preview="1"' : '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc_html($site['title']) ?></title>
    <?php foreach (customize_google_font_urls($custom) as $fontHref) { ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($fontHref, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
    <?php } ?>
    <link rel="stylesheet" href="<?= esc_html(app_url('themes/base.css')) ?>">
    <link rel="stylesheet" href="<?= esc_html(app_url('themes/' . $theme . '.css')) ?>">
</head>
<body class="public-page theme-<?= esc_html($theme) ?>"<?= $bodyStyle ?><?= $previewAttr ?>>
    <main class="public-shell">
        <header class="public-header">
            <h1 class="public-title"><?= esc_html($site['title']) ?></h1>
            <?php if ($site['description'] !== '') { ?>
                <p class="public-desc"><?= esc_html($site['description']) ?></p>
            <?php } ?>
        </header>
        <nav class="public-links" aria-label="Links">
            <?php foreach ($site['links'] as $idx => $link) { ?>
                <?php
                $href = $isPreview
                    ? $link['url']
                    : app_url('go.php?i=' . (int) $idx);
                ?>
                <a class="public-link"
                   href="<?= esc_html($href) ?>"
                   target="_blank"
                   rel="noopener noreferrer"><?= esc_html($link['label']) ?></a>
            <?php } ?>
        </nav>
    </main>
    <?php if (!$isPreview) { ?>
        <a class="public-admin-footer"
           href="<?= esc_html(app_url('admin/login.php')) ?>"
           aria-label="Edit this page (admin)">Admin</a>
    <?php } ?>
</body>
</html>
    <?php
}
