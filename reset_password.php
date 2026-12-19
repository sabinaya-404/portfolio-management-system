<?php
date_default_timezone_set("Asia/Kathmandu");
require_once "includes/session.php";
require_once "config/database.php";
require_once "includes/logger.php";

$message = "";
$message_type = "";
$token = $_GET["token"] ?? "";
$reset = null;

if (empty($token)) {
    $message = "Invalid password reset link.";
    $message_type = "error";
} else {
    $token_hash   = hash("sha256", $token);
    $current_time = date("Y-m-d H:i:s");

    $stmt = $conn->prepare("SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > ? LIMIT 1");
    $stmt->bind_param("ss", $token_hash, $current_time);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$reset) {
        $message = "This password reset link is invalid or has expired.";
        $message_type = "error";
    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (!validate_csrf_token($_POST["csrf_token"] ?? null)) {
            $message = "Your session expired or the request was invalid. Please try again.";
            $message_type = "error";
        } else {
            $password         = $_POST["password"] ?? "";
            $confirm_password = $_POST["confirm_password"] ?? "";

            if (strlen($password) < 8) {
                $message = "Password must be at least 8 characters long.";
                $message_type = "error";
            } elseif (strlen($password) > 72) {
                $message = "Password cannot exceed 72 characters.";
                $message_type = "error";
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $message = "Password must contain at least one uppercase letter.";
                $message_type = "error";
            } elseif (!preg_match('/[a-z]/', $password)) {
                $message = "Password must contain at least one lowercase letter.";
                $message_type = "error";
            } elseif (!preg_match('/\d/', $password)) {
                $message = "Password must contain at least one digit.";
                $message_type = "error";
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $message = "Password must contain at least one special character.";
                $message_type = "error";
            } elseif ($password !== $confirm_password) {
                $message = "Passwords do not match.";
                $message_type = "error";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $user_id = (int)$reset["user_id"];

                $conn->begin_transaction();

                                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $password_hash, $user_id);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $stmt->close();
                $conn->commit();

                                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                $message = "Your password has been reset successfully. You can now log in.";
                $message_type = "success";
                $reset = null;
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
    <title>Set New Password | Portfolio Management System</title>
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
            <h1>Create New Password</h1>
            <p>Set a secure password for your account</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($reset)): ?>
            <form method="POST" action="reset_password.php?token=<?= urlencode($token) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" maxlength="72" placeholder="8-72 characters, include uppercase, lowercase, digit, special" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" maxlength="72" placeholder="Repeat your new password" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Update Password
                </button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            <a href="login.php">Back to Sign In</a>
        </div>
    </main>
</div>

<script src="assets/js/password-toggle.js" defer></script>
</body>
</html>