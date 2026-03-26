<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/site.php';
require_once __DIR__ . '/../includes/stats.php';

require_admin();

$site = load_site();
set_preview_site($site);

$flash = take_flash();

$stats = stats_summary_for_site($site);

$statsLinkMaxClicks = 0;
foreach ($stats['link_unique_clicks'] as $_linkStat) {
    if ($_linkStat['unique_clicks'] > $statsLinkMaxClicks) {
        $statsLinkMaxClicks = $_linkStat['unique_clicks'];
    }
}

$themeCards = [
    'minimal' => [
        'label' => 'Minimal',
        'hint' => 'Light, calm, editorial.',
    ],
    'midnight' => [
        'label' => 'Midnight',
        'hint' => 'Dark, soft glow.',
    ],
    'ocean' => [
        'label' => 'Ocean',
        'hint' => 'Blue gradient, pill buttons.',
    ],
    'forest' => [
        'label' => 'Forest',
        'hint' => 'Green, serif headline.',
    ],
    'contrast' => [
        'label' => 'Contrast',
        'hint' => 'Bold black & white.',
    ],
    'kit' => [
        'label' => 'Kit',
        'hint' => 'Gray page, blue buttons - like a classic UI kit.',
    ],
    'orchid' => [
        'label' => 'Orchid',
        'hint' => 'Soft purple fields and violet buttons.',
    ],
    'linen' => [
        'label' => 'Linen',
        'hint' => 'Warm paper look with teal buttons.',
    ],
];

$csrf = csrf_token();
$previewSrc = app_url('admin/preview.php');
$saveAction = app_url('admin/save.php');
$statsResetAction = app_url('admin/stats_reset.php');
$statsFragmentUrl = app_url('admin/stats_fragment.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Edit link page</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('assets/admin.css'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
</head>

<body class="admin-body admin-editor">
    <header class="admin-bar">
        <div class="admin-bar-inner">
            <span class="admin-bar-brand">Edit your link page</span>
            <nav class="admin-bar-actions" aria-label="Editor menu">
                <button type="button" class="admin-btn admin-btn-bar admin-btn-sm" id="btn-view-stats" aria-label="View stats"><span class="admin-bar-emoji" aria-hidden="true">📊</span>View stats</button>
                <span class="admin-bar-sep" aria-hidden="true"></span>
                <a class="admin-btn admin-btn-bar admin-btn-sm" href="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Open public page in new tab"><span class="admin-bar-emoji" aria-hidden="true">🌐</span>Open public page</a>
                <a class="admin-btn admin-btn-bar admin-btn-sm" href="<?= htmlspecialchars(app_url('admin/logout.php'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" aria-label="Log out"><span class="admin-bar-emoji" aria-hidden="true">🚪</span>Log out</a>
            </nav>
        </div>
    </header>

    <?php if ($flash !== null) { ?>
        <div class="admin-flash" role="status"><?= htmlspecialchars($flash, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></div>
    <?php } ?>

    <div class="admin-layout">
        <form id="editor-form"
            class="admin-panel"
            method="post"
            action="<?= htmlspecialchars($saveAction, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>"
            data-csrf="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>"
            data-preview-url="<?= htmlspecialchars($previewSrc, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">

            <div class="admin-form-section admin-form-section--intro">
                <h1 class="admin-panel-title"><span class="admin-title-emoji" aria-hidden="true">✨</span> Customize your page</h1>
                <p class="admin-panel-lead">The preview on the right updates as you go.<br>Nothing is public until you press <strong>"Save to website"</strong></p>
            </div>

            <div class="admin-form-section">
                <h2 class="admin-section-title"><span class="admin-title-emoji" aria-hidden="true">📝</span> Title and description</h2>
                <div class="admin-field">
                    <label class="admin-label" for="title">Title (shown at the top)</label>
                    <input class="admin-input" id="title" name="title" value="<?= htmlspecialchars($site['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" required autocomplete="organization">
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="description">Short description <span class="admin-optional">(optional)</span></label>
                    <textarea class="admin-input admin-textarea" id="description" name="description" rows="3"><?= htmlspecialchars($site['description'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></textarea>
                </div>
            </div>

            <fieldset class="admin-field admin-themes admin-form-section" aria-labelledby="section-theme-title">
                <h2 class="admin-section-title" id="section-theme-title"><span class="admin-title-emoji" aria-hidden="true">🎨</span> Theme</h2>
                <p class="admin-field-hint">Pick a starting look. You can change individual colors and fonts in the next section - those choices replace the theme for that part.</p>
                <div class="admin-theme-grid">
                    <?php foreach ($themeCards as $value => $meta) { ?>
                        <label class="admin-theme-card">
                            <input type="radio" name="theme" value="<?= htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= $site['theme'] === $value ? 'checked' : '' ?>>
                            <span class="admin-theme-card-body admin-theme-swatch admin-theme-swatch--<?= htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
                                <span class="admin-theme-card-title"><?= htmlspecialchars($meta['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                                <span class="admin-theme-card-hint"><?= htmlspecialchars($meta['hint'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                                <span class="admin-theme-swatch-chip" aria-hidden="true">
                                    <span class="admin-theme-swatch-chip-label">Sample button</span>
                                </span>
                            </span>
                        </label>
                    <?php } ?>
                </div>
            </fieldset>

            <?php
            $c = $site['custom'];
            $colorRows = [
                ['key' => 'bg', 'toggle' => 'custom_use_bg', 'input' => 'custom_bg', 'label' => 'Page background'],
                ['key' => 'heading_color', 'toggle' => 'custom_use_heading_color', 'input' => 'custom_heading_color', 'label' => 'Title text'],
                ['key' => 'description_color', 'toggle' => 'custom_use_description_color', 'input' => 'custom_description_color', 'label' => 'Description text'],
                ['key' => 'link_text', 'toggle' => 'custom_use_link_text', 'input' => 'custom_link_text', 'label' => 'Button text'],
                ['key' => 'link_bg', 'toggle' => 'custom_use_link_bg', 'input' => 'custom_link_bg', 'label' => 'Button fill'],
                ['key' => 'link_border', 'toggle' => 'custom_use_link_border', 'input' => 'custom_link_border', 'label' => 'Button outline'],
            ];
            $fontChoices = [
                '' => 'Same as the theme',
                'simple' => 'Simple (device default)',
                'clean' => 'Clean and modern',
                'warm' => 'Soft and friendly',
                'reading' => 'Easy reading',
                'fancy' => 'Elegant titles',
                'loud' => 'Bold and strong',
            ];
            $shapeChoices = [
                '' => 'Same as the theme',
                'sharp' => 'Sharp corners',
                'rounded' => 'Rounded corners',
                'pill' => 'Capsule (fully rounded)',
            ];
            $depthChoices = [
                '' => 'Same as the theme',
                'flat' => 'Flat',
                'soft' => 'Slightly lifted',
                'deep' => 'Strong depth',
            ];
            ?>
            <fieldset class="admin-field admin-customize admin-form-section" aria-labelledby="section-custom-title">
                <h2 class="admin-section-title" id="section-custom-title"><span class="admin-title-emoji" aria-hidden="true">🛠️</span> Make it yours</h2>
                <p class="admin-field-hint">Optional. Tick a box to set that color, or leave it unticked to keep the theme’s color for that part.</p>
                <div class="admin-color-list">
                    <?php foreach ($colorRows as $row) {
                        $has = ($c[$row['key']] ?? '') !== '';
                        $pick = $has ? $c[$row['key']] : '#6b7280';
                    ?>
                        <div class="admin-color-row">
                            <label class="admin-color-toggle-label">
                                <input type="checkbox" class="admin-color-toggle" name="<?= htmlspecialchars($row['toggle'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" value="1" <?= $has ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($row['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                            </label>
                            <input class="admin-color-pick" type="color" name="<?= htmlspecialchars($row['input'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" value="<?= htmlspecialchars($pick, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
                        </div>
                    <?php } ?>
                </div>
                <div class="admin-custom-selects">
                    <div class="admin-field admin-field-tight">
                        <label class="admin-label" for="custom_heading_font">Title font</label>
                        <select class="admin-input" id="custom_heading_font" name="custom_heading_font">
                            <?php foreach ($fontChoices as $val => $lab) { ?>
                                <option value="<?= htmlspecialchars((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= ($c['heading_font'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="admin-field admin-field-tight">
                        <label class="admin-label" for="custom_description_font">Description font</label>
                        <select class="admin-input" id="custom_description_font" name="custom_description_font">
                            <?php foreach ($fontChoices as $val => $lab) { ?>
                                <option value="<?= htmlspecialchars((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= ($c['description_font'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="admin-field admin-field-tight">
                        <label class="admin-label" for="custom_link_font">Button text font</label>
                        <select class="admin-input" id="custom_link_font" name="custom_link_font">
                            <?php foreach ($fontChoices as $val => $lab) { ?>
                                <option value="<?= htmlspecialchars((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= ($c['link_font'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="admin-field admin-field-tight">
                        <label class="admin-label" for="custom_button_shape">Button shape</label>
                        <select class="admin-input" id="custom_button_shape" name="custom_button_shape">
                            <?php foreach ($shapeChoices as $val => $lab) { ?>
                                <option value="<?= htmlspecialchars((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= ($c['button_shape'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="admin-field admin-field-tight">
                        <label class="admin-label" for="custom_button_depth">Button depth</label>
                        <select class="admin-input" id="custom_button_depth" name="custom_button_depth">
                            <?php foreach ($depthChoices as $val => $lab) { ?>
                                <option value="<?= htmlspecialchars((string) $val, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" <?= ($c['button_depth'] ?? '') === $val ? 'selected' : '' ?>><?= htmlspecialchars($lab, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </fieldset>

            <div class="admin-form-section admin-form-section--links">
                <div class="admin-field">
                    <div class="admin-links-header">
                        <h2 class="admin-section-title" id="links-section-label"><span class="admin-title-emoji" aria-hidden="true">🔗</span> Button links</h2>
                        <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" id="add-link-row">+ Add link</button>
                    </div>
                    <p class="admin-field-hint">Each row is one button. Only links starting with <code>https://</code> or <code>http://</code> are saved.</p>
                    <div id="link-rows" class="admin-link-rows" aria-labelledby="links-section-label">
                        <?php
                        $rows = $site['links'];
                        if ($rows === []) {
                            $rows = [['label' => '', 'url' => '']];
                        }
                        foreach ($rows as $link) {
                        ?>
                            <div class="admin-link-row">
                                <input class="admin-input" name="link_label[]" type="text" value="<?= htmlspecialchars($link['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" placeholder="Button text" aria-label="Button text">
                                <input class="admin-input" name="link_url[]" type="url" value="<?= htmlspecialchars($link['url'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" placeholder="https://…" aria-label="Link URL">
                                <button type="button" class="admin-btn admin-btn-icon admin-remove-row" title="Remove this link" aria-label="Remove this link">&times;</button>
                            </div>
                        <?php
                        }
                        ?>
                    </div>
                </div>
            </div>

            <div class="admin-form-section admin-form-section--actions">
                <div class="admin-actions">
                    <button type="submit" class="admin-btn admin-btn-primary admin-btn-lg">Save to website</button>
                    <a class="admin-btn admin-btn-danger-outline admin-btn-lg" href="<?= htmlspecialchars(app_url('admin/index.php'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">Cancel - discard unsaved changes</a>
                </div>
            </div>
        </form>

        <aside class="admin-preview-pane" aria-label="Live preview">
            <div class="admin-preview-header">
                <div class="admin-preview-header-row">
                    <div class="admin-preview-header-text">
                        <h2 class="admin-preview-title">Live preview</h2>
                        <p class="admin-preview-hint">This is what visitors see (not saved until you save).</p>
                    </div>
                    <button type="submit"
                        form="editor-form"
                        class="admin-btn admin-btn-primary admin-btn-sm admin-preview-save">Save to website</button>
                </div>
            </div>
            <div class="admin-preview-frame-wrap">
                <iframe id="preview-frame" class="admin-preview-frame" title="Preview of your link page" src="<?= htmlspecialchars($previewSrc, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>"></iframe>
            </div>
        </aside>
    </div>

    <dialog class="admin-stats-dialog" id="stats-dialog" aria-labelledby="stats-dialog-title" data-stats-fragment="<?= htmlspecialchars($statsFragmentUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
        <div class="admin-stats-dialog-panel">
            <header class="admin-stats-dialog-head">
                <h2 class="admin-stats-dialog-title" id="stats-dialog-title">Your stats</h2>
                <form method="dialog">
                    <button type="submit" class="admin-stats-dialog-close" aria-label="Close">&times;</button>
                </form>
            </header>
            <div class="admin-stats-dialog-body">
                <div class="admin-stats-loading" id="stats-dialog-loading" hidden>
                    <div class="admin-stats-spinner" aria-hidden="true"></div>
                    <p class="admin-stats-loading-text" id="stats-dialog-loading-text">Loading stats…</p>
                </div>
                <div id="stats-dialog-pane" aria-live="polite" aria-busy="false">
                    <?php require __DIR__ . '/../includes/stats_modal_inner.php'; ?>
                </div>
            </div>
            <footer class="admin-stats-dialog-foot">
                <form method="dialog">
                    <button type="submit" class="admin-btn admin-btn-primary">Done</button>
                </form>
            </footer>
        </div>
    </dialog>

    <dialog class="admin-confirm-dialog" id="stats-confirm-dialog" aria-labelledby="stats-confirm-title" aria-describedby="stats-confirm-text">
        <div class="admin-confirm-panel">
            <h3 class="admin-confirm-title" id="stats-confirm-title">Are you sure?</h3>
            <p class="admin-confirm-text" id="stats-confirm-text"></p>
            <div class="admin-confirm-actions">
                <button type="button" class="admin-btn admin-btn-secondary" id="stats-confirm-cancel">Cancel</button>
                <form method="post" action="<?= htmlspecialchars($statsResetAction, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" id="stats-confirm-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
                    <input type="hidden" name="action" id="stats-confirm-action" value="">
                    <input type="hidden" name="link_index" id="stats-confirm-link-index" value="">
                    <button type="submit" class="admin-btn admin-btn-danger">Yes, reset</button>
                </form>
            </div>
        </div>
    </dialog>

    <dialog class="admin-confirm-dialog" id="remove-link-confirm-dialog" aria-labelledby="remove-link-confirm-title" aria-describedby="remove-link-confirm-text">
        <div class="admin-confirm-panel">
            <h3 class="admin-confirm-title" id="remove-link-confirm-title">Remove this link?</h3>
            <p class="admin-confirm-text" id="remove-link-confirm-text"></p>
            <div class="admin-confirm-actions">
                <button type="button" class="admin-btn admin-btn-secondary" id="remove-link-confirm-cancel">Keep link</button>
                <button type="button" class="admin-btn admin-btn-danger" id="remove-link-confirm-remove">Yes, remove</button>
            </div>
        </div>
    </dialog>

    <template id="link-row-template">
        <div class="admin-link-row">
            <input class="admin-input" name="link_label[]" type="text" value="" placeholder="Button text" aria-label="Button text">
            <input class="admin-input" name="link_url[]" type="url" value="" placeholder="https://…" aria-label="Link URL">
            <button type="button" class="admin-btn admin-btn-icon admin-remove-row" title="Remove this link" aria-label="Remove this link">&times;</button>
        </div>
    </template>

    <script src="<?= htmlspecialchars(app_url('assets/admin.js'), ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>" defer></script>
</body>

</html>