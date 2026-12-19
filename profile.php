<?php
require_once "includes/auth.php";
require_once "config/database.php";
require_once "includes/logger.php";
require_once "includes/rate_limit.php";

$message = "";
$message_type = "error";

$stmt = $conn->prepare("SELECT id, name, email, role, created_at, last_login_at, avatar FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $current_user_id);
$stmt->execute();
$user_record = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrf_token = (string) ($_POST["csrf_token"] ?? "");
    $action = (string) ($_POST["action"] ?? "");

    if (!verify_csrf_token($csrf_token)) {
        $message = "Your session expired. Refresh the page and try again.";
    } elseif ($action === "upload_avatar") {
        $avatar_dir = __DIR__ . "/assets/uploads/avatars";
        $rate_key = "user:" . $current_user_id;

        if (is_rate_limited($rate_key, "avatar", 5, 3600, 3600)) {
            $message = "Upload limit reached. Please try again later.";
        } elseif (!isset($_FILES["avatar"]) || $_FILES["avatar"]["error"] === UPLOAD_ERR_NO_FILE) {
            $message = "Choose a photo to upload first.";
        } elseif ($_FILES["avatar"]["error"] !== UPLOAD_ERR_OK) {
            $message = "The upload failed. Please try again.";
        } else {
            $file = $_FILES["avatar"];
            $detected = @getimagesize($file["tmp_name"]);
            $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp", "image/gif" => "gif"];

            if (!$detected || !isset($allowed[$detected["mime"]])) {
                $message = "That file is not a supported image. Use JPG, PNG, WebP or GIF.";
                record_failed_attempt($rate_key, "avatar", 3600, 5, 3600);
            } elseif (($detected[0] * $detected[1]) > 16000000 || $detected[0] > 6000 || $detected[1] > 6000) {
                $message = "Those image dimensions are too large. Use a smaller photo.";
                record_failed_attempt($rate_key, "avatar", 3600, 5, 3600);
            } elseif ($file["size"] > 2 * 1024 * 1024) {
                $message = "That photo is too big. It must be 2MB or smaller.";
                record_failed_attempt($rate_key, "avatar", 3600, 5, 3600);
            } else {
                if (!is_dir($avatar_dir)) {
                    mkdir($avatar_dir, 0755, true);
                }
                $filename = "user_" . $current_user_id . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$detected["mime"]];
                if (move_uploaded_file($file["tmp_name"], $avatar_dir . "/" . $filename)) {
                    $avatar_stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $avatar_stmt->bind_param("si", $filename, $current_user_id);
                    if ($avatar_stmt->execute()) {
                        if (!empty($user_record["avatar"])) {
                            $old_avatar = $avatar_dir . "/" . basename((string) $user_record["avatar"]);
                            if (is_file($old_avatar)) {
                                unlink($old_avatar);
                            }
                        }
                        $user_record["avatar"] = $filename;
                        $current_user["avatar"] = $filename;
                        clear_rate_limit($rate_key, "avatar");
                        $message = "Profile photo updated.";
                        $message_type = "success";
                        log_info("User {$current_user_id} updated their profile photo.", "profile");
                    } else {
                        unlink($avatar_dir . "/" . $filename);
                        $message = "Could not save the photo.";
                    }
                    $avatar_stmt->close();
                } else {
                    $message = "Could not save the upload.";
                }
            }
        }
    } elseif ($action === "remove_avatar") {
        if (!empty($user_record["avatar"])) {
            $old_avatar = __DIR__ . "/assets/uploads/avatars/" . basename((string) $user_record["avatar"]);
            if (is_file($old_avatar)) {
                unlink($old_avatar);
            }
            $remove_stmt = $conn->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
            $remove_stmt->bind_param("i", $current_user_id);
            if ($remove_stmt->execute()) {
                $user_record["avatar"] = null;
                $current_user["avatar"] = null;
                $message = "Profile photo removed.";
                $message_type = "success";
            } else {
                $message = "Could not remove the photo right now.";
            }
            $remove_stmt->close();
        }
    } elseif ($action === "update_profile") {
        $new_name = trim((string) ($_POST["name"] ?? ""));
        if ($new_name === "" || mb_strlen($new_name) > 100) {
            $message = "Enter a valid full name (1 to 100 characters).";
        } else {
            $update = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $update->bind_param("si", $new_name, $current_user_id);
            if ($update->execute()) {
                $_SESSION["user_name"] = $new_name;
                $current_user_name = $new_name;
                $user_record["name"] = $new_name;
                $message = "Profile name updated.";
                $message_type = "success";
            } else {
                $message = "Unable to update profile right now.";
            }
            $update->close();
        }
    } elseif ($action === "change_password") {
        $current_password = (string) ($_POST["current_password"] ?? "");
        $new_password = (string) ($_POST["new_password"] ?? "");
        $confirm_password = (string) ($_POST["confirm_password"] ?? "");

        $pw_stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $pw_stmt->bind_param("i", $current_user_id);
        $pw_stmt->execute();
        $pw_row = $pw_stmt->get_result()->fetch_assoc();
        $pw_stmt->close();

        if (!$pw_row || !password_verify($current_password, (string) $pw_row["password"])) {
            $message = "Current password is incorrect.";
        } elseif (strlen($new_password) < 8) {
            $message = "New password must be at least 8 characters long.";
        } elseif (strlen($new_password) > 72) {
            $message = "New password cannot exceed 72 characters.";
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $message = "New password must include at least one uppercase letter.";
        } elseif (!preg_match('/[a-z]/', $new_password)) {
            $message = "New password must include at least one lowercase letter.";
        } elseif (!preg_match('/\d/', $new_password)) {
            $message = "New password must include at least one number.";
        } elseif (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
            $message = "New password must include at least one special character.";
        } elseif ($new_password !== $confirm_password) {
            $message = "New passwords do not match.";
        } elseif (password_verify($new_password, (string) $pw_row["password"])) {
            $message = "Choose a new password that differs from your current one.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $pw_update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $pw_update->bind_param("si", $hashed, $current_user_id);
            if ($pw_update->execute()) {
                session_regenerate_id(true);
                $message = "Password updated successfully.";
                $message_type = "success";
                log_info("User {$current_user_id} changed their password.", "profile");
            } else {
                $message = "Unable to update password right now.";
            }
            $pw_update->close();
        }
    } else {
        $message = "Unsupported action.";
    }
}

$stats_stmt = $conn->prepare(
    "SELECT
        (SELECT COUNT(*) FROM demat_accounts WHERE user_id = ?) AS demat_count,
        (SELECT COUNT(*) FROM holdings AS h INNER JOIN demat_accounts AS d ON d.id = h.demat_id WHERE d.user_id = ?) AS holdings_count,
        (SELECT COUNT(DISTINCT h.company_id) FROM holdings AS h INNER JOIN demat_accounts AS d ON d.id = h.demat_id WHERE d.user_id = ?) AS companies_count"
);
$stats_stmt->bind_param("iii", $current_user_id, $current_user_id, $current_user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

$page_title = "Profile & Security";
$page_category = "ACCOUNT";
$page_heading = "Profile & Security";
$active_page = "profile";

require_once "includes/header.php";
?>

<?php if ($message !== ""): ?>
    <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $message_type === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
        <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
    </div>
<?php endif; ?>

<div class="pfl">
    <div class="pfl-card pfl-header">
        <div class="pfl-avatar-wrap">
            <label for="avatar" class="pfl-avatar" aria-label="Change profile photo">
                <?php if (!empty($user_record["avatar"])): ?>
                    <img src="avatar.php?u=<?= (int) $user_record["id"] ?>" alt="<?= htmlspecialchars((string) ($user_record["name"] ?? $current_user_name), ENT_QUOTES, "UTF-8") ?>">
                <?php else: ?>
                    <span class="pfl-avatar-letter"><?= htmlspecialchars(strtoupper(substr((string) ($user_record["name"] ?? $current_user_name), 0, 1)), ENT_QUOTES, "UTF-8") ?></span>
                <?php endif; ?>
                <span class="pfl-avatar-edit" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg></span>
            </label>
            <?php if (!empty($user_record["avatar"])): ?>
                <button type="submit" form="removeAvatarForm" class="pfl-avatar-remove">Remove photo</button>
            <?php endif; ?>
        </div>
        <h2 class="pfl-name"><?= htmlspecialchars((string) ($user_record["name"] ?? $current_user_name), ENT_QUOTES, "UTF-8") ?></h2>
        <p class="pfl-meta"><?= htmlspecialchars((string) ($user_record["email"] ?? ""), ENT_QUOTES, "UTF-8") ?></p>
        <span class="pfl-role-badge"><?= ($user_record["role"] ?? "") === "admin" ? "Administrator" : "User" ?></span>

        <div class="pfl-stats">
            <div class="pfl-stat">
                <span class="pfl-stat-num"><?= number_format((int) ($stats["demat_count"] ?? 0)) ?></span>
                <span class="pfl-stat-label">Demat accounts</span>
            </div>
            <div class="pfl-stat-divider" aria-hidden="true"></div>
            <div class="pfl-stat">
                <span class="pfl-stat-num"><?= number_format((int) ($stats["holdings_count"] ?? 0)) ?></span>
                <span class="pfl-stat-label">Holdings</span>
            </div>
            <div class="pfl-stat-divider" aria-hidden="true"></div>
            <div class="pfl-stat">
                <span class="pfl-stat-num"><?= number_format((int) ($stats["companies_count"] ?? 0)) ?></span>
                <span class="pfl-stat-label">Companies</span>
            </div>
        </div>
    </div>

    <form method="post" action="profile.php" enctype="multipart/form-data" class="visually-hidden" id="avatarForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
        <input type="hidden" name="action" value="upload_avatar">
        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
    </form>

    <?php if (!empty($user_record["avatar"])): ?>
        <form method="post" action="profile.php" class="visually-hidden" id="removeAvatarForm" onsubmit="return confirm('Remove your profile photo?');" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
            <input type="hidden" name="action" value="remove_avatar">
        </form>
    <?php endif; ?>

    <nav class="pfl-card pfl-links" aria-label="Account links">
        <a href="#profile-details-heading" class="pfl-link">
            <span class="pfl-link-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
            <span class="pfl-link-text">Edit profile</span>
            <svg class="pfl-link-chevr" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
        <a href="#password-security-heading" class="pfl-link">
            <span class="pfl-link-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10Z"/></svg></span>
            <span class="pfl-link-text">Change password</span>
            <svg class="pfl-link-chevr" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
        <a href="export_holdings.php" class="pfl-link">
            <span class="pfl-link-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></span>
            <span class="pfl-link-text">Export holdings (CSV)</span>
            <svg class="pfl-link-chevr" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
        <?php if (($user_record["role"] ?? "") === "admin"): ?>
            <a href="admin/dashboard.php" class="pfl-link">
                <span class="pfl-link-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg></span>
                <span class="pfl-link-text">Admin dashboard</span>
                <svg class="pfl-link-chevr" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </a>
        <?php endif; ?>
    </nav>

    <div class="profile-forms-stack">
        <section class="form-sheet" aria-labelledby="profile-details-heading">
            <div class="form-sheet-header">
                <h3 class="form-heading" id="profile-details-heading">Display details</h3>
                <p class="form-intro">Update the name shown in your workspace header.</p>
            </div>
            <form method="post" action="profile.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label for="profile_name">Full name</label>
                    <input type="text" id="profile_name" name="name" maxlength="100" required value="<?= htmlspecialchars((string) ($user_record["name"] ?? ""), ENT_QUOTES, "UTF-8") ?>" autocomplete="name">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Save name</button>
                </div>
            </form>
        </section>

        <section class="form-sheet" aria-labelledby="password-security-heading">
            <div class="form-sheet-header">
                <h3 class="form-heading" id="password-security-heading">Change password</h3>
                <p class="form-intro">Use 8 to 72 characters with upper and lower case letters, a number, and a symbol.</p>
            </div>
            <form method="post" action="profile.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="current_password">Current password</label>
                    <div class="password-field">
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="new_password">New password</label>
                    <div class="password-field">
                        <input type="password" id="new_password" name="new_password" maxlength="72" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm new password</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" maxlength="72" required autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12s3.5-6.5 9-6.5S21 12 21 12s-3.5 6.5-9 6.5S3 12 3 12Z"/><circle cx="12" cy="12" r="2.8"/><path class="eye-slash" d="M4 4l16 16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Update password</button>
                </div>
            </form>
        </section>
    </div>

    <p class="pfl-footnote">Member since <?= !empty($user_record["created_at"]) ? htmlspecialchars(date("M j, Y", strtotime((string) $user_record["created_at"])), ENT_QUOTES, "UTF-8") : "Not available" ?> &middot; Last sign-in <?= !empty($user_record["last_login_at"]) ? htmlspecialchars(date("M j, Y g:i A", strtotime((string) $user_record["last_login_at"])), ENT_QUOTES, "UTF-8") : "Current session" ?></p>
</div>

<script>
    document.getElementById("avatar")?.addEventListener("change", function () {
        this.form?.requestSubmit();
    });
</script>
<script src="assets/js/password-toggle.js" defer></script>
<?php require_once "includes/footer.php"; ?>
