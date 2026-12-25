<?php
require_once "includes/auth.php";
require_once "config/database.php";

$type = (string) ($_GET["type"] ?? "");
if (!in_array($type, ["ipo", "news"], true)) {
    $type = "";
}

$where = "status = 'published'";
$params = [];
$types = "";
if ($type !== "") {
    $where .= " AND type = ?";
    $params[] = $type;
    $types .= "s";
}

$count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM ipo_news WHERE " . $where);
if ($types !== "") {
    $count_stmt->bind_param($types, $params[0]);
}
$count_stmt->execute();
$total_entries = (int) $count_stmt->get_result()->fetch_assoc()["total"];
$count_stmt->close();

$per_page = 10;
$total_pages = max(1, (int) ceil($total_entries / $per_page));
$page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 1;
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$query = "SELECT id, type, title, content, publication_date, source_url
          FROM ipo_news WHERE " . $where . " ORDER BY publication_date DESC, id DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
if ($types !== "") {
    $stmt->bind_param($types . "ii", $params[0], $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = "IPO & News";
$page_heading = "IPO & News";
$active_page = "ipo";
require_once "includes/header.php";
?>
<section class="dashboard-card open-panel editorial-panel" aria-labelledby="ipo-news-heading">
    <div class="card-header">
        <div><h2 id="ipo-news-heading">IPO & News</h2></div>
        <form method="get"><label class="visually-hidden" for="content-type">Filter by type</label><select id="content-type" name="type" onchange="this.form.submit()"><option value="">All updates</option><option value="ipo" <?= $type === "ipo" ? "selected" : "" ?>>IPO</option><option value="news" <?= $type === "news" ? "selected" : "" ?>>News</option></select></form>
    </div>
    <?php if (!$entries): ?>
        <div class="empty-state"><h3>No published updates</h3><p>Published IPO and news information will appear here when an administrator adds it.</p></div>
    <?php else: ?>
        <div class="editorial-timeline">
        <?php foreach ($entries as $entry): ?>
            <article class="content-entry timeline-entry">
                <time class="timeline-date" datetime="<?= htmlspecialchars($entry["publication_date"], ENT_QUOTES, "UTF-8") ?>"><strong><?= htmlspecialchars(date("d", strtotime($entry["publication_date"])), ENT_QUOTES, "UTF-8") ?></strong><span><?= htmlspecialchars(date("M Y", strtotime($entry["publication_date"])), ENT_QUOTES, "UTF-8") ?></span></time>
                <div class="content-entry-header"><div><span class="status-badge <?= $entry["type"] === "ipo" ? "update-type-ipo" : "update-type-news" ?>"><?= htmlspecialchars(strtoupper($entry["type"]), ENT_QUOTES, "UTF-8") ?></span><h3><?= htmlspecialchars($entry["title"], ENT_QUOTES, "UTF-8") ?></h3></div></div>
                <p class="content-entry-body"><?= nl2br(htmlspecialchars($entry["content"], ENT_QUOTES, "UTF-8")) ?></p>
                <?php if (!empty($entry["source_url"])): ?><p><a class="view-link" href="<?= htmlspecialchars($entry["source_url"], ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener noreferrer">View source</a></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="News pages">
            <?php if ($page > 1): ?>
                <a class="action-link" href="ipo-news.php?<?= htmlspecialchars(http_build_query(["type" => $type, "page" => $page - 1]), ENT_QUOTES, "UTF-8") ?>">Previous</a>
            <?php endif; ?>
            <span class="muted-cell">Page <?= $page ?> of <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a class="action-link" href="ipo-news.php?<?= htmlspecialchars(http_build_query(["type" => $type, "page" => $page + 1]), ENT_QUOTES, "UTF-8") ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require_once "includes/footer.php"; ?>