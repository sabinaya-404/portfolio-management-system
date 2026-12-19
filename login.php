<?php
require_once "includes/session.php";
require_once "includes/rate_limit.php";
require_once "includes/logger.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

require_once "config/database.php";

$ip_address = get_client_ip();
$endpoint = "login";
$max_attempts = 5;
$window_seconds = 300;
$lockout_seconds = 1200;

$message = "";
$field_errors = [];
$rate_limited = is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds, $lockout_seconds);
if ($rate_limited) {
    http_response_code(429);
    $message = "Too many login attempts. Please try again later.";
}

if (!$rate_limited && $_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = strtolower(trim((string) ($_POST["email"] ?? "")));
    $password = (string) ($_POST["password"] ?? "");

    if (!validate_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired or the request was invalid. Please try again.";
    } elseif (empty($email) || empty($password)) {
        if ($email === "") {
            $field_errors["email"] = "Enter your email address.";
        }
        if ($password === "") {
            $field_errors["password"] = "Enter your password.";
        }
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role, account_status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (!password_verify($password, $user["password"])) {
                $failed_attempts = record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
            } elseif ($user["account_status"] === "disabled") {
                $message = "Your account has been disabled by the admin.";
            } else {
                $last_login_update_succeeded = false;
                $last_login_stmt = null;

                try {
                    $last_login_stmt = $conn->prepare(
                        "UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ? AND account_status = 'active'"
                    );
                    if ($last_login_stmt) {
                        $last_login_stmt->bind_param("i", $user["id"]);
                        $last_login_update_succeeded = $last_login_stmt->execute()
                            && $last_login_stmt->affected_rows === 1;
                    }
                } catch (mysqli_sql_exception $e) {
                    $last_login_update_succeeded = false;
                }

                if ($last_login_stmt) {
                    $last_login_stmt->close();
                }

                if (!$last_login_update_succeeded) {
                    http_response_code(503);
                    $message = "Login is temporarily unavailable. Please try again later.";
                } else {
                    clear_rate_limit($ip_address, $endpoint);

                    session_regenerate_id(true);
                    $_SESSION["user_id"]   = (int)$user["id"];
                    $_SESSION["user_name"] = $user["name"];
                    $_SESSION["role"]      = $user["role"];

                    header("Location: dashboard.php");
                    exit;
                }
            }
        } else {
            $failed_attempts = record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
        }

        if (isset($failed_attempts)) {
            if ($failed_attempts >= $max_attempts) {
                $message = "Login attempts from this IP are temporarily restricted for 20 minutes.";
            } else {
                $remaining_attempts = $max_attempts - $failed_attempts;
                $message = "Invalid email or password. {$remaining_attempts} attempts remaining before temporary lockout.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f6f9">
    <title>Login | Portfolio Management System</title>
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
            <p>Access your investment & Demat portfolio</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-error" role="alert" aria-live="polite">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="name@example.com" required autocomplete="email"<?= !empty($field_errors["email"]) ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
                <?php if (!empty($field_errors["email"])): ?>
                    <p class="field-error" id="email-error"><?= htmlspecialchars($field_errors["email"]) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <div class="auth-password-heading">
                    <label for="password">Password</label>
                    <a href="forgot_password.php">Forgot password?</a>
                </div>
                <div class="password-field">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password"<?= !empty($field_errors["password"]) ? ' aria-invalid="true" aria-describedby="password-error"' : '' ?>>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                    </button>
                </div>
                <?php if (!empty($field_errors["password"])): ?>
                    <p class="field-error" id="password-error"><?= htmlspecialchars($field_errors["password"]) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                Sign In
            </button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Create an account</a>
        </div>
    </div>
</main>

<script src="assets/js/password-toggle.js" defer></script>
</body>
</html>