<?php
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
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (!function_exists("verify_csrf_token")) {
    function verify_csrf_token(mixed $token): bool
    {
        return is_string($token)
            && $token !== ""
            && !empty($_SESSION["csrf_token"])
            && hash_equals((string) $_SESSION["csrf_token"], $token);
    }
}

if (!function_exists("request_string")) {
    /** Scalar-safe request field read: returns "" for missing/array values. */
    function request_string(array $source, string $key): string
    {
        $value = $source[$key] ?? "";
        return is_scalar($value) ? (string) $value : "";
    }
}

if (!function_exists("password_fingerprint")) {
    function password_fingerprint(string $passwordHash): string
    {
        return hash("sha256", $passwordHash);
    }
}

if (!function_exists("like_term")) {
    /** Build a LIKE pattern matching the term literally (escape char: !). */
    function like_term(string $term): string
    {
        return "%" . str_replace(["!", "%", "_"], ["!!", "!%", "!_"], $term) . "%";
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