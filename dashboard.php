<?php
require_once "includes/auth.php";
require_once "config/database.php";

function format_npr(float $amount): string
{
    $negative = $amount < 0;
    $amount = abs($amount);
    $whole = (int) floor($amount);
    $cents = (int) round(($amount - $whole) * 100);
    if ($cents === 100) {
        $whole++;
        $cents = 0;
    }
    $digits = (string) $whole;
    if (strlen($digits) > 3) {
        $last_three = substr($digits, -3);
        $rest = substr($digits, 0, -3);
        $groups = [];
        while (strlen($rest) > 2) {
            array_unshift($groups, substr($rest, -2));
            $rest = substr($rest, 0, -2);
        }
        if ($rest !== "") {
            array_unshift($groups, $rest);
        }
        $digits = implode(",", $groups) . "," . $last_three;
    }
    return ($negative ? "-" : "") . $digits . "." . str_pad((string) $cents, 2, "0", STR_PAD_LEFT);
}

$stmt = $conn->prepare(
    "SELECT d.id, d.account_name, d.account_holder, d.broker_name, d.boid,
            (SELECT COUNT(*) FROM demat_accounts WHERE user_id = ?) AS total_count,
            COALESCE(SUM(CASE WHEN c.id IS NOT NULL THEN h.quantity * COALESCE(h.purchase_price, 0) ELSE 0 END), 0) AS invested_value,
            COALESCE(SUM(h.quantity * c.current_price), 0) AS market_value
     FROM demat_accounts AS d
     LEFT JOIN holdings AS h ON h.demat_id = d.id
     LEFT JOIN companies AS c ON c.id = h.company_id AND c.status = 'active'
     WHERE d.user_id = ?
     GROUP BY d.id, d.account_name, d.account_holder, d.broker_name, d.boid
     ORDER BY d.created_at DESC, d.id DESC
     LIMIT 10"
);
$stmt->bind_param("ii", $current_user_id, $current_user_id);
$stmt->execute();
$demat_accounts = $stmt->get_result();
$demat_rows = $demat_accounts->fetch_all(MYSQLI_ASSOC);
$demat_count = $demat_rows ? (int) $demat_rows[0]["total_count"] : 0;
$stmt->close();

$allocation_stmt = $conn->prepare(
    "SELECT c.symbol, c.company_name, c.sector,
            SUM(h.quantity) AS total_quantity,
            SUM(h.quantity * c.current_price) AS market_value,
            SUM(h.quantity * COALESCE(h.purchase_price, 0)) AS invested_value
     FROM holdings AS h
     INNER JOIN demat_accounts AS d ON d.id = h.demat_id
     INNER JOIN companies AS c ON c.id = h.company_id AND c.status = 'active'
     WHERE d.user_id = ?
     GROUP BY c.id, c.symbol, c.company_name, c.sector
     ORDER BY market_value DESC, c.symbol ASC"
);
$allocation_stmt->bind_param("i", $current_user_id);
$allocation_stmt->execute();
$allocation_rows = $allocation_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$allocation_stmt->close();

$portfolio_value = 0.0;
$max_allocation_value = 0.0;
$sector_totals = [];
foreach ($allocation_rows as $allocation_row) {
    $row_value = (float) $allocation_row["market_value"];
    $portfolio_value += $row_value;
    $max_allocation_value = max($max_allocation_value, $row_value);
    $sector_name = (string) ($allocation_row["sector"] ?: "Other");
    $sector_totals[$sector_name] = ($sector_totals[$sector_name] ?? 0.0) + $row_value;
}
arsort($sector_totals);

$invested_stmt = $conn->prepare(
    "SELECT COALESCE(SUM(h.quantity * h.purchase_price), 0) AS total_invested
     FROM holdings AS h
     INNER JOIN demat_accounts AS d ON d.id = h.demat_id
     INNER JOIN companies AS c ON c.id = h.company_id AND c.status = 'active'
     WHERE d.user_id = ?"
);
$invested_stmt->bind_param("i", $current_user_id);
$invested_stmt->execute();
$invested_result = $invested_stmt->get_result()->fetch_assoc();
$total_invested = (float) ($invested_result["total_invested"] ?? 0);
$invested_stmt->close();

$total_profit_loss = $portfolio_value - $total_invested;
$roi_percent = $total_invested > 0 ? ($total_profit_loss / $total_invested) * 100 : 0.0;

$holdings_count_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total_holdings
     FROM holdings AS h
     INNER JOIN demat_accounts AS d ON d.id = h.demat_id
     INNER JOIN companies AS c ON c.id = h.company_id AND c.status = 'active'
     WHERE d.user_id = ?"
);
$holdings_count_stmt->bind_param("i", $current_user_id);
$holdings_count_stmt->execute();
$holding_count = (int) $holdings_count_stmt->get_result()->fetch_assoc()["total_holdings"];
$holdings_count_stmt->close();

$company_count_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total_companies,
            SUM(status = 'active') AS active_companies
     FROM companies"
);
$company_count_stmt->execute();
$company_stats = $company_count_stmt->get_result()->fetch_assoc();
$company_count = (int) ($company_stats["total_companies"] ?? 0);
$active_company_count = (int) ($company_stats["active_companies"] ?? 0);
$company_count_stmt->close();

$news_stmt = $conn->prepare(
    "SELECT type, title, publication_date, created_at
     FROM ipo_news
     WHERE status = 'published'
     ORDER BY publication_date DESC, id DESC
     LIMIT 3"
);
$news_stmt->execute();
$recent_updates = $news_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$news_stmt->close();

$page_title = "Dashboard";
$page_category = "OVERVIEW";
$page_heading = "Dashboard";
$active_page = "dashboard";

require_once "includes/header.php";
?>

<?php if ($demat_count === 0): ?>
<section class="dashboard-card open-panel animate-in welcome-panel" aria-labelledby="welcome-heading">
    <h2 id="welcome-heading">No demat account yet</h2>
    <p>Add your first demat account, then record holdings against it. Your portfolio summary will appear here once holdings are recorded.</p>
    <a href="add_demat.php" class="primary-button">Add demat account</a>
</section>
<?php else: ?>
<section class="summary-strip summary-strip-compact animate-in" aria-label="Portfolio summary">
    <div class="summary-stat">
        <span>Estimated value</span>
        <strong data-countup="<?= htmlspecialchars(number_format($portfolio_value, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="Rs. ">Rs. <?= format_npr($portfolio_value) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Total invested</span>
        <strong data-countup="<?= htmlspecialchars(number_format($total_invested, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="Rs. ">Rs. <?= format_npr($total_invested) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Profit / loss</span>
        <strong class="<?= $total_profit_loss > 0 ? 'value-positive' : ($total_profit_loss < 0 ? 'value-negative' : '') ?>">
            <span data-countup="<?= htmlspecialchars(number_format($total_profit_loss, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="<?= $total_profit_loss < 0 ? 'Rs. ' : '+Rs. ' ?>"><?= $total_profit_loss > 0 ? '+' : ($total_profit_loss < 0 ? '&minus;' : '') ?>Rs. <?= format_npr(abs($total_profit_loss)) ?></span>
            <?php if ($total_invested > 0): ?>
                <span class="roi-pill <?= $total_profit_loss >= 0 ? 'roi-positive' : 'roi-negative' ?>">
                    <?= $roi_percent >= 0 ? '+' : '' ?><?= number_format($roi_percent, 1) ?>%
                </span>
            <?php endif; ?>
        </strong>
    </div>
    <div class="summary-stat">
        <span>Holdings</span>
        <strong data-countup="<?= (int) $holding_count ?>" data-decimals="0"><?= number_format($holding_count) ?></strong>
    </div>
</section>

    <div class="dashboard-grid">
    <div class="dashboard-main-col">
    <div class="dashboard-card open-panel allocation-panel">
        <div class="card-header">
            <div>
                <h3>Holdings by value</h3>
            </div>
            <?php if ($holding_count > 0): ?>
                <a href="export_holdings.php" class="view-link">Export CSV</a>
            <?php endif; ?>
        </div>
        <?php if (!$allocation_rows): ?>
            <div class="empty-state flat">
                <h4>No holdings recorded yet</h4>
                <p>Record a holding in one of your accounts to see its value distribution here.</p>
                <a href="holdings.php?demat_id=<?= (int) $demat_rows[0]["id"] ?>" class="primary-button">Record a holding</a>
            </div>
        <?php else: ?>

            <div class="allocation-list">
                <?php foreach ($allocation_rows as $allocation_row): ?>
                    <?php $allocation_percent = $portfolio_value > 0 ? ((float) $allocation_row["market_value"] / $portfolio_value) * 100 : 0; ?>
                    <?php $allocation_bar = $max_allocation_value > 0 ? ((float) $allocation_row["market_value"] / $max_allocation_value) * 100 : 0; ?>
                    <div class="allocation-row">
                        <div class="allocation-label">
                            <strong><?= htmlspecialchars((string) $allocation_row["symbol"], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars((string) $allocation_row["company_name"], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="allocation-track" aria-label="<?= htmlspecialchars((string) $allocation_row["company_name"], ENT_QUOTES, 'UTF-8') ?> is worth Rs. <?= format_npr((float) $allocation_row["market_value"]) ?>, <?= number_format($allocation_percent, 1) ?> percent of recorded value">
                            <span data-bar-width="<?= number_format(min(100, max(0, $allocation_bar)), 2, ".", "") ?>" style="width: <?= min(100, max(0, $allocation_bar)) ?>%;"></span>
                        </div>
                        <span class="allocation-value">Rs. <?= format_npr((float) $allocation_row["market_value"]) ?></span>
                        <strong class="allocation-percent"><?= number_format($allocation_percent, 1) ?>%</strong>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($allocation_rows): ?>
        <div class="allocation-footer">
            <span class="allocation-footer-label">Sector mix</span>
            <span class="allocation-footer-items"><?php $sector_parts = []; foreach ($sector_totals as $sector_name => $sector_value): $sector_parts[] = htmlspecialchars((string) $sector_name, ENT_QUOTES, "UTF-8") . " " . number_format($portfolio_value > 0 ? ($sector_value / $portfolio_value) * 100 : 0, 1) . "%"; endforeach; echo implode(" &middot; ", $sector_parts); ?></span>
        </div>
        <?php endif; ?>
    </div>

    </div>
    <div class="dashboard-side-col">
    <section class="dashboard-card animate-in" aria-labelledby="accounts-heading">
        <div class="card-header">
            <div>
                <h2 id="accounts-heading">Demat accounts</h2>
            </div>
            <div class="row-actions">
                <a href="add_demat.php" class="view-link">Add account</a>
                <a href="my_demat.php" class="view-link">View all</a>
            </div>
        </div>
        <ul class="account-summary-list">
            <?php foreach ($demat_rows as $acc): ?>
            <?php $acc_market = (float) $acc["market_value"]; $acc_profit = $acc_market - (float) $acc["invested_value"]; ?>
            <li class="account-summary-row">
                <div class="account-summary-main">
                    <a class="account-name-link" href="holdings.php?demat_id=<?= (int) $acc["id"] ?>"><?= htmlspecialchars((string) $acc["account_name"], ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="account-summary-broker"><?= htmlspecialchars((string) $acc["broker_name"], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if (count($demat_rows) === 1): ?>
                <div class="account-summary-side">
                    <strong class="account-holder-name"><?= htmlspecialchars((string) $acc["account_holder"], ENT_QUOTES, 'UTF-8') ?></strong>
                    <button type="button" class="boid-badge boid-copy" data-copy-value="<?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?>" title="Copy BOID" aria-label="Copy BOID <?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?> for <?= htmlspecialchars((string) $acc["account_name"], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
                <?php else: ?>
                <div class="account-summary-side">
                    <strong>Rs. <?= format_npr($acc_market) ?></strong>
                    <small class="<?= $acc_profit > 0 ? 'value-positive' : ($acc_profit < 0 ? 'value-negative' : '') ?>"><?= $acc_profit > 0 ? '+' : ($acc_profit < 0 ? '&minus;' : '') ?>Rs. <?= format_npr(abs($acc_profit)) ?></small>
                    <button type="button" class="boid-badge boid-copy" data-copy-value="<?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?>" title="Copy BOID" aria-label="Copy BOID <?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?> for <?= htmlspecialchars((string) $acc["account_name"], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php require_once "includes/recent-updates.php"; ?>
    </div>
    </div>
<?php endif; ?>

<?php if ($demat_count === 0): ?>
<?php require_once "includes/recent-updates.php"; ?>
<?php endif; ?>

<?php require_once "includes/footer.php"; ?>
