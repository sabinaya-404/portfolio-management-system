<?php
require_once __DIR__ . "/auth.php";

if (($current_user["role"] ?? "") !== "admin" || ($current_user["account_status"] ?? "") !== "active") {
    header("Location: ../dashboard.php");
    exit;
}

$current_user_role = "admin";
$base_path = "../";
$asset_path = "../assets/";
