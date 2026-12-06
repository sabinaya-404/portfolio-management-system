<?php
require_once "includes/auth.php";
require_once "config/database.php";

$stmt = $conn->prepare(
    "SELECT d.id, d.account_name, d.account_holder, d.broker_name, d.boid, d.created_at,
            COUNT(h.id) AS position_count
     FROM demat_accounts AS d
     LEFT JOIN holdings AS h ON h.demat_id = d.id
     WHERE d.user_id = ?
     GROUP BY d.id, d.account_name, d.account_holder, d.broker_name, d.boid, d.created_at
     ORDER BY d.created_at DESC, d.id DESC"
);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$result = $stmt->get_result();
$demat_count = $result->num_rows;

$flash_success = $_SESSION["flash_success"] ?? "";
$flash_error = $_SESSION["flash_error"] ?? "";
unset($_SESSION["flash_success"], $_SESSION["flash_error"]);

$page_title = "My demat accounts";
$page_category = "PORTFOLIO";
$page_heading = "Demat Accounts";
$active_page = "demat";

require_once "includes/header.php";
?>

<?php if ($flash_success !== ""): ?>
    <div class="alert alert-success" role="status" aria-live="polite">
        <span><?= htmlspecialchars($flash_success, ENT_QUOTES, 'UTF-8') ?></span>
        <button type="button" class="alert-dismiss" aria-label="Dismiss notice">&times;</button>
    </div>
<?php endif; ?>

<?php if ($flash_error !== ""): ?>
    <div class="alert alert-error" role="alert" aria-live="polite">
        <span><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></span>
        <button type="button" class="alert-dismiss" aria-label="Dismiss notice">&times;</button>
    </div>
<?php endif; ?>

<?php if ($demat_count > 0): ?>
<div class="page-toolbar animate-in">
    <div class="search-field">
        <label class="visually-hidden" for="dematSearchInput">Search demat accounts</label>
        <input
            type="text"
            id="dematSearchInput"
            name="demat_search"
            autocomplete="off"
            placeholder="Search by name, broker, or BOID"
        >
        <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8" stroke-width="2"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"/>
        </svg>
    </div>

    <a href="add_demat.php" class="primary-button">Add demat account</a>
</div>
<?php endif; ?>

<?php if ($demat_count === 0): ?>
    <div class="empty-state animate-in">
        <h4>No demat accounts yet</h4>
        <p>Add a demat account to start recording holdings for it.</p>
        <a href="add_demat.php" class="primary-button">Add demat account</a>
    </div>
<?php else: ?>
    <section class="dashboard-card animate-in" aria-labelledby="demat-register-heading">
        <div class="card-header">
            <div>
                <h2 id="demat-register-heading">Accounts on file</h2>
            </div>
            <span class="muted-cell"><?= number_format($demat_count) ?> account<?= $demat_count === 1 ? '' : 's' ?></span>
        </div>

        <div class="holdings-table-wrap">
            <table class="data-table demat-list-table" data-paginate data-page-size="8">
                <caption class="visually-hidden">Demat accounts on file</caption>
                <thead>
                    <tr>
                        <th scope="col" class="index-cell">#</th>
                        <th scope="col">Account</th>
                        <th scope="col">Holder</th>
                        <th scope="col">Broker</th>
                        <th scope="col">BOID</th>
                        <th scope="col" class="numeric-cell">Positions</th>
                        <th scope="col" class="numeric-cell">Actions</th>
                    </tr>
                </thead>
                <tbody id="dematGrid">
                    <?php $account_index = 0; while ($demat = $result->fetch_assoc()): $account_index++; ?>
                        <tr class="demat-search-item" data-search="<?= htmlspecialchars(strtolower($demat['account_name'] . ' ' . $demat['account_holder'] . ' ' . $demat['broker_name'] . ' ' . $demat['boid']), ENT_QUOTES, 'UTF-8') ?>">
                            <td class="index-cell"><?= str_pad((string) $account_index, 2, "0", STR_PAD_LEFT) ?></td>
                            <th scope="row"><?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, 'UTF-8') ?></th>
                            <td><?= htmlspecialchars((string) $demat["account_holder"], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="muted-cell"><?= htmlspecialchars((string) $demat["broker_name"], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="boid-badge"><?= htmlspecialchars((string) $demat["boid"], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="numeric-cell muted-cell"><?= number_format((int) $demat["position_count"]) ?></td>
                            <td class="numeric-cell">
                                <div class="row-actions icon-actions">
                                    <a href="holdings.php?demat_id=<?= (int) $demat["id"] ?>" class="icon-action" title="View holdings" aria-label="View holdings for <?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, 'UTF-8') ?>">
                                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.2 15.9A10 10 0 1 1 8 2.8"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                                    </a>
                                    <a href="edit_demat.php?id=<?= (int) $demat["id"] ?>" class="icon-action" title="Edit account" aria-label="Edit <?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, 'UTF-8') ?>">
                                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                    </a>
                                    <form method="POST" action="delete_demat.php" class="inline-form" data-confirm="Delete &quot;<?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, 'UTF-8') ?>&quot;? All holdings recorded under it will also be removed.">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int) $demat["id"] ?>">
                                        <button type="submit" class="icon-action icon-action-danger" title="Delete account" aria-label="Delete <?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, 'UTF-8') ?>">
                                            <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div id="noSearchResults" class="empty-state" hidden>
        <h4>No matching accounts</h4>
        <p>Try a different name, broker, or BOID.</p>
    </div>
<?php endif; ?>
<?php $result->free(); $stmt->close(); ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var searchInput = document.getElementById("dematSearchInput");
    var cards = Array.prototype.slice.call(document.querySelectorAll(".demat-search-item")).map(function (card) {
        return { element: card, searchData: (card.getAttribute("data-search") || "").toLowerCase() };
    });
    var noResults = document.getElementById("noSearchResults");
    var filterFrame = null;

    if (!searchInput) return;

    searchInput.addEventListener("input", function () {
        var query = this.value.toLowerCase().trim();

        if (filterFrame !== null) {
            cancelAnimationFrame(filterFrame);
        }

        filterFrame = requestAnimationFrame(function () {
            var visibleCount = 0;

            cards.forEach(function (card) {
                var isVisible = query === "" || card.searchData.indexOf(query) !== -1;
                card.element.hidden = !isVisible;
                if (isVisible) visibleCount++;
            });

            if (noResults) {
                noResults.hidden = !(cards.length > 0 && visibleCount === 0);
            }
            filterFrame = null;
        });
    });
});
</script>

<?php require_once "includes/footer.php"; ?>
