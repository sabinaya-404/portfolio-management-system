<?php
$page_title = $page_title ?? 'Dashboard';
$asset_path = $asset_path ?? 'assets/';
$base_path = $base_path ?? '';
$app_name = 'DematLedger';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f7f8fa">
    <link rel="icon" href="<?= htmlspecialchars($asset_path, ENT_QUOTES, 'UTF-8') ?>images/favicon.ico" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($asset_path, ENT_QUOTES, 'UTF-8') ?>images/logo.svg">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($asset_path, ENT_QUOTES, 'UTF-8') ?>images/apple-touch-icon.png">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($asset_path, ENT_QUOTES, 'UTF-8') ?>css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>">

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem("portfolio_theme");
                if (savedTheme === "dark" || savedTheme === "light") {
                    document.documentElement.setAttribute("data-theme", savedTheme);
                }
            } catch (error) {
                // Ignore storage access errors and use the default theme.
            }
        })();
    </script>
</head>
<body class="dashboard-page">

<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
<div class="dashboard-layout">

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main id="main-content" class="dashboard-main">

        <header class="dashboard-header">
            <div class="header-title-group">
                <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-controls="primary-navigation" aria-expanded="false">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="17" x2="21" y2="17"></line>
                    </svg>
                    <span class="visually-hidden">Toggle navigation</span>
                </button>
                <div>
                    <h1><?= htmlspecialchars($page_heading ?? $page_title, ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
            </div>

            <div class="header-actions">
                <div class="user-menu">
                    <button type="button" class="user-profile" id="userMenuBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="userMenu" aria-label="Account menu for <?= htmlspecialchars($current_user_name, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-avatar">
                            <?php if (!empty($current_user["avatar"])): ?>
                                <img src="<?= htmlspecialchars($base_path, ENT_QUOTES, 'UTF-8') ?>avatar.php?u=<?= (int) $current_user["id"] ?>" alt="">
                            <?php else: ?>
                                <?= strtoupper(substr($current_user_name, 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                    </button>

                    <div class="user-dropdown" id="userMenu" role="menu" hidden>
                        <div class="user-menu-head">
                            <div class="user-avatar">
                                <?php if (!empty($current_user["avatar"])): ?>
                                    <img src="<?= htmlspecialchars($base_path, ENT_QUOTES, 'UTF-8') ?>avatar.php?u=<?= (int) $current_user["id"] ?>" alt="">
                                <?php else: ?>
                                    <?= strtoupper(substr($current_user_name, 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <span class="user-menu-id">
                                <span><?= htmlspecialchars($current_user_name, ENT_QUOTES, 'UTF-8') ?></span>
                                <em><?= htmlspecialchars((string) ($current_user["email"] ?? ""), ENT_QUOTES, 'UTF-8') ?></em>
                            </span>
                        </div>
                        <a href="<?= htmlspecialchars($base_path, ENT_QUOTES, 'UTF-8') ?>profile.php" class="user-dropdown-item" role="menuitem">
                            <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            Profile &amp; Security
                        </a>
                        <button type="button" id="themeToggleBtn" class="user-dropdown-item" role="menuitemcheckbox" aria-checked="false" aria-label="Toggle dark mode">
                            <svg id="themeIconSun" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
                                <circle cx="12" cy="12" r="5"></circle>
                                <line x1="12" y1="1" x2="12" y2="3"></line>
                                <line x1="12" y1="21" x2="12" y2="23"></line>
                                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                <line x1="1" y1="12" x2="3" y2="12"></line>
                                <line x1="21" y1="12" x2="23" y2="12"></line>
                                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                            </svg>
                            <svg id="themeIconMoon" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                            <span>Dark mode</span>
                            <span class="theme-switch" aria-hidden="true"><span class="theme-switch-knob"></span></span>
                        </button>
                        <div class="user-dropdown-divider" aria-hidden="true"></div>
                        <form method="post" action="<?= htmlspecialchars($base_path, ENT_QUOTES, 'UTF-8') ?>logout.php" class="logout-form" data-confirm="Are you sure you want to log out of your account?">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="user-dropdown-item user-dropdown-logout" role="menuitem">
                                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
