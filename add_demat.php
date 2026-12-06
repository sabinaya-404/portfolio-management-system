<?php
require_once "includes/auth.php";
require_once "config/database.php";
require_once "includes/logger.php";

$message = "";
$account_name = "";
$account_holder = "";
$broker_name = "";
$boid = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $account_name = trim((string) ($_POST["account_name"] ?? ""));
    $account_holder = trim((string) ($_POST["account_holder"] ?? ""));
    $broker_name = trim((string) ($_POST["broker_name"] ?? ""));
    $boid = trim((string) ($_POST["boid"] ?? ""));

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired. Refresh the page and try again.";
    } elseif (
        $account_name === "" || $account_holder === "" || $broker_name === "" || $boid === ""
        || mb_strlen($account_name) > 100 || mb_strlen($account_holder) > 100
        || mb_strlen($broker_name) > 100
    ) {
        $message = "Please fill in all fields.";
    } elseif (!preg_match('/^[0-9]{16}$/', $boid)) {
        $message = "BOID must be exactly 16 digits.";
    } else {
        $check = $conn->prepare("SELECT id FROM demat_accounts WHERE boid = ? LIMIT 1");
        $check->bind_param("s", $boid);
        $check->execute();
        $existing = $check->get_result();
        $boid_exists = $existing && $existing->num_rows > 0;
        $check->close();

        if ($boid_exists) {
            $message = "A demat account with this BOID already exists.";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO demat_accounts (user_id, account_name, account_holder, broker_name, boid)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("issss", $current_user_id, $account_name, $account_holder, $broker_name, $boid);

            if ($stmt->execute()) {
                $_SESSION["flash_success"] = "Demat account \"{$account_name}\" was added.";
                $stmt->close();
                header("Location: my_demat.php");
                exit;
            }

            $stmt->close();
            $message = "The demat account could not be saved. Please try again.";
            log_error("Failed to insert demat account for user_id {$current_user_id}.", "demat");
        }
    }
}

$page_title = "Add demat account";
$page_category = "MY DEMAT";
$page_heading = "Add demat account";
$active_page = "demat";

require_once "includes/header.php";
?>

<div>
    <div class="page-back">
        <a href="my_demat.php" class="view-link">Back to My Demat</a>
    </div>

    <section class="form-sheet" aria-labelledby="demat-form-heading">
        <h2 class="visually-hidden" id="demat-form-heading">New demat account</h2>

        <?php if ($message !== ""): ?>
            <div class="alert alert-error" role="alert" aria-live="polite"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="add_demat.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-grid-2col">
            <div class="form-group">
                <label for="account_name">Account nickname</label>
                <input type="text" id="account_name" name="account_name" maxlength="100" value="<?= htmlspecialchars($account_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Personal account" autocomplete="off" required>
            </div>

            <div class="form-group">
                <label for="account_holder">Account holder name</label>
                <input type="text" id="account_holder" name="account_holder" maxlength="100" value="<?= htmlspecialchars($account_holder, ENT_QUOTES, 'UTF-8') ?>" placeholder="Full name on the account" autocomplete="name" required>
            </div>

            <div class="form-group">
                <label for="broker_name">Broker / depository participant</label>
                <input type="text" id="broker_name" name="broker_name" maxlength="100" value="<?= htmlspecialchars($broker_name, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Broker name or DP number" autocomplete="organization" required>
            </div>

            <div class="form-group">
                <label for="boid">BOID (16 digits)</label>
                <input type="text" id="boid" name="boid" maxlength="16" pattern="[0-9]{16}" data-error="BOID must be exactly 16 digits." inputmode="numeric" value="<?= htmlspecialchars($boid, ENT_QUOTES, 'UTF-8') ?>" placeholder="16-digit BOID" autocomplete="off" required>
                <small class="form-help">DP ID plus client ID, as shown on your broker statement.</small>
            </div>

            </div>

            <div class="form-actions">
                <a href="my_demat.php" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save account</button>
            </div>
        </form>
    </section>
</div>

<?php require_once "includes/footer.php"; ?>
