<?php
require_once "includes/auth.php";

$target_id = filter_input(INPUT_GET, "u", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 0;

if ($target_id <= 0 || ($target_id !== $current_user_id && ($current_user["role"] ?? "") !== "admin")) {
    http_response_code(403);
    exit;
}

$stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$avatar_name = $row && !empty($row["avatar"]) ? basename((string) $row["avatar"]) : "";
$file_path = __DIR__ . "/assets/uploads/avatars/" . $avatar_name;

if ($avatar_name === "" || !is_file($file_path)) {
    http_response_code(404);
    exit;
}

$mime_types = [
    "jpg" => "image/jpeg",
    "png" => "image/png",
    "webp" => "image/webp",
    "gif" => "image/gif",
];
$extension = strtolower(pathinfo($avatar_name, PATHINFO_EXTENSION));

if (!isset($mime_types[$extension])) {
    http_response_code(404);
    exit;
}

header("Content-Type: " . $mime_types[$extension]);
header("Content-Length: " . filesize($file_path));
header("Cache-Control: private, max-age=300");
readfile($file_path);
