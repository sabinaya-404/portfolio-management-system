<?php
require_once "../includes/admin-auth.php";

$message = "";
$message_type = "error";
$search = trim((string) ($_GET["search"] ?? ""));

$flash = $_SESSION["admin_users_flash"] ?? null;
unset($_SESSION["admin_users_flash"]);
if ($flash) {
    $message = (string) ($flash["message"] ?? "");
    $message_type = !empty($flash["success"]) ? "success" : "error";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $message = "Your session expired. Refresh the page and try again.";
    } else {
        $action = (string) ($_POST["action"] ?? "");
        $target_id = filter_var($_POST["user_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

        if (!in_array($action, ["toggle_status", "toggle_role"], true) || $target_id === false || $target_id === null) {
            $message = "Invalid user action.";
        } elseif ($target_id === $current_user_id) {
            $message = "You cannot change your own account status or role.";
        } else {
            $conn->begin_transaction();
            try {
                $target_stmt = $conn->prepare("SELECT role, account_status FROM users WHERE id = ? FOR UPDATE");
                $target_stmt->bind_param("i", $target_id);
                $target_stmt->execute();
                $target = $target_stmt->get_result()->fetch_assoc();
                $target_stmt->close();

                if (!$target) {
                    $conn->rollback();
                    $message = "User was not found.";
                } else {
                    $would_remove_active_admin = $target["role"] === "admin" && $target["account_status"] === "active"
                        && ($action === "toggle_role" || $action === "toggle_status");
                    $active_admin_count = 0;
                    if ($would_remove_active_admin) {
                        $count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM users WHERE role = 'admin' AND account_status = 'active'");
                        $count_stmt->execute();
                        $active_admin_count = (int) $count_stmt->get_result()->fetch_assoc()["total"];
                        $count_stmt->close();
                    }

                    if ($would_remove_active_admin && $active_admin_count <= 1) {
                        $conn->rollback();
                        $message = "The last active admin cannot be disabled or demoted.";
                    } elseif ($action === "toggle_status") {
                        $stmt = $conn->prepare("UPDATE users SET account_status = CASE WHEN account_status = 'active' THEN 'disabled' ELSE 'active' END WHERE id = ?");
                        $stmt->bind_param("i", $target_id);
                        $stmt->execute();
                        $stmt->close();
                        $conn->commit();
                        $message_type = "success";
                        $message = "Account status updated.";
                    } else {
                        $stmt = $conn->prepare("UPDATE users SET role = CASE WHEN role = 'admin' THEN 'user' ELSE 'admin' END WHERE id = ?");
                        $stmt->bind_param("i", $target_id);
                        $stmt->execute();
                        $stmt->close();
                        $conn->commit();
                        $message_type = "success";
                        $message = "User role updated.";
                    }
                }
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $message = "Unable to update the user. Please try again.";
            }
        }
    }

    $_SESSION["admin_users_flash"] = ["message" => $message, "success" => $message_type === "success"];
    header("Location: users.php");
    exit;
}

$where = "";
$params = [];
if ($search !== "") {
    $where = " WHERE name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
    $term = like_term($search);
    $params = [$term, $term];
}

$count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM users" . $where);
if ($params) {
    $count_stmt->bind_param("ss", $params[0], $params[1]);
}
$count_stmt->execute();
$total_users = (int) $count_stmt->get_result()->fetch_assoc()["total"];
$count_stmt->close();

$per_page = 25;
$total_pages = max(1, (int) ceil($total_users / $per_page));
$page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 1;
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$query = "SELECT id, name, email, role, account_status, last_login_at, created_at FROM users"
    . $where . " ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param("ssii", $params[0], $params[1], $per_page, $offset);
} else {
    $stmt->bind_param("ii", $per_page, $offset);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$page_title = "Manage Users";
$page_heading = "Manage Users";
$active_page = "admin-users";
require_once "../includes/header.php";
?>
<?php if ($message !== ""): ?><div class="alert <?= $message_type === "success" ? "alert-success" : "alert-error" ?>" role="<?= $message_type === "success" ? "status" : "alert" ?>"><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
<section class="dashboard-card open-panel admin-section" aria-labelledby="users-heading">
    <div class="card-header"><h2 id="users-heading">Users</h2><form method="get" class="filter-inline"><label class="visually-hidden" for="user-search">Search users</label><input id="user-search" name="search" type="search" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Name or email"><button type="submit" class="primary-button">Search</button></form></div>
    <?php if (!$users): ?><div class="empty-state"><h3>No users found</h3><p>Try a different name or email search.</p></div><?php else: ?><div class="holdings-table-wrap"><table class="holdings-table"><thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last login</th><th scope="col">Joined</th><th scope="col">Actions</th></tr></thead><tbody>
    <?php foreach ($users as $user): ?><tr><th scope="row"><?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></th><td><?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8") ?></td><td><?= htmlspecialchars(ucfirst($user["role"]), ENT_QUOTES, "UTF-8") ?></td><td><span class="status-badge <?= $user["account_status"] === "disabled" ? "status-danger" : "" ?>"><?= htmlspecialchars(ucfirst($user["account_status"]), ENT_QUOTES, "UTF-8") ?></span></td><td><?= $user["last_login_at"] ? htmlspecialchars(date("M j, Y H:i", strtotime($user["last_login_at"])), ENT_QUOTES, "UTF-8") : "Never" ?></td><td><?= htmlspecialchars(date("M j, Y", strtotime($user["created_at"])), ENT_QUOTES, "UTF-8") ?></td><td>
        <?php if ((int) $user["id"] === $current_user_id): ?><span class="muted-cell">You</span><?php else: ?>
            <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>"><button type="submit" class="action-link<?= $user["account_status"] === "active" ? "-danger" : "" ?>" aria-label="<?= $user["account_status"] === "active" ? "Disable" : "Enable" ?> account for <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?>"><?= $user["account_status"] === "active" ? "Disable" : "Enable" ?></button></form>
            <form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"><input type="hidden" name="action" value="toggle_role"><input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>"><button type="submit" class="action-link" aria-label="<?= $user["role"] === "admin" ? "Change role to user for" : "Change role to admin for" ?> <?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?>"><?= $user["role"] === "admin" ? "Make user" : "Make admin" ?></button></form>
        <?php endif; ?>
    </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Users pages">
            <?php if ($page > 1): ?>
                <a class="action-link" href="users.php?<?= htmlspecialchars(http_build_query(["search" => $search, "page" => $page - 1]), ENT_QUOTES, "UTF-8") ?>">Previous</a>
            <?php endif; ?>
            <span class="muted-cell">Page <?= $page ?> of <?= $total_pages ?></span>
            <?php if ($page < $total_pages): ?>
                <a class="action-link" href="users.php?<?= htmlspecialchars(http_build_query(["search" => $search, "page" => $page + 1]), ENT_QUOTES, "UTF-8") ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require_once "../includes/footer.php"; ?>