<?php
require_once __DIR__ . "/includes/session.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="assets/images/favicon.ico" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="assets/images/logo.svg">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">
    <script>document.documentElement.classList.add("js");</script>
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Portfolio Manager - record demat accounts, holdings, and portfolio totals in one place.">
    <title>Portfolio Manager | Demat portfolio records</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/landing.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/landing.css') ?>">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="site-header" role="banner">
    <div class="header-inner">
        <a href="#home" class="logo" aria-label="Portfolio Manager home">
            <img class="logo-img" src="assets/images/logo.svg" alt="" width="32" height="32">
            <span class="logo-name">Portfolio Manager</span>
        </a>

        <button class="menu-toggle" id="menuBtn" type="button" aria-expanded="false" aria-controls="siteNav" aria-label="Toggle navigation">
            <svg class="menu-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
            <svg class="menu-icon-open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <line x1="3" y1="7" x2="21" y2="7"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="17" x2="21" y2="17"></line>
            </svg>
        </button>

        <nav class="nav" role="navigation" aria-label="Primary navigation">
            <ul class="nav-links" id="siteNav">
                <li><a href="#features">Features</a></li>
                <li><a href="#how-it-works">How it works</a></li>
                <li><a href="#about">About</a></li>
            </ul>

            <div class="nav-actions">
                <a href="login.php" class="btn btn-quiet">Sign in</a>
                <a href="register.php" class="btn btn-primary">Create account</a>
            </div>
        </nav>
    </div>
</header>

<main id="main-content" class="landing-page" role="main">

<section class="hero" id="home" aria-labelledby="hero-heading">
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="hero-eyebrow">Personal Demat &amp; Holdings Ledger</p>
            <h1 id="hero-heading">Keep demat and holdings records in one place.</h1>
            <p class="hero-text">Record your demat accounts and holdings, and track invested amount, market value, and profit or loss from stored company prices.</p>
            <p class="hero-actions">
                <a href="register.php" class="btn btn-primary">Create an account</a>
                <a href="login.php" class="btn btn-quiet">Sign in</a>
            </p>
        </div>

        <aside class="hero-preview" aria-label="Portfolio Manager record preview (illustrative data)">
            <div class="ledger-head">
                <span>Portfolio Record</span>
                <span class="ledger-badge">Illustrative data</span>
            </div>
            <div class="ledger-summary">
                <div>
                    <span class="ledger-label">Demat accounts</span>
                    <strong>2</strong>
                </div>
                <div>
                    <span class="ledger-label">Holdings</span>
                    <strong>3 records</strong>
                </div>
                <div>
                    <span class="ledger-label">Total invested</span>
                    <strong>Rs. 72,500</strong>
                </div>
            </div>
            <div class="ledger-row ledger-row-head" aria-hidden="true">
                <span>Company</span><span>Qty</span><span>Invested</span>
            </div>
            <div class="ledger-row">
                <span>DALPHA</span><span>100</span><span>Rs. 40,000</span>
            </div>
            <div class="ledger-row">
                <span>DBETA</span><span>50</span><span>Rs. 15,000</span>
            </div>
            <div class="ledger-row">
                <span>DGAMMA</span><span>25</span><span>Rs. 17,500</span>
            </div>
            <div class="ledger-total">
                <span>Total invested</span>
                <strong>Rs. 72,500</strong>
            </div>
        </aside>
    </div>
</section>

<section class="section reveal" id="features" aria-labelledby="features-heading">
    <div class="container">
        <div class="section-head">
            <h2 id="features-heading">What it stores</h2>
        </div>
        <div class="feature-grid">
            <article class="feature-item">
                <span class="feature-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="11" r="2"/><path d="M5.5 17c.6-1.4 1.7-2 3-2s2.4.6 3 2"/><path d="M14 9h4M14 13h4"/></svg></span>
                <h3>Demat accounts</h3>
                <p>Broker, account holder, and the 16-digit BOID for each account you hold.</p>
            </article>
            <article class="feature-item">
                <span class="feature-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l9 5-9 5-9-5 9-5Z"/><path d="M3 13l9 5 9-5"/></svg></span>
                <h3>Holdings</h3>
                <p>Company, quantity, and purchase price. One clean position per company per account.</p>
            </article>
            <article class="feature-item">
                <span class="feature-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.2 15.9A10 10 0 1 1 8 2.8"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg></span>
                <h3>Totals &amp; CSV export</h3>
                <p>Invested amount, market value, sector exposure, and profit or loss calculated from stored prices.</p>
            </article>
            <article class="feature-item">
                <span class="feature-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="15" height="14" rx="2"/><path d="M18 9h2a1 1 0 0 1 1 1v7a2 2 0 0 1-2 2H6"/><path d="M7 9h7M7 13h7M7 17h7"/></svg></span>
                <h3>Market updates</h3>
                <p>IPO and news items published by an administrator, with source links and dates attached.</p>
            </article>
        </div>
    </div>
</section>

<section class="section reveal" id="how-it-works" aria-labelledby="how-heading">
    <div class="container">
        <div class="section-head">
            <h2 id="how-heading">How it works</h2>
        </div>
        <div class="steps-grid">
            <article class="step-item">
                <span class="step-num" aria-hidden="true">01</span>
                <h3>Create an account</h3>
                <p>Register with your name, email, and a strong password. Nothing else is required.</p>
            </article>
            <article class="step-item">
                <span class="step-num" aria-hidden="true">02</span>
                <h3>Add a demat account</h3>
                <p>Save the broker, holder name, and 16-digit BOID. Add as many accounts as you hold.</p>
            </article>
            <article class="step-item">
                <span class="step-num" aria-hidden="true">03</span>
                <h3>Record holdings</h3>
                <p>For each company, enter the quantity and purchase price. Totals and allocation update immediately.</p>
            </article>
        </div>
    </div>
</section>

<section class="section reveal" id="about" aria-labelledby="about-heading">
    <div class="container about-grid">
        <div class="about-copy">
            <h2 id="about-heading">About Portfolio Manager</h2>
            <p>Portfolio Manager is a local-first portfolio and demat tracker for personal record keeping. Record your accounts and holdings once, and your totals stay organized across accounts.</p>
            <p>Prices are saved in the system, so figures reflect your last stored prices. There is no live market feed and no trading connection, just a private record of what you own.</p>
        </div>

        <div class="facts-card">
            <dl class="facts">
                <div>
                    <dt>Stack</dt>
                    <dd>PHP &amp; MySQL / MariaDB</dd>
                </div>
                <div>
                    <dt>Access</dt>
                    <dd>User &amp; administrator roles</dd>
                </div>
                <div>
                    <dt>Prices</dt>
                    <dd>Stored in system, not streamed</dd>
                </div>
                <div>
                    <dt>Export</dt>
                    <dd>CSV download for holdings &amp; reports</dd>
                </div>
            </dl>
        </div>
    </div>
</section>

</main>

<footer class="site-footer reveal" role="contentinfo">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="#home" class="logo" aria-label="Portfolio Manager home">
                <img class="logo-img" src="assets/images/logo.svg" alt="" width="30" height="30">
                <span class="logo-name">Portfolio Manager</span>
            </a>
            <p class="footer-desc">A simple ledger for demat accounts and holdings. Prices are entered and stored in the app.</p>
        </div>

        <div class="footer-meta">
            <p>&copy; <?= date("Y") ?> Portfolio Manager</p>
            <p>Personal record keeping only. Not a trading platform.</p>
            <p><a href="#home">Back to top</a></p>
        </div>
    </div>
</footer>

<script src="assets/js/landing.js?v=<?= (int) @filemtime(__DIR__ . '/assets/js/landing.js') ?>" defer></script>
</body>
</html>
