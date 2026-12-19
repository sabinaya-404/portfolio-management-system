<?php
date_default_timezone_set("Asia/Kathmandu");
require_once "includes/session.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";
require_once "includes/rate_limit.php";
require_once "includes/logger.php";

$message = "";
$message_type = "error";
$reset_link = "";

$ip_address = get_client_ip();
$endpoint = "forgot_password";
$max_attempts = 3;
$window_seconds = 900;

if (is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds)) {
    http_response_code(429);
    $message = "Too many password reset requests. Please try again later.";
    $_POST = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $message === "") {
    if (!validate_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired or the request was invalid. Please try again.";
    } else {
        record_failed_attempt($ip_address, $endpoint, $window_seconds);

        $email = strtolower(trim((string) ($_POST["email"] ?? "")));

        if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $message = "Please enter a valid email address.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND account_status = 'active' LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Always show the same message so the response does not reveal
            // whether an account exists for the supplied email.
            $message = "If an account exists with that email, a password reset link has been generated.";
            $message_type = "success";

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $token_hash = hash("sha256", $token);
                $expires_at = date("Y-m-d H:i:s", time() + 3600);
                $user_id = (int) $user["id"];

                $conn->begin_transaction();
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $user_id, $token_hash, $expires_at);
                $stmt->execute();
                $stmt->close();
                $conn->commit();

                $reset_link = "http://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . "/portfolio-management-system/reset_password.php?token=" . urlencode($token);

                // Send by email only when a mail transport is configured
                // locally (config/mail.php sets $reset_from_email).
                $mail_sent = false;
                if (is_file(__DIR__ . "/config/mail.php")) {
                    $reset_from_email = "";
                    require __DIR__ . "/config/mail.php";
                    if (!empty($reset_from_email)) {
                        $mail_sent = @mail(
                            $email,
                            "Password reset | Portfolio Management System",
                            "Use the link below to set a new password. It expires in 1 hour.\n\n{$reset_link}\n",
                            "From: {$reset_from_email}"
                        );
                    }
                }

                if (!$mail_sent) {
                    $host_name = strtolower((string) ($_SERVER["SERVER_NAME"] ?? ""));
                    $is_local = in_array($host_name, ["localhost", "127.0.0.1", "::1"], true);
                    if (!$is_local) {
                        $reset_link = "";
                        log_warning("Password reset link generated but no mail transport is configured; link not displayed outside localhost.", "forgot_password");
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f6f9">
    <title>Forgot Password | Portfolio Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>

<a class="skip-link" href="#main-content">Skip to main content</a>
<main id="main-content" class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="brand-icon">P</div>
            <h1>Portfolio Manager</h1>
            <p>Request a password reset link</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($reset_link)): ?>
            <div class="alert alert-success" role="status" aria-live="polite">
                Local development only: no email was sent, so use this reset link directly (expires in 1 hour):
                <a href="<?= htmlspecialchars($reset_link) ?>"><?= htmlspecialchars($reset_link) ?></a>
            </div>
        <?php endif; ?>

        <form method="POST" action="forgot_password.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="name@example.com" required autocomplete="email">
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                Send Reset Link
            </button>
        </form>

        <div class="auth-footer">
            <a href="login.php">Back to Sign In</a>
        </div>
    </div>
</main>

</body>
</html>
