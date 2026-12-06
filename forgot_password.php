<?php
date_default_timezone_set("Asia/Kathmandu");
require_once "includes/session.php";
require_once "includes/rate_limit.php";
require_once "includes/logger.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";

$ip_address = get_client_ip();
$endpoint = "forgot_password";
$max_attempts = 5;
$window_seconds = 300;
$lockout_seconds = 1200;

$message = "";
$message_type = "error";
$reset_link = "";
$email = "";

$rate_limited = is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds, $lockout_seconds);
if ($rate_limited) {
    http_response_code(429);
    $message = "Too many attempts. Please try again later.";
}

if (!$rate_limited && $_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim((string) ($_POST["email"] ?? ""));

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired. Please refresh the page and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id, account_status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($user && ($user["account_status"] ?? "") !== "disabled") {
            $user_id = (int) $user["id"];
            $token = bin2hex(random_bytes(32));
            $token_hash = hash("sha256", $token);
            $expires_at = date("Y-m-d H:i:s", strtotime("+1 hour"));

            $delete_stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
            $delete_stmt->bind_param("i", $user_id);
            $delete_stmt->execute();
            $delete_stmt->close();

            $insert_stmt = $conn->prepare(
                "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)"
            );
            $insert_stmt->bind_param("iss", $user_id, $token_hash, $expires_at);
            $insert_stmt->execute();
            $insert_stmt->close();

            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
            $host = (string) ($_SERVER["HTTP_HOST"] ?? "localhost");
            $base_path = rtrim(dirname((string) ($_SERVER["SCRIPT_NAME"] ?? "/forgot_password.php")), "/\\");
            $reset_link = $scheme . "://" . $host . $base_path . "/reset_password.php?token=" . urlencode($token);

            @mail(
                $email,
                "Reset your DematLedger password",
                "Open this link within 1 hour to set a new password:\n" . $reset_link
            );

            record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
            log_info("Password reset link created for user_id {$user_id}.", "password-reset");
        } else {
            record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
        }

        $message_type = "success";
        $message = "If an account with that email exists, a reset link has been created. It expires in 1 hour.";
    }
}
$show_reset_link = $reset_link !== "" && in_array($ip_address, ["127.0.0.1", "::1"], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="assets/images/favicon.ico" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="assets/images/logo.svg">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">
    <meta name="theme-color" content="#f8f9fa">
    <title>Forgot password | DematLedger</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem("portfolio_theme");
                if (savedTheme === "dark" || savedTheme === "light") {
                    document.documentElement.setAttribute("data-theme", savedTheme);
                }
            } catch (error) {
                // Ignore storage access errors and use the default theme.
            }
        })();
    </script>
</head>
<body class="auth-body">

<a class="skip-link" href="#main-content">Skip to main content</a>
<main id="main-content" class="auth-page">
    <aside class="auth-cover">
        <svg class="auth-cover-chart" viewBox="0 0 600 220" preserveAspectRatio="none" aria-hidden="true"><polyline points="0,120 80,95 160,108 240,62 320,78 400,42 480,58 600,18" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="2"/><polyline points="0,145 120,132 260,102 420,78 600,55" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="2"/><circle cx="400" cy="42" r="4" fill="rgba(255,255,255,0.35)"/><circle cx="600" cy="18" r="4" fill="rgba(255,255,255,0.35)"/></svg>
        <a class="auth-cover-brand" href="index.php" aria-label="DematLedger home">
            <div class="brand-icon" aria-hidden="true"><img src="assets/images/logo.svg" alt=""></div>
            <p class="auth-cover-name">DematLedger</p>
        </a>

        <div class="auth-cover-body">
            <h2 class="auth-cover-title">Your portfolio records, in one place.</h2>
            <p class="auth-cover-text">Accounts, holdings, and stored prices. Nothing here connects to a live market feed.</p>
        </div>

        <p class="auth-cover-note">Personal record keeping only.</p>
    </aside>

    <section class="auth-form-panel" aria-labelledby="auth-heading">
        <div class="auth-form-inner">
            <a class="auth-mobile-brand" href="index.php" aria-label="DematLedger home">
                <div class="brand-icon" aria-hidden="true"><img src="assets/images/logo.svg" alt=""></div>
                <p>DematLedger</p>
            </a>

            <h1 id="auth-heading">Forgot password</h1>

            <?php if ($message !== ""): ?>
                <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($show_reset_link): ?>
                        <p><a href="<?= htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8') ?>">Reset your password</a></p>
                        <p>No email server is configured locally, so the link is shown here.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="forgot_password.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" required autocomplete="email">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
            </form>

            <div class="auth-footer">
                <a href="login.php">Back to sign in</a>
            </div>
        </div>
    </section>
</main>

</body>
</html>
