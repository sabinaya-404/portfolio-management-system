<?php

$host = "localhost";
$dbname = "portfolio_management";
$username = "root";
$password = "";

// Public base URL used to build password-reset links. Never derive this
// from the request Host header.
$base_url = "http://localhost/portfolio-management-system";

// The codebase checks return values (execute() === false), so keep the
// pre-8.1 error mode instead of exceptions.
mysqli_report(MYSQLI_REPORT_ERROR);

$conn = @new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(503);
    die("Database service is currently unavailable. Please ensure MySQL is running and try again later.");
}

$conn->set_charset("utf8mb4");