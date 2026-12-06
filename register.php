<?php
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
$name = "";
$email = "";

$ip_address = get_client_ip();
$endpoint = "register";
$max_attempts = 5;
$window_seconds = 900;
$lockout_seconds = 900;

if (is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds, $lockout_seconds)) {
    http_response_code(429);
    $message = "Too many registration attempts. Please try again later.";
}

if ($message === "" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim((string) ($_POST["name"] ?? ""));
    $email = strtolower(trim((string) ($_POST["email"] ?? "")));
    $password = (string) ($_POST["password"] ?? "");
    $confirm_password = (string) ($_POST["confirm_password"] ?? "");

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired. Please refresh the page and try again.";
    } elseif ($name === "" || $email === "" || $password === "" || $confirm_password === "") {
        $message = "Please fill in all required fields.";
    } elseif (mb_strlen($name) > 100) {
        $message = "Full name cannot exceed 100 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } elseif (strlen($email) > 150) {
        $message = "Email address cannot exceed 150 characters.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
    } elseif (strlen($password) > 72) {
        $message = "Password cannot exceed 72 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $message = "Password must include at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $message = "Password must include at least one lowercase letter.";
    } elseif (!preg_match('/\d/', $password)) {
        $message = "Password must include at least one number.";
    } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $message = "Password must include at least one special character.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } else {
        $failed_attempts = record_failed_attempt($ip_address, $endpoint, $window_seconds, $max_attempts, $lockout_seconds);
        if ($failed_attempts > $max_attempts) {
            http_response_code(429);
            $message = "Too many registration attempts. Please try again later.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();
            $existing = $check->get_result();
            $email_taken = $existing && $existing->num_rows > 0;
            $check->close();

            if ($email_taken) {
                $message_type = "success";
                $message = "If this email is available, your account has been created. You can sign in now.";
                $name = "";
                $email = "";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $email, $hashed_password);

                if ($stmt->execute()) {
                    $message = "Account created. You can sign in now.";
                    $message_type = "success";
                    $name = "";
                    $email = "";
                    clear_rate_limit($ip_address, $endpoint);
                } else {
                    $message = "Registration failed. Please try again.";
                    log_error("User registration insert failed for email: " . $email, "register");
                }
                $stmt->close();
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
    <link rel="icon" href="assets/images/favicon.ico" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="assets/images/logo.svg">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">
    <meta name="theme-color" content="#f8f9fa">
    <title>Create account | DematLedger</title>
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
            <h1 id="auth-heading">Create an account</h1>

            <?php if ($message !== ""): ?>
                <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" maxlength="100" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" placeholder="Your full name" required autocomplete="name">
                </div>

                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" maxlength="72" placeholder="At least 8 characters" required autocomplete="new-password" aria-describedby="password-rules">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                    <p class="form-help" id="password-rules">8 to 72 characters, with upper and lower case, a number, and a symbol.</p>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm password</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" maxlength="72" placeholder="Repeat your password" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Create account</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </section>
</main>

<script src="assets/js/password-toggle.js" defer></script>
</body>
</html>
