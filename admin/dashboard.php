<?php
require_once "../includes/admin-auth.php";

$company_count = 0;
$active_company_count = 0;
$count_result = $conn->query(
    "SELECT COUNT(*) AS total, SUM(status = 'active') AS active_total
     FROM companies"
);
if ($count_result) {
    $counts = $count_result->fetch_assoc();
    $company_count = (int) ($counts["total"] ?? 0);
    $active_company_count = (int) ($counts["active_total"] ?? 0);
}

$page_title = "Admin Dashboard";
$page_category = "ADMIN";
$page_heading = "Admin Dashboard";
$active_page = "admin-dashboard";

require_once "../includes/header.php";
?>
<section class="summary-strip summary-strip--3" aria-label="Company summary">
    <div class="summary-stat">
        <span>Total companies</span>
        <strong><?= number_format($company_count) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Active companies</span>
        <strong><?= number_format($active_company_count) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Inactive companies</span>
        <strong><?= number_format($company_count - $active_company_count) ?></strong>
    </div>
</section>

<section class="dashboard-card open-panel admin-workspace" aria-labelledby="admin-actions-heading">
    <div class="card-header">
        <div>
            <p class="section-kicker">Administration</p>
            <h2 id="admin-actions-heading">Workspace tools</h2>
        </div>
    </div>
    <p class="muted-cell admin-description">
        Manage the company directory, publish updates, and review the accounts stored in the system.
    </p>
    <nav class="admin-menu" aria-label="Administration">
        <a href="companies.php">
            <strong>Companies</strong>
            <span>Add, edit or deactivate listed companies</span>
            <span class="admin-menu-arrow" aria-hidden="true">&rarr;</span>
        </a>
        <a href="news.php">
            <strong>IPO and news</strong>
            <span>Publish, edit or remove market updates</span>
            <span class="admin-menu-arrow" aria-hidden="true">&rarr;</span>
        </a>
        <a href="rss-importer.php">
            <strong>RSS importer</strong>
            <span>Pull headlines from an approved feed</span>
            <span class="admin-menu-arrow" aria-hidden="true">&rarr;</span>
        </a>
        <a href="users.php">
            <strong>Users</strong>
            <span>Search registered accounts and roles</span>
            <span class="admin-menu-arrow" aria-hidden="true">&rarr;</span>
        </a>
        <a href="reports.php">
            <strong>Reports</strong>
            <span>Review portfolio totals across users</span>
            <span class="admin-menu-arrow" aria-hidden="true">&rarr;</span>
        </a>
    </nav>
</section>

<?php require_once "../includes/footer.php"; ?>