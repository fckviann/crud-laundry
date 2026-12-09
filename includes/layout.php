<?php
declare(strict_types=1);

function nav_icon(string $name): string
{
    return match ($name) {
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
        'transaksi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>',
        'pelanggan' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'layanan'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
        'laporan'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        'logout'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        'menu'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
        'plus'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
        default     => '',
    };
}

function render_header(string $pageTitle, string $activeNav = '', array $extraScripts = []): void
{
    $user = current_user();
    $role = $user['role'] ?? '';
    $dashboardUrl = $role === 'admin' ? app_url('admin/dashboard.php') : app_url('kasir/dashboard.php');
    $flashes = get_flashes();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
        <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
        <link rel="stylesheet" href="<?= e(app_url('assets/css/print.css')) ?>" media="print">
    </head>
    <body class="lc-body">
        <div class="lc-shell">
            <aside class="lc-sidebar" id="lcSidebar" aria-label="Navigasi utama">
                <div class="lc-brand">
                    <a href="<?= e($dashboardUrl) ?>" class="lc-brand-link">
                        <span class="lc-brand-mark" aria-hidden="true">LC</span>
                        <span class="lc-brand-text"><?= e(APP_NAME) ?></span>
                    </a>
                </div>

                <nav class="lc-nav">
                    <a href="<?= e($dashboardUrl) ?>" class="lc-nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>">
                        <span class="lc-nav-icon"><?= nav_icon('dashboard') ?></span>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?= e(app_url('transaksi/index.php')) ?>" class="lc-nav-item<?= $activeNav === 'transaksi' ? ' is-active' : '' ?>">
                        <span class="lc-nav-icon"><?= nav_icon('transaksi') ?></span>
                        <span>Transaksi</span>
                    </a>
                    <a href="<?= e(app_url('pelanggan/index.php')) ?>" class="lc-nav-item<?= $activeNav === 'pelanggan' ? ' is-active' : '' ?>">
                        <span class="lc-nav-icon"><?= nav_icon('pelanggan') ?></span>
                        <span>Pelanggan</span>
                    </a>
                    <?php if ($role === 'admin'): ?>
                        <a href="<?= e(app_url('layanan/index.php')) ?>" class="lc-nav-item<?= $activeNav === 'layanan' ? ' is-active' : '' ?>">
                            <span class="lc-nav-icon"><?= nav_icon('layanan') ?></span>
                            <span>Layanan</span>
                        </a>
                        <a href="<?= e(app_url('laporan/index.php')) ?>" class="lc-nav-item<?= $activeNav === 'laporan' ? ' is-active' : '' ?>">
                            <span class="lc-nav-icon"><?= nav_icon('laporan') ?></span>
                            <span>Laporan</span>
                        </a>
                    <?php endif; ?>
                </nav>

                <div class="lc-sidebar-footer">
                    <div class="lc-user-meta">
                        <div class="lc-user-name"><?= e($user['username'] ?? '-') ?></div>
                        <div class="lc-user-role"><?= e(ucfirst($role)) ?></div>
                    </div>
                    <form method="post" action="<?= e(app_url('auth/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="lc-logout-btn" title="Keluar">
                            <span class="lc-nav-icon"><?= nav_icon('logout') ?></span>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="lc-backdrop" id="lcBackdrop"></div>

            <div class="lc-main">
                <header class="lc-topbar">
                    <div class="lc-topbar-left">
                        <button type="button" class="lc-menu-toggle" id="lcMenuToggle" aria-label="Buka menu">
                            <?= nav_icon('menu') ?>
                        </button>
                        <h1 class="lc-page-title"><?= e($pageTitle) ?></h1>
                    </div>
                    <div class="lc-topbar-right">
                        <a href="<?= e(app_url('transaksi/create.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
                            <span class="lc-btn-icon"><?= nav_icon('plus') ?></span>
                            <span>Transaksi Baru</span>
                        </a>
                    </div>
                </header>

                <main class="lc-content">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="lc-alert lc-alert-<?= e($flash['type']) ?>" role="alert">
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" class="lc-alert-close" aria-label="Tutup">&times;</button>
                        </div>
                    <?php endforeach; ?>
    <?php
    $GLOBALS['_lc_extra_scripts'] = $extraScripts;
}

function render_footer(): void
{
    $extraScripts = $GLOBALS['_lc_extra_scripts'] ?? [];
    ?>
                </main>
            </div>
        </div>
        <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?= e(app_url($script)) ?>"></script>
        <?php endforeach; ?>
    </body>
    </html>
    <?php
}
