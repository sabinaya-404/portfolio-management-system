<?php
$active_page = $active_page ?? 'dashboard';
$base_path = $base_path ?? '';
?>
<aside class="sidebar" aria-label="Primary navigation">
    <div class="sidebar-brand">
        <div class="brand-icon">P</div>
        <div>
            <h2>Portfolio</h2>
            <span>Manager</span>
        </div>
        <button type="button" class="mobile-nav-close" id="mobileNavClose" aria-label="Close navigation">×</button>
    </div>

    <nav class="sidebar-nav" id="primary-navigation">
        <div class="nav-group">
            <p class="nav-title">Workspace</p>

        <a href="<?= $base_path ?>dashboard.php" class="nav-link <?= ($active_page === 'dashboard') ? 'active' : '' ?>"<?= ($active_page === 'dashboard') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                <polyline points="9 22 9 12 15 12 15 22"/>
            </svg>
            Dashboard
        </a>

        <a href="<?= $base_path ?>my_demat.php" class="nav-link <?= ($active_page === 'demat') ? 'active' : '' ?>"<?= ($active_page === 'demat') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="14" x="2" y="5" rx="2"/>
                <line x1="2" x2="22" y1="10" y2="10"/>
            </svg>
            My Demat
        </a>

        <a href="<?= $base_path ?>holdings.php" class="nav-link <?= ($active_page === 'holdings') ? 'active' : '' ?>"<?= ($active_page === 'holdings') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
            Holdings
        </a>

        <a href="<?= $base_path ?>companies.php" class="nav-link <?= ($active_page === 'companies') ? 'active' : '' ?>"<?= ($active_page === 'companies') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                <path d="M9 22v-4h6v4M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>
            </svg>
            Companies
        </a>

        </div>

        <?php if (($current_user_role ?? '') === 'admin'): ?>
            <div class="nav-group nav-group-admin">
            <p class="nav-title">Administration</p>
            <a href="<?= $base_path ?>admin/dashboard.php" class="nav-link <?= ($active_page === 'admin-dashboard') ? 'active' : '' ?>"<?= ($active_page === 'admin-dashboard') ? ' aria-current="page"' : '' ?>>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="7" height="9" x="3" y="3" rx="1"/>
                    <rect width="7" height="5" x="14" y="3" rx="1"/>
                    <rect width="7" height="9" x="14" y="12" rx="1"/>
                    <rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                Admin Panel
            </a>
            <a href="<?= $base_path ?>admin/companies.php" class="nav-link <?= ($active_page === 'admin-companies') ? 'active' : '' ?>"<?= ($active_page === 'admin-companies') ? ' aria-current="page"' : '' ?>>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="16" height="20" x="4" y="2" rx="2" ry="2"/>
                    <path d="M9 22v-4h6v4M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>
                </svg>
                Manage Companies
            </a>
            <a href="<?= $base_path ?>admin/news.php" class="nav-link <?= ($active_page === 'admin-news' || $active_page === 'admin-rss-importer') ? 'active' : '' ?>"<?= ($active_page === 'admin-news') ? ' aria-current="page"' : '' ?>>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/>
                    <path d="M18 14h-8M15 18h-5M10 6h8v4h-8V6Z"/>
                </svg>
                Manage IPO &amp; News
            </a>
            <a href="<?= $base_path ?>admin/users.php" class="nav-link <?= ($active_page === 'admin-users') ? 'active' : '' ?>"<?= ($active_page === 'admin-users') ? ' aria-current="page"' : '' ?>>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                Manage Users
            </a>
            <a href="<?= $base_path ?>admin/reports.php" class="nav-link <?= ($active_page === 'admin-reports') ? 'active' : '' ?>"<?= ($active_page === 'admin-reports') ? ' aria-current="page"' : '' ?>>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3v18h18"/>
                    <path d="M18 17V9"/>
                    <path d="M13 17V5"/>
                    <path d="M8 17v-3"/>
                </svg>
                Reports
            </a>
            </div>
        <?php endif; ?>

        <a href="<?= $base_path ?>ipo-news.php" class="nav-link <?= ($active_page === 'ipo') ? 'active' : '' ?>"<?= ($active_page === 'ipo') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/>
                <path d="M18 14h-8M15 18h-5M10 6h8v4h-8V6Z"/>
            </svg>
            IPO News
        </a>

        <a href="<?= $base_path ?>profile.php" class="nav-link <?= ($active_page === 'profile') ? 'active' : '' ?>"<?= ($active_page === 'profile') ? ' aria-current="page"' : '' ?>>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
            Profile &amp; Security
        </a>
    </nav>

    <div class="sidebar-bottom">
        <form method="post" action="<?= $base_path ?>logout.php" class="logout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="nav-link logout-link">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
                Logout
            </button>
        </form>
    </div>
</aside>