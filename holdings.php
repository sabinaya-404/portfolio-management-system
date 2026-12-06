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

$demat_id = (int) ($_GET["demat_id"] ?? 0);
$edit_holding_id = (int) ($_GET["edit"] ?? 0);
$demat = null;
$user_demats = [];
$holdings = [];
$companies = [];
$total_value = 0.0;
$total_invested = 0.0;
$total_profit_loss = 0.0;
$editing_holding = null;

$is_ajax = $_SERVER["REQUEST_METHOD"] === "POST"
    && strtolower($_SERVER["HTTP_ACCEPT"] ?? "") === "application/json";

function holdings_response(bool $success, string $message, array $payload = [], int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(array_merge(["success" => $success, "message" => $message], $payload));
    exit;
}

function holdings_redirect(int $demat_id, string $message, bool $success): void
{
    $_SESSION["holdings_flash"] = ["message" => $message, "success" => $success];
    header("Location: holdings.php?demat_id=" . $demat_id);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (string) ($_POST["action"] ?? "");
    $posted_demat_id = filter_var($_POST["demat_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $csrf_token = (string) ($_POST["csrf_token"] ?? "");

    $fail = static function (string $message, int $status) use ($is_ajax, $posted_demat_id): void {
        if ($is_ajax) {
            holdings_response(false, $message, [], $status);
        }
        holdings_redirect((int) $posted_demat_id, $message, false);
    };

    if (!verify_csrf_token($csrf_token)) {
        $fail("Your session expired. Refresh the page and try again.", 419);
    }

    if ($posted_demat_id === false || $posted_demat_id === null) {
        $fail("A valid demat account is required.", 422);
    }

    $auth_stmt = $conn->prepare("SELECT id FROM demat_accounts WHERE id = ? AND user_id = ? LIMIT 1");
    $auth_stmt->bind_param("ii", $posted_demat_id, $current_user_id);
    $auth_stmt->execute();
    $authorized = (bool) $auth_stmt->get_result()->fetch_assoc();
    $auth_stmt->close();

    if (!$authorized) {
        $fail("Demat account not found.", 404);
    }

    $quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $purchase_price = filter_var($_POST["purchase_price"] ?? null, FILTER_VALIDATE_FLOAT, ["options" => ["min_range" => 0.01]]);
    $needs_values = in_array($action, ["add", "edit"], true);

    if ($needs_values && ($quantity === false || $quantity === null)) {
        $fail("Quantity must be a whole number greater than zero.", 422);
    }

    if ($needs_values && ($purchase_price === false || $purchase_price === null)) {
        $fail("Purchase price must be a number greater than zero.", 422);
    }

    if ($action === "add") {
        $company_id = filter_var($_POST["company_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

        if ($company_id === false || $company_id === null) {
            $fail("Select a company.", 422);
        }

        $company_stmt = $conn->prepare("SELECT id FROM companies WHERE id = ? AND status = 'active' LIMIT 1");
        $company_stmt->bind_param("i", $company_id);
        $company_stmt->execute();
        $company_exists = (bool) $company_stmt->get_result()->fetch_assoc();
        $company_stmt->close();

        if (!$company_exists) {
            $fail("Select an active company.", 422);
        }

        try {
            $mutation = $conn->prepare("INSERT INTO holdings (demat_id, company_id, quantity, purchase_price) VALUES (?, ?, ?, ?)");
            $mutation->bind_param("iiid", $posted_demat_id, $company_id, $quantity, $purchase_price);
            $saved = $mutation->execute();
            $mutation->close();
        } catch (mysqli_sql_exception $e) {
            $saved = false;
        }

        if (!$saved) {
            $fail("This company is already recorded for the account.", 409);
        }

        $message = "Holding added.";
    } elseif ($action === "edit") {
        $holding_id = filter_var($_POST["holding_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

        if ($holding_id === false || $holding_id === null) {
            $fail("Select a holding to update.", 422);
        }

        $mutation = $conn->prepare("UPDATE holdings SET quantity = ?, purchase_price = ? WHERE id = ? AND demat_id = ?");
        $mutation->bind_param("iidi", $quantity, $purchase_price, $holding_id, $posted_demat_id);
        $saved = $mutation->execute();
        $mutation->close();

        if (!$saved) {
            $fail("The holding could not be updated.", 500);
        }

        $message = "Holding updated.";
    } elseif ($action === "delete") {
        $holding_id = filter_var($_POST["holding_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

        if ($holding_id === false || $holding_id === null) {
            $fail("Select a holding to delete.", 422);
        }

        $mutation = $conn->prepare("DELETE FROM holdings WHERE id = ? AND demat_id = ?");
        $mutation->bind_param("ii", $holding_id, $posted_demat_id);
        $saved = $mutation->execute();
        $mutation->close();

        if (!$saved) {
            $fail("The holding could not be deleted.", 500);
        }

        $message = "Holding deleted.";
    } else {
        $fail("Unsupported holding action.", 422);
    }

    if ($is_ajax) {
        holdings_response(true, $message, ["reload" => true]);
    }
    holdings_redirect((int) $posted_demat_id, $message, true);
}

$accounts_stmt = $conn->prepare(
    "SELECT id, account_name, account_holder, broker_name, boid
     FROM demat_accounts
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC"
);
$accounts_stmt->bind_param("i", $current_user_id);
$accounts_stmt->execute();
$user_demats = $accounts_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$accounts_stmt->close();

if ($demat_id <= 0 && !empty($user_demats)) {
    $demat_id = (int) $user_demats[0]["id"];
}

if ($demat_id > 0) {
    foreach ($user_demats as $acc) {
        if ((int) $acc["id"] === $demat_id) {
            $demat = $acc;
            break;
        }
    }

    if ($demat) {
        $holdings_stmt = $conn->prepare(
            "SELECT h.id, h.company_id, c.symbol, c.company_name, c.sector, c.current_price,
                    h.quantity, h.purchase_price,
                    (h.quantity * c.current_price) AS market_value
             FROM holdings AS h
             INNER JOIN companies AS c ON c.id = h.company_id AND c.status = 'active'
             WHERE h.demat_id = ?
             ORDER BY c.symbol ASC"
        );
        $holdings_stmt->bind_param("i", $demat_id);
        $holdings_stmt->execute();
        $holdings = $holdings_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $holdings_stmt->close();

        foreach ($holdings as &$holding) {
            $holding["invested_amount"] = (float) $holding["quantity"] * (float) $holding["purchase_price"];
            $holding["profit_loss"] = ((float) $holding["current_price"] - (float) $holding["purchase_price"]) * (int) $holding["quantity"];
            $holding["roi_percent"] = $holding["invested_amount"] > 0
                ? ($holding["profit_loss"] / $holding["invested_amount"]) * 100
                : 0.0;
            $total_value += (float) $holding["market_value"];
            $total_invested += $holding["invested_amount"];
            $total_profit_loss += $holding["profit_loss"];
        }
        unset($holding);

        foreach ($holdings as $holding) {
            if ((int) $holding["id"] === $edit_holding_id) {
                $editing_holding = $holding;
                break;
            }
        }

        $companies_stmt = $conn->prepare(
            "SELECT id, symbol, company_name, current_price
             FROM companies
             WHERE status = 'active'
             ORDER BY symbol ASC"
        );
        $companies_stmt->execute();
        $companies = $companies_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $companies_stmt->close();
    }
}

$total_roi = $total_invested > 0 ? ($total_profit_loss / $total_invested) * 100 : 0.0;
$flash = $_SESSION["holdings_flash"] ?? null;
unset($_SESSION["holdings_flash"]);

$page_title = "Holdings";
$page_category = "PORTFOLIO";
$page_heading = "Holdings";
$active_page = "holdings";

require_once "includes/header.php";
?>

<div id="holdingsLiveRegion" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>

<?php if ($flash): ?>
    <div class="alert <?= $flash["success"] ? "alert-success" : "alert-error" ?>" role="<?= $flash["success"] ? "status" : "alert" ?>" aria-live="polite">
        <span><?= htmlspecialchars((string) $flash["message"], ENT_QUOTES, "UTF-8") ?></span>
        <button type="button" class="alert-dismiss" aria-label="Dismiss notice">&times;</button>
    </div>
<?php endif; ?>

<?php if (!$demat): ?>
    <section class="empty-state holdings-empty-state animate-in" aria-labelledby="holdings-empty-heading">
        <h2 id="holdings-empty-heading">No demat account selected</h2>
        <p>Holdings are recorded against a demat account. Add your first demat account to begin tracking positions.</p>
        <a href="add_demat.php" class="primary-button">Add demat account</a>
    </section>
<?php else: ?>

<div class="holdings-toolbar animate-in">
    <div>
        <p class="section-kicker">Selected account</p>
        <h2 class="holdings-title"><?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, "UTF-8") ?></h2>
        <p class="holdings-subtitle">
            <?= htmlspecialchars((string) $demat["broker_name"], ENT_QUOTES, "UTF-8") ?>
            <span aria-hidden="true">/</span> BOID <span class="mono-text"><?= htmlspecialchars((string) $demat["boid"], ENT_QUOTES, "UTF-8") ?></span>
        </p>
    </div>
    <div class="toolbar-controls">
        <?php if (count($user_demats) > 1): ?>
            <form method="get" class="account-switcher">
                <label for="dematSwitcher" class="visually-hidden">Switch demat account</label>
                <select id="dematSwitcher" name="demat_id" onchange="this.form.submit()">
                    <?php foreach ($user_demats as $acc): ?>
                        <option value="<?= (int) $acc["id"] ?>" <?= (int) $acc["id"] === $demat_id ? "selected" : "" ?>>
                            <?= htmlspecialchars((string) $acc["account_name"], ENT_QUOTES, "UTF-8") ?> (<?= htmlspecialchars((string) $acc["boid"], ENT_QUOTES, "UTF-8") ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
        <?php if ($holdings): ?>
            <a href="export_holdings.php?demat_id=<?= (int) $demat_id ?>" class="btn-secondary">Export CSV</a>
        <?php endif; ?>
        <a href="my_demat.php" class="btn-secondary">All accounts</a>
    </div>
</div>

<section class="summary-strip summary-strip-compact animate-in" aria-label="Holdings summary">
    <div class="summary-stat">
        <span>Positions</span>
        <strong data-countup="<?= count($holdings) ?>" data-decimals="0"><?= number_format(count($holdings)) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Invested</span>
        <strong data-countup="<?= htmlspecialchars(number_format($total_invested, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="Rs. ">Rs. <?= format_npr($total_invested) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Market value</span>
        <strong data-countup="<?= htmlspecialchars(number_format($total_value, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="Rs. ">Rs. <?= format_npr($total_value) ?></strong>
    </div>
    <div class="summary-stat">
        <span>Profit / loss</span>
        <strong class="<?= $total_profit_loss > 0 ? 'value-positive' : ($total_profit_loss < 0 ? 'value-negative' : '') ?>">
            <span data-countup="<?= htmlspecialchars(number_format($total_profit_loss, 2, ".", ""), ENT_QUOTES, "UTF-8") ?>" data-prefix="<?= $total_profit_loss < 0 ? 'Rs. ' : '+Rs. ' ?>"><?= $total_profit_loss > 0 ? '+' : ($total_profit_loss < 0 ? '&minus;' : '') ?>Rs. <?= format_npr(abs($total_profit_loss)) ?></span>
            <?php if ($total_invested > 0): ?>
                <span class="roi-pill <?= $total_profit_loss >= 0 ? 'roi-positive' : 'roi-negative' ?>">
                    <?= $total_roi >= 0 ? '+' : '' ?><?= number_format($total_roi, 1) ?>%
                </span>
            <?php endif; ?>
        </strong>
    </div>
</section>

<?php if ($editing_holding): ?>
<form id="inlineEditForm" method="post" hidden>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="demat_id" value="<?= (int) $demat_id ?>">
    <input type="hidden" name="holding_id" value="<?= (int) $editing_holding["id"] ?>">
    <input type="hidden" name="action" value="edit">
</form>
<?php endif; ?>


<section class="dashboard-card animate-in" aria-labelledby="holdings-table-heading">
    <div class="card-header">
        <div>
            <h2 id="holdings-table-heading">Recorded holdings</h2>
        </div>
        <span class="muted-cell"><?= number_format(count($holdings)) ?> position<?= count($holdings) === 1 ? '' : 's' ?></span>
    </div>

    <form method="post" class="add-holding-form" id="addHoldingForm">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="demat_id" value="<?= (int) $demat_id ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-field form-field-wide">
            <label for="company_id">Company</label>
            <select id="company_id" name="company_id" data-searchable required>
                <option value="" data-price="0">Select a company</option>
                <?php foreach ($companies as $company): ?>
                    <option value="<?= (int) $company["id"] ?>" data-price="<?= htmlspecialchars((string) $company["current_price"], ENT_QUOTES, "UTF-8") ?>">
                        <?= htmlspecialchars($company["symbol"] . " - " . $company["company_name"] . " (Rs. " . number_format((float) $company["current_price"], 2) . ")", ENT_QUOTES, "UTF-8") ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="add_quantity">Quantity</label>
            <input id="add_quantity" name="quantity" type="number" min="1" step="1" inputmode="numeric" placeholder="e.g. 10" required>
        </div>
        <div class="form-field">
            <label for="add_purchase_price">Purchase price (Rs.)</label>
            <input id="add_purchase_price" name="purchase_price" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="e.g. 450.00" required>
        </div>
        <div class="form-field form-field-action">
            <span class="form-field-spacer" aria-hidden="true">&nbsp;</span>
            <button type="submit" class="primary-button">Add holding</button>
        </div>
    </form>
    <div class="holding-preview" id="holdingPreview" hidden aria-live="polite">
        <div>
            <span>Invested</span>
            <strong id="previewInvested">Rs. 0.00</strong>
        </div>
        <div>
            <span>Market value</span>
            <strong id="previewMarket">Rs. 0.00</strong>
        </div>
        <div>
            <span>Projected P/L</span>
            <strong id="previewPL">Rs. 0.00</strong>
        </div>
    </div>

    <?php if (!$holdings): ?>
        <div class="empty-state holdings-empty-state">
            <h3>No holdings yet</h3>
            <p>Add the first position using the form above.</p>
        </div>
    <?php else: ?>
        <div class="holdings-table-wrap">
            <table class="holdings-table holdings-list-table" data-sortable-table data-paginate data-page-size="8">
                <caption class="visually-hidden">Holdings for <?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, "UTF-8") ?></caption>
                <thead>
                    <tr>
                        <th scope="col" data-sort="text" tabindex="0">Company</th>
                        <th scope="col" class="numeric-cell" data-sort="num" tabindex="0">Qty</th>
                        <th scope="col" class="numeric-cell" data-sort="num" tabindex="0">Purchase price</th>
                        <th scope="col" class="numeric-cell" data-sort="num" tabindex="0">Market value</th>
                        <th scope="col" class="numeric-cell" data-sort="num" tabindex="0">Profit / loss</th>
                        <th scope="col" class="numeric-cell">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($holdings as $holding): ?>
                    <?php $is_editing_row = (int) $holding["id"] === $edit_holding_id; ?>
                        <tr<?php if ($is_editing_row): ?> class="editing-row" id="editing-row" data-current-price="<?= (float) $holding["current_price"] ?>"<?php endif; ?>>
                            <th scope="row" class="company-cell" data-sort-val="<?= htmlspecialchars((string) $holding["company_name"], ENT_QUOTES, "UTF-8") ?>">
                                <strong class="symbol-cell"><?= htmlspecialchars((string) $holding["symbol"], ENT_QUOTES, "UTF-8") ?></strong>
                                <span><?= htmlspecialchars((string) $holding["company_name"], ENT_QUOTES, "UTF-8") ?></span>
                            </th>
                            <?php if ($is_editing_row): ?>
                            <td class="numeric-cell"><input id="edit_quantity" class="inline-edit-input" type="number" name="quantity" form="inlineEditForm" min="1" step="1" inputmode="numeric" value="<?= (int) $holding["quantity"] ?>" required autofocus aria-label="Quantity"></td>
                            <td class="numeric-cell"><input id="edit_purchase_price" class="inline-edit-input inline-edit-input-price" type="number" name="purchase_price" form="inlineEditForm" min="0.01" step="0.01" inputmode="decimal" value="<?= htmlspecialchars((string) $holding["purchase_price"], ENT_QUOTES, 'UTF-8') ?>" required aria-label="Purchase price (Rs.)"></td>
                            <td class="numeric-cell" id="inlineMarketCell">Rs. <?= number_format((float) $holding["market_value"], 2) ?></td>
                            <td class="numeric-cell <?= $holding["profit_loss"] > 0 ? 'value-positive' : ($holding["profit_loss"] < 0 ? 'value-negative' : '') ?>" id="inlineProfitCell"><?= $holding["profit_loss"] > 0 ? '+' : ($holding["profit_loss"] < 0 ? '&minus;' : '') ?>Rs. <?= number_format(abs((float) $holding["profit_loss"]), 2) ?></td>
                            <td class="numeric-cell">
                                <div class="row-actions icon-actions">
                                    <button type="submit" form="inlineEditForm" class="icon-action icon-action-save" title="Save changes" aria-label="Save changes to <?= htmlspecialchars((string) $holding["symbol"], ENT_QUOTES, "UTF-8") ?> holding">
                                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </button>
                                    <a href="holdings.php?demat_id=<?= (int) $demat_id ?>" class="icon-action" title="Cancel editing" aria-label="Cancel editing">
                                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                    </a>
                                </div>
                            </td>
                            <?php else: ?>
                            <td class="numeric-cell" data-sort-val="<?= (int) $holding["quantity"] ?>"><?= number_format((int) $holding["quantity"]) ?></td>
                            <td class="numeric-cell" data-sort-val="<?= (float) $holding["purchase_price"] ?>">Rs. <?= number_format((float) $holding["purchase_price"], 2) ?></td>
                            <td class="numeric-cell" data-sort-val="<?= (float) $holding["market_value"] ?>">Rs. <?= number_format((float) $holding["market_value"], 2) ?></td>
                            <td class="numeric-cell <?= $holding["profit_loss"] > 0 ? 'value-positive' : ($holding["profit_loss"] < 0 ? 'value-negative' : '') ?>" data-sort-val="<?= (float) $holding["profit_loss"] ?>">
                                <?= $holding["profit_loss"] > 0 ? '+' : ($holding["profit_loss"] < 0 ? '&minus;' : '') ?>Rs. <?= number_format(abs((float) $holding["profit_loss"]), 2) ?>
                            </td>
                            <td class="numeric-cell">
                                <div class="row-actions icon-actions">
                                    <a href="holdings.php?demat_id=<?= (int) $demat_id ?>&amp;edit=<?= (int) $holding["id"] ?>" class="icon-action" title="Edit holding" aria-label="Edit <?= htmlspecialchars((string) $holding["symbol"], ENT_QUOTES, "UTF-8") ?> holding">
                                        <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                    </a>
                                    <form method="post" class="inline-form" data-confirm="Delete this holding from <?= htmlspecialchars((string) $demat["account_name"], ENT_QUOTES, "UTF-8") ?>?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="demat_id" value="<?= (int) $demat_id ?>">
                                        <input type="hidden" name="holding_id" value="<?= (int) $holding["id"] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="icon-action icon-action-danger" title="Delete holding" aria-label="Delete <?= htmlspecialchars((string) $holding["symbol"], ENT_QUOTES, "UTF-8") ?> holding">
                                            <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>


<?php endif; ?>

<?php require_once "includes/footer.php"; ?>
