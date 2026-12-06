<?php
require_once __DIR__ . "/../config/app.php";

if (defined("APP_TIMEZONE")) {
    date_default_timezone_set(APP_TIMEZONE);
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_trans_sid", "0");
    ini_set("session.gc_maxlifetime", "1800");

    $is_https = !empty($_SERVER["HTTPS"])
        && strtolower((string) $_SERVER["HTTPS"]) !== "off";

    session_set_cookie_params([
        "lifetime" => 1800,
        "path" => "/",
        "secure" => $is_https,
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_start();

    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header_remove("X-Powered-By");
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (!function_exists("verify_csrf_token")) {
    function verify_csrf_token(?string $token): bool
    {
        return is_string($token)
            && $token !== ""
            && isset($_SESSION["csrf_token"])
            && is_string($_SESSION["csrf_token"])
            && hash_equals($_SESSION["csrf_token"], $token);
    }
}

if (!function_exists("e")) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("csv_safe_cell")) {
    function csv_safe_cell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== "" && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
?>