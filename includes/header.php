<?php
/**
 * Shared application header: document head, sidebar and top bar.
 * Include after the page has computed its data.
 *
 * Expected variables (all optional):
 *   $pageTitle, $pageSubtitle, $active, $pageIcon, $topActions (HTML string)
 */

require_once __DIR__ . '/auth.php';

$pageTitle    = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$active       = $active ?? 'dashboard';
$pageIcon     = $pageIcon ?? 'fa-gauge-high';
$topActions   = $topActions ?? '';

$lowStockCount = 0;
if (isset($conn) && $conn instanceof mysqli) {
    $lowRes = $conn->query("SELECT COUNT(*) AS c FROM inventory WHERE stock <= reorder_level");
    if ($lowRes) {
        $lowStockCount = (int) ($lowRes->fetch_assoc()['c'] ?? 0);
    }
}

$navItems = [
    'dashboard' => ['dashboard.php', 'fa-gauge-high', 'Dashboard'],
    'inventory' => ['inventory.php', 'fa-boxes-stacked', 'Inventory'],
    'stock_in'  => ['stock_in.php', 'fa-arrow-down-to-line', 'Stock-In'],
    'stock_out' => ['stock_out.php', 'fa-arrow-up-from-bracket', 'Stock-Out'],
    'menu'      => ['menu.php', 'fa-utensils', 'Menu & Orders'],
    'reports'   => ['reports.php', 'fa-chart-column', 'Reports'],
    'activity'  => ['activity.php', 'fa-clock-rotate-left', 'Activity Log'],
];
$flashes = pull_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · Squid System</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%A6%91%3C/text%3E%3C/svg%3E">
    <meta name="description" content="Squid System — inventory, stock movement and eatery order management.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body class="app-body">

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo"><i class="fa-solid fa-fish-fins"></i></div>
            <div>
                <div class="brand-name">SQUID<span>SYSTEM</span></div>
                <div class="brand-sub">Isle Catch Eatery</div>
            </div>
        </div>

        <nav class="nav-group">
            <div class="nav-label">Operations</div>
            <?php foreach (['dashboard', 'inventory', 'stock_in', 'stock_out', 'menu'] as $key): ?>
                <?php [$href, $icon, $label] = $navItems[$key]; ?>
                <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
                    <i class="fa-solid <?= e($icon) ?>"></i>
                    <span><?= e($label) ?></span>
                    <?php if ($key === 'inventory' && $lowStockCount > 0): ?>
                        <span class="nav-badge"><?= $lowStockCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <div class="nav-label">Insights</div>
            <?php foreach (['reports', 'activity'] as $key): ?>
                <?php [$href, $icon, $label] = $navItems[$key]; ?>
                <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
                    <i class="fa-solid <?= e($icon) ?>"></i>
                    <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="avatar"><?= e(initials($currentUser['name'])) ?></div>
                <div>
                    <strong><?= e($currentUser['name']) ?></strong>
                    <span><?= e($currentUser['role']) ?></span>
                </div>
            </div>
            <a class="logout-link" href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i> Sign out
            </a>
        </div>
    </aside>

    <div class="overlay" id="sidebarOverlay"></div>

    <div class="app-main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-titles">
                <h1><i class="fa-solid <?= e($pageIcon) ?> text-cyan" style="font-size:15px"></i> <?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <div class="topbar-sub"><?= $pageSubtitle ?></div>
                <?php endif; ?>
            </div>
            <div class="topbar-actions">
                <?= $topActions ?>
                <span class="chip-date"><i class="fa-regular fa-calendar"></i> <?= e(date('D, M j, Y')) ?></span>
            </div>
        </header>

        <main class="content">
            <?php if ($flashes): ?>
                <div class="flash-stack" id="flashStack">
                    <?php foreach ($flashes as $f): ?>
                        <?php
                        $type = in_array($f['type'], ['success', 'error', 'info'], true) ? $f['type'] : 'info';
                        $icon = $type === 'success' ? 'fa-circle-check' : ($type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info');
                        ?>
                        <div class="flash flash-<?= e($type) ?>">
                            <i class="fa-solid <?= e($icon) ?>"></i>
                            <span><?= e($f['message']) ?></span>
                            <button type="button" class="flash-close" aria-label="Dismiss">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
