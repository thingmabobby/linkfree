<?php

declare(strict_types=1);

/**
 * Inner content for the stats modal (cards, chart, reset row, table).
 * Expects: $stats from stats_summary_for_site(), $statsLinkMaxClicks (int).
 */

?>
                <div class="admin-stats-cards">
                    <div class="admin-stat-card">
                        <span class="admin-stat-value"><?= (int) $stats['unique_visitors'] ?></span>
                        <span class="admin-stat-label">Different visitors</span>
                    </div>
                    <div class="admin-stat-card">
                        <span class="admin-stat-value"><?= (int) $stats['page_views'] ?></span>
                        <span class="admin-stat-label">Visits to your page</span>
                    </div>
                </div>
                <?php if ($stats['link_unique_clicks'] !== []) { ?>
                    <div class="admin-stats-link-chart" role="region" aria-labelledby="stats-link-chart-title">
                        <h3 class="admin-stats-chart-title" id="stats-link-chart-title">Clicks by link</h3>
                        <ul class="admin-stats-chart-list">
                            <?php foreach ($stats['link_unique_clicks'] as $chartRow) {
                                $chartClicks = (int) $chartRow['unique_clicks'];
                                $chartPct = $statsLinkMaxClicks > 0 ? (int) round(100 * $chartClicks / $statsLinkMaxClicks) : 0;
                                if ($chartClicks > 0 && $chartPct < 1) {
                                    $chartPct = 1;
                                }
                                $chartLabel = $chartRow['label'] !== '' ? $chartRow['label'] : '(no button text)';
                                $chartAria = $chartLabel . ', ' . $chartClicks . ' ' . ($chartClicks === 1 ? 'click' : 'clicks');
                                ?>
                                <li class="admin-stats-chart-row" aria-label="<?= htmlspecialchars($chartAria, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">
                                    <div class="admin-stats-chart-meta">
                                        <span class="admin-stats-chart-label"><?= htmlspecialchars($chartLabel, ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                                        <span class="admin-stats-chart-num"><?= $chartClicks ?></span>
                                    </div>
                                    <div class="admin-stats-chart-track" aria-hidden="true">
                                        <div class="admin-stats-chart-fill" style="width: <?= $chartPct ?>%;"></div>
                                    </div>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>
                <p class="admin-stats-reset-all-wrap">
                    <button type="button" class="admin-btn admin-btn-danger-ghost admin-btn-sm" id="btn-reset-all-stats">Reset all stats</button>
                </p>
                <?php if ($stats['link_unique_clicks'] !== []) { ?>
                    <table class="admin-stats-table">
                        <thead>
                            <tr>
                                <th scope="col">Link</th>
                                <th scope="col" class="admin-stats-num">Clicks</th>
                                <th scope="col" class="admin-stats-action-col"><span class="visually-hidden">Reset</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['link_unique_clicks'] as $row) { ?>
                                <tr>
                                    <td>
                                        <span class="admin-stats-link-label"><?= htmlspecialchars($row['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                                        <span class="admin-stats-link-url"><?= htmlspecialchars($row['url'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?></span>
                                    </td>
                                    <td class="admin-stats-num"><?= (int) $row['unique_clicks'] ?></td>
                                    <td class="admin-stats-action-col">
                                        <button type="button"
                                            class="admin-btn admin-btn-danger-ghost admin-btn-xs"
                                            data-stats-reset-link
                                            data-index="<?= (int) $row['index'] ?>"
                                            data-label="<?= htmlspecialchars($row['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8') ?>">Reset count</button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } else { ?>
                    <p class="admin-stats-empty">Add links below. When people click them, the numbers will show up here.</p>
                <?php } ?>
