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
$rate_limited = is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds, $lockout_seconds);
if ($rate_limited) {
    http_response_code(429);
    $message = "Too many login attempts. Please try again later.";
}

if (!$rate_limited && $_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim((string) ($_POST["email"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired. Please refresh the page and try again.";
    } elseif ($email === "" || $password === "") {
        $message = "Enter both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role, account_status FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->num_rows === 1 ? $result->fetch_assoc() : null;
        $stmt->close();

        $login_failed = true;
        $failure_message = "Incorrect email or password.";

        $password_ok = false;
        if ($user) {
            $password_ok = password_verify($password, (string) $user["password"]);
        } else {
            password_verify($password, "$2y$10$ebrFsWounpvGNvgDuQ.TpenTlOhTRYbMwSrLKudeAWb1Hltvsg6wq");
        }

        if ($password_ok) {
            if (($user["account_status"] ?? "") === "disabled") {
                $login_failed = false;
                $message = "This account has been disabled. Contact an administrator for access.";
            } else {
                $last_login_update_succeeded = false;
                $last_login_stmt = null;

                try {
                    $last_login_stmt = $conn->prepare(
                        "UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ? AND account_status = 'active'"
                    );
                    if ($last_login_stmt) {
                        $user_id = (int) $user["id"];
                        $last_login_stmt->bind_param("i", $user_id);
                        $last_login_update_succeeded = $last_login_stmt->execute() && $last_login_stmt->affected_rows === 1;
                    }
                } catch (mysqli_sql_exception $e) {
                    $last_login_update_succeeded = false;
                }

                if ($last_login_stmt) {
                    $last_login_stmt->close();
                }

                if (!$last_login_update_succeeded) {
                    $login_failed = false;
                    http_response_code(503);
                    $message = "Sign-in is temporarily unavailable. Please try again.";
                } else {
                    $login_failed = false;
                    clear_rate_limit($ip_address, $endpoint);
                    session_regenerate_id(true);
                    $_SESSION["user_id"] = (int) $user["id"];
                    $_SESSION["user_name"] = (string) $user["name"];
                    $_SESSION["role"] = (string) $user["role"];
                    header("Location: dashboard.php");
                    exit;
                }
            }
        }

        if ($login_failed) {
            $failed_attempts = record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
            $message = $failed_attempts >= $max_attempts
                ? "Too many login attempts. Please try again later."
                : $failure_message;
        }
    }
}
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
    <title>Sign in | DematLedger</title>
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
            <h1 id="auth-heading">Sign in</h1>

            <?php if ($message !== ""): ?>
                <div class="alert alert-error" role="alert" aria-live="polite">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>

                <p class="forgot-row"><a href="forgot_password.php">Forgot password?</a></p>

                <button type="submit" class="btn btn-primary btn-block">Sign in</button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Create one</a>
            </div>
        </div>
    </section>
</main>

<script src="assets/js/password-toggle.js" defer></script>
</body>
</html>
