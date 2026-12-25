<?php
$page_title = $page_title ?? 'Portfolio Management System';
$asset_path = $asset_path ?? 'assets/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5f8">
    <title><?= htmlspecialchars($page_title) ?> | Portfolio Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($asset_path) ?>css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>">

    <script>
        try {
            const savedTheme = localStorage.getItem("portfolio_theme");
            if (savedTheme === "dark" || savedTheme === "light") {
                document.documentElement.setAttribute("data-theme", savedTheme);
            }
        } catch (error) {
            
        }
    </script>
</head>
<body class="dashboard-page">

<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="dashboard-layout">

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <main id="main-content" class="dashboard-main">
        
        <header class="dashboard-header">
            <div>
                <h1><?= htmlspecialchars($page_heading ?? $page_title) ?></h1>
            </div>

            <div class="header-actions">
                <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-controls="primary-navigation" aria-expanded="false">
                    <span class="visually-hidden">Toggle navigation</span>
                    <span aria-hidden="true">Menu</span>
                </button>

                <button type="button" id="themeToggleBtn" class="theme-toggle-btn" aria-label="Toggle theme" aria-pressed="false">
                    <svg id="themeIconSun" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="display: none;">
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
                    <svg id="themeIconMoon" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                    <span id="themeToggleText">Dark</span>
                </button>

                <div class="user-profile">
                    <div class="user-avatar">
                        <?php if (!empty($current_user["avatar"])): ?>
                            <img src="<?= htmlspecialchars($base_path ?? '', ENT_QUOTES, 'UTF-8') ?>avatar.php?u=<?= (int) $current_user["id"] ?>" alt="">
                        <?php else: ?>
                            <?= htmlspecialchars(mb_strtoupper(mb_substr($current_user_name, 0, 1, "UTF-8"), "UTF-8"), ENT_QUOTES, "UTF-8") ?>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <strong><?= htmlspecialchars($current_user_name) ?></strong>
                        <span><?= ucfirst(htmlspecialchars($current_user_role)) ?></span>
                    </div>
                </div>
            </div>
        </header>