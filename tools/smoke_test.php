<?php
/**
 * Smoke test for the Portfolio Management System.
 *
 * Runs a syntax check on every PHP file, starts PHP's built-in server, and
 * checks the public pages plus the login redirect for protected pages.
 * Set SMOKE_EMAIL and SMOKE_PASSWORD to also check an authenticated session.
 *
 * Usage (from the project root, with MySQL running):
 *   php tools/smoke_test.php
 *   $env:SMOKE_EMAIL="you@example.com"; $env:SMOKE_PASSWORD="..."; php tools/smoke_test.php
 *
 * The public-page checks only read data. With SMOKE_EMAIL and SMOKE_PASSWORD
 * set, the login check updates that user's last_login_at and touches
 * rate_limits, so run it against a local development database.
 */

$root = dirname(__DIR__);
$php = PHP_BINARY;
$passes = 0;
$failures = 0;

function check(string $name, bool $ok, string $detail = ""): void
{
    global $passes, $failures;
    if ($ok) {
        $passes++;
        echo "PASS  {$name}\n";
    } else {
        $failures++;
        echo "FAIL  {$name}" . ($detail !== "" ? "  ({$detail})" : "") . "\n";
    }
}

function http_request(string $url, array $opts = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    if (!empty($opts["jar"])) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $opts["jar"]);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $opts["jar"]);
    }
    if (!empty($opts["post"])) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($opts["post"]));
    }
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    return [
        "code" => $code,
        "headers" => is_string($resp) ? substr($resp, 0, $headerSize) : "",
        "body" => is_string($resp) ? substr($resp, $headerSize) : "",
    ];
}

function csrf_token(string $html): string
{
    return preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m) ? $m[1] : "";
}

// 1. Syntax check every PHP file.
echo "== PHP syntax ==\n";
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
$lint_failures = [];
foreach ($iterator as $file) {
    if ($file->getExtension() !== "php") {
        continue;
    }
    exec(escapeshellarg($php) . " -l " . escapeshellarg($file->getPathname()) . " 2>&1", $out, $code);
    if ($code !== 0) {
        $lint_failures[] = $file->getPathname();
    }
    $out = [];
}
check("all PHP files parse", $lint_failures === [], implode(", ", $lint_failures));

// 2. Start the built-in server on a free port.
$port = null;
for ($candidate = 8099; $candidate <= 8110; $candidate++) {
    $sock = @fsockopen("127.0.0.1", $candidate, $errno, $errstr, 0.1);
    if ($sock === false) {
        $port = $candidate;
        break;
    }
    fclose($sock);
}
if ($port === null) {
    fwrite(STDERR, "No free port found for the test server.\n");
    exit(1);
}

$log = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "pms-smoke-server.log";
// Array form runs php.exe directly (no shell), so proc_terminate stops the server.
$cmd = [$php, "-S", "127.0.0.1:{$port}", "-t", $root];
$proc = proc_open($cmd, [1 => ["file", $log, "a"], 2 => ["file", $log, "a"]], $pipes);
if (!is_resource($proc)) {
    fwrite(STDERR, "Could not start the test server.\n");
    exit(1);
}

register_shutdown_function(function () use ($proc) {
    proc_terminate($proc);
    proc_close($proc);
});

$ready = false;
for ($i = 0; $i < 25; $i++) {
    $sock = @fsockopen("127.0.0.1", $port, $errno, $errstr, 0.2);
    if ($sock !== false) {
        $ready = true;
        fclose($sock);
        break;
    }
    usleep(200000);
}
check("test server started", $ready, "see {$log}");
if (!$ready) {
    exit(1);
}

$base = "http://127.0.0.1:{$port}";
$jar = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "pms-smoke-cookies.txt";
@unlink($jar);

// 3. Public pages.
echo "\n== Public pages ==\n";
$landing = http_request("{$base}/index.php");
check("landing loads", $landing["code"] === 200 && str_contains($landing["body"], "Portfolio Manager"), "HTTP {$landing["code"]}");

$login = http_request("{$base}/login.php");
check("login loads", $login["code"] === 200 && str_contains($login["body"], 'name="email"'), "HTTP {$login["code"]}");

$register = http_request("{$base}/register.php");
check("register loads", $register["code"] === 200 && str_contains($register["body"], 'name="confirm_password"'), "HTTP {$register["code"]}");

$forgot = http_request("{$base}/forgot_password.php");
check("forgot password loads", $forgot["code"] === 200 && str_contains($forgot["body"], 'name="email"'), "HTTP {$forgot["code"]}");

$protected = http_request("{$base}/dashboard.php");
check(
    "dashboard requires login",
    $protected["code"] === 302 && str_contains($protected["headers"], "login.php"),
    "HTTP {$protected["code"]}"
);

// 4. Optional authenticated checks.
$email = getenv("SMOKE_EMAIL");
$password = getenv("SMOKE_PASSWORD");
echo "\n== Authenticated pages ==\n";
if (!$email || !$password) {
    echo "SKIP  set SMOKE_EMAIL and SMOKE_PASSWORD to check a logged-in session\n";
} else {
    $login = http_request("{$base}/login.php", ["jar" => $jar]);
    $post = http_request("{$base}/login.php", [
        "jar" => $jar,
        "post" => ["csrf_token" => csrf_token($login["body"]), "email" => $email, "password" => $password],
    ]);
    check("login succeeds", $post["code"] === 302 && str_contains($post["headers"], "dashboard.php"), "HTTP {$post["code"]}");

    $dashboard = http_request("{$base}/dashboard.php", ["jar" => $jar]);
    check("dashboard loads", $dashboard["code"] === 200 && str_contains($dashboard["body"], "Current portfolio value"), "HTTP {$dashboard["code"]}");

    $holdings = http_request("{$base}/holdings.php", ["jar" => $jar]);
    check("holdings loads", $holdings["code"] === 200 && str_contains($holdings["body"], "Holdings"), "HTTP {$holdings["code"]}");

    $profile = http_request("{$base}/profile.php", ["jar" => $jar]);
    check("profile loads", $profile["code"] === 200 && str_contains($profile["body"], "Profile"), "HTTP {$profile["code"]}");

    $export = http_request("{$base}/export_holdings.php", ["jar" => $jar]);
    check("holdings export responds", $export["code"] === 200 && str_contains($export["headers"], "text/csv"), "HTTP {$export["code"]}");
}

@unlink($jar);
echo "\n{$passes} passed, {$failures} failed\n";
exit($failures > 0 ? 1 : 0);
