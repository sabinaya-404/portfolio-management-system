<?php
require_once "includes/auth.php";
require_once "config/database.php";

$search = trim((string) ($_GET["search"] ?? ""));
$status = (string) ($_GET["status"] ?? "");
$allowed_statuses = ["active", "inactive"];

if (!in_array($status, $allowed_statuses, true)) {
    $status = "";
}

$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "(company_name LIKE ? ESCAPE '!' OR symbol LIKE ? ESCAPE '!' OR sector LIKE ? ESCAPE '!')";
    $search_term = like_term($search);
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

if ($status !== "") {
    $conditions[] = "status = ?";
    $params[] = $status;
    $types .= "s";
}

$where = $conditions ? " WHERE " . implode(" AND ", $conditions) : "";

$count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM companies" . $where);
if ($types !== "") {
    $bind_params = [$types];
    foreach ($params as $key => &$param) {
        $bind_params[] = &$param;
    }
    call_user_func_array([$count_stmt, "bind_param"], $bind_params);
}
$count_stmt->execute();
$total_companies = (int) $count_stmt->get_result()->fetch_assoc()["total"];
$count_stmt->close();

$per_page = 25;
$total_pages = max(1, (int) ceil($total_companies / $per_page));
$page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 1;
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$query = "SELECT id, company_name, symbol, sector, current_price, status
          FROM companies" . $where . " ORDER BY company_name ASC, symbol ASC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$bind_params = [$types];
foreach ($params as $key => &$param) {
    $bind_params[] = &$param;
}
call_user_func_array([$stmt, "bind_param"], $bind_params);
$stmt->execute();
$companies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = "Companies";
$page_heading = "Listed Companies";
$active_page = "companies";

require_once "includes/header.php";
?>

<section class="dashboard-card open-panel directory-panel" aria-labelledby="companies-heading">
    <div class="card-header">
        <div>
            <h2 id="companies-heading">Companies</h2>
        </div>
        <span class="muted-cell"><?= number_format($total_companies) ?> result<?= $total_companies === 1 ? "" : "s" ?> · Page <?= $page ?> of <?= $total_pages ?></span>
    </div>

    <form method="get" class="filter-bar">
        <label for="company-search">Search companies</label>
        <label for="company-status">Status</label>
        <span aria-hidden="true"></span>
        <input
            id="company-search"
            name="search"
            type="search"
            value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
            placeholder="Name, symbol, or sector"
        >
        <select id="company-status" name="status">
            <option value="">All statuses</option>
            <option value="active" <?= $status === "active" ? "selected" : "" ?>>Active</option>
            <option value="inactive" <?= $status === "inactive" ? "selected" : "" ?>>Inactive</option>
        </select>
        <button type="submit" class="primary-button">Filter</button>
    </form>

    <?php if (!$companies): ?>
        <div class="empty-state">
            <h4>No companies found</h4>
            <p>Try a different search term or status filter.</p>
        </div>
    <?php else: ?>
        <div class="holdings-table-wrap">
            <table class="holdings-table">
                <caption class="visually-hidden">Listed companies and current prices</caption>
                <thead>
                    <tr>
                        <th scope="col">Symbol</th>
                        <th scope="col">Company</th>
                        <th scope="col">Sector</th>
                        <th scope="col" class="numeric-cell">Current price</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($companies as $company): ?>
                        <tr>
                            <th scope="row"><?= htmlspecialchars($company["symbol"], ENT_QUOTES, "UTF-8") ?></th>
                            <td><?= htmlspecialchars($company["company_name"], ENT_QUOTES, "UTF-8") ?></td>
                            <td class="muted-cell"><?= htmlspecialchars($company["sector"], ENT_QUOTES, "UTF-8") ?></td>
                            <td class="numeric-cell">Rs. <?= number_format((float) $company["current_price"], 2) ?></td>
                            <td>
                                <span
                                    class="status-badge <?= $company["status"] === "inactive" ? "status-danger" : "" ?>"
                                >
                                    <?= htmlspecialchars(ucfirst($company["status"]), ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Companies pages">
            <?php if ($page > 1): ?>
                <a class="action-link" href="companies.php?<?= htmlspecialchars(http_build_query(["search" => $search, "status" => $status, "page" => $page - 1]), ENT_QUOTES, "UTF-8") ?>">Previous</a>
            <?php endif; ?>
            <span class="muted-cell">Page <?= $page ?> of <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a class="action-link" href="companies.php?<?= htmlspecialchars(http_build_query(["search" => $search, "status" => $status, "page" => $page + 1]), ENT_QUOTES, "UTF-8") ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php require_once "includes/footer.php"; ?>
