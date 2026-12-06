<?php
require_once "includes/auth.php";
require_once "config/database.php";

$demat_id = filter_input(INPUT_GET, "demat_id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;

if ($demat_id > 0) {
    $auth_stmt = $conn->prepare("SELECT id, account_name FROM demat_accounts WHERE id = ? AND user_id = ? LIMIT 1");
    $auth_stmt->bind_param("ii", $demat_id, $current_user_id);
    $auth_stmt->execute();
    $demat = $auth_stmt->get_result()->fetch_assoc();
    $auth_stmt->close();

    if (!$demat) {
        $_SESSION["holdings_flash"] = ["message" => "Demat account not found.", "success" => false];
        header("Location: holdings.php");
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT d.account_name, d.boid, c.symbol, c.company_name, c.sector,
                h.quantity, h.purchase_price, c.current_price
         FROM holdings AS h
         INNER JOIN demat_accounts AS d ON d.id = h.demat_id
         INNER JOIN companies AS c ON c.id = h.company_id
         WHERE d.id = ? AND d.user_id = ?
         ORDER BY c.symbol ASC"
    );
    $stmt->bind_param("ii", $demat_id, $current_user_id);
} else {
    $stmt = $conn->prepare(
        "SELECT d.account_name, d.boid, c.symbol, c.company_name, c.sector,
                h.quantity, h.purchase_price, c.current_price
         FROM holdings AS h
         INNER JOIN demat_accounts AS d ON d.id = h.demat_id
         INNER JOIN companies AS c ON c.id = h.company_id
         WHERE d.user_id = ?
         ORDER BY d.account_name ASC, c.symbol ASC"
    );
    $stmt->bind_param("i", $current_user_id);
}

$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$filename = "dematledger-holdings-" . date("Y-m-d") . ".csv";
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=\"" . $filename . "\"");
header("X-Content-Type-Options: nosniff");

$out = fopen("php://output", "w");
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, [
    "Account",
    "BOID",
    "Symbol",
    "Company",
    "Sector",
    "Quantity",
    "Purchase Price (Rs.)",
    "Current Price (Rs.)",
    "Invested Amount (Rs.)",
    "Market Value (Rs.)",
    "Profit / Loss (Rs.)",
    "Return (%)",
]);

foreach ($rows as $row) {
    $qty = (int) $row["quantity"];
    $purchase = (float) ($row["purchase_price"] ?? 0);
    $current = (float) $row["current_price"];
    $invested = $qty * $purchase;
    $market = $qty * $current;
    $pl = $market - $invested;
    $roi = $invested > 0 ? ($pl / $invested) * 100 : 0.0;

    fputcsv($out, [
        csv_safe_cell($row["account_name"]),
        csv_safe_cell($row["boid"]),
        csv_safe_cell($row["symbol"]),
        csv_safe_cell($row["company_name"]),
        csv_safe_cell($row["sector"]),
        $qty,
        number_format($purchase, 2, ".", ""),
        number_format($current, 2, ".", ""),
        number_format($invested, 2, ".", ""),
        number_format($market, 2, ".", ""),
        number_format($pl, 2, ".", ""),
        number_format($roi, 2, ".", ""),
    ]);
}

fclose($out);
exit;
