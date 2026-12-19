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
$field_errors = [];

$ip_address = get_client_ip();
$endpoint = "register";
$max_attempts = 3;
$window_seconds = 900;

if (is_rate_limited($ip_address, $endpoint, $max_attempts, $window_seconds)) {
    http_response_code(429);
    $message = "Too many registration attempts. Please try again later.";
    $message_type = "error";
    $_POST = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validate_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired or the request was invalid. Please try again.";
    } else {
        $name             = trim($_POST["name"] ?? "");
        $email            = strtolower(trim($_POST["email"] ?? ""));
        $password         = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
            if ($name === "") {
                $field_errors["name"] = "Enter your full name.";
            }
            if ($email === "") {
                $field_errors["email"] = "Enter your email address.";
            }
            if ($password === "") {
                $field_errors["password"] = "Enter a password.";
            }
            if ($confirm_password === "") {
                $field_errors["confirm_password"] = "Repeat your password.";
            }
        } else {
            record_failed_attempt($ip_address, $endpoint, $window_seconds);

            if (mb_strlen($name) > 100) {
                $field_errors["name"] = "Full name cannot exceed 100 characters.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $field_errors["email"] = "Please enter a valid email address.";
            } elseif (strlen($email) > 150) {
                $field_errors["email"] = "Email address cannot exceed 150 characters.";
            } elseif (strlen($password) < 8) {
                $field_errors["password"] = "Password must be at least 8 characters long.";
            } elseif (strlen($password) > 72) {
                $field_errors["password"] = "Password cannot exceed 72 characters.";
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $field_errors["password"] = "Password must contain at least one uppercase letter.";
            } elseif (!preg_match('/[a-z]/', $password)) {
                $field_errors["password"] = "Password must contain at least one lowercase letter.";
            } elseif (!preg_match('/\d/', $password)) {
                $field_errors["password"] = "Password must contain at least one digit.";
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $field_errors["password"] = "Password must contain at least one special character.";
            } elseif ($password !== $confirm_password) {
                $field_errors["confirm_password"] = "Passwords do not match.";
            } else {
                $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $check->bind_param("s", $email);
                $check->execute();

                if ($check->get_result()->num_rows > 0) {
                    $field_errors["email"] = "An account with this email already exists.";
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $name, $email, $hashedPassword);

                    if ($stmt->execute()) {
                        $message = "Registration successful. You can now log in.";
                        $message_type = "success";
                        clear_rate_limit($ip_address, $endpoint);
                    } else {
                        $message = "Registration failed. Please try again.";
                    }
                    $stmt->close();
                }
                $check->close();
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
    <title>Create Account | Portfolio Management System</title>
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
            <h1>Create an Account</h1>
            <p>Start tracking your Demat portfolios today</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" maxlength="100" placeholder="John Doe" required autocomplete="name"<?= !empty($field_errors["name"]) ? ' aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                <?php if (!empty($field_errors["name"])): ?>
                    <p class="field-error" id="name-error"><?= htmlspecialchars($field_errors["name"]) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" maxlength="150" placeholder="name@example.com" required autocomplete="email"<?= !empty($field_errors["email"]) ? ' aria-invalid="true" aria-describedby="email-error"' : '' ?>>
                <?php if (!empty($field_errors["email"])): ?>
                    <p class="field-error" id="email-error"><?= htmlspecialchars($field_errors["email"]) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" maxlength="72" placeholder="8-72 characters, include uppercase, lowercase, digit, special" required autocomplete="new-password"<?= !empty($field_errors["password"]) ? ' aria-invalid="true" aria-describedby="password-error"' : '' ?>>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                    </button>
                </div>
                <small class="form-help">8 to 72 characters with at least one uppercase letter, one lowercase letter, one digit, and one special character.</small>
                <?php if (!empty($field_errors["password"])): ?>
                    <p class="field-error" id="password-error"><?= htmlspecialchars($field_errors["password"]) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-field">
                    <input type="password" id="confirm_password" name="confirm_password" maxlength="72" placeholder="Repeat your password" required autocomplete="new-password"<?= !empty($field_errors["confirm_password"]) ? ' aria-invalid="true" aria-describedby="confirm-password-error"' : '' ?>>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                    </button>
                </div>
                <?php if (!empty($field_errors["confirm_password"])): ?>
                    <p class="field-error" id="confirm-password-error"><?= htmlspecialchars($field_errors["confirm_password"]) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                Create Account
            </button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Sign In</a>
        </div>
    </main>
</div>

<script src="assets/js/password-toggle.js" defer></script>
</body>
</html>