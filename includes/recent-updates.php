<section class="dashboard-card update-panel animate-in" aria-labelledby="updates-heading">
    <div class="card-header">
        <div>
            <h3 id="updates-heading">Recent IPO and news</h3>
        </div>
        <a href="ipo-news.php" class="view-link">View all</a>
    </div>
    <?php if (!$recent_updates): ?>
        <div class="empty-state compact-empty"><p>No published updates yet.</p></div>
    <?php else: ?>
        <div class="update-list">
            <?php foreach ($recent_updates as $update): ?>
                <a href="ipo-news.php" class="update-row">
                    <span class="update-type <?= $update["type"] === "ipo" ? "update-type-ipo" : "update-type-news" ?>"><?= htmlspecialchars(strtoupper((string) $update["type"]), ENT_QUOTES, 'UTF-8') ?></span>
                    <strong><?= htmlspecialchars((string) $update["title"], ENT_QUOTES, 'UTF-8') ?></strong>
                    <time datetime="<?= htmlspecialchars((string) $update["publication_date"], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date("d M", strtotime((string) $update["publication_date"])), ENT_QUOTES, 'UTF-8') ?><?= !empty($update["created_at"]) ? " &middot; " . htmlspecialchars(date("g:i A", strtotime((string) $update["created_at"])), ENT_QUOTES, 'UTF-8') : "" ?></time>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
