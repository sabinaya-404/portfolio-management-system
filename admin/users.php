<?php
require_once "../includes/admin-auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrf_token = (string) ($_POST["csrf_token"] ?? "");
    $action = (string) ($_POST["action"] ?? "");
    $target_user_id = filter_var($_POST["user_id"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

    if (!verify_csrf_token($csrf_token)) {
        $_SESSION["admin_users_flash"] = ["message" => "Your session expired. Refresh the page and try again.", "success" => false];
    } elseif ($target_user_id === false || $target_user_id === null) {
        $_SESSION["admin_users_flash"] = ["message" => "Invalid user selected.", "success" => false];
    } elseif ((int) $target_user_id === $current_user_id) {
        $_SESSION["admin_users_flash"] = ["message" => "You cannot modify your own role or account status here.", "success" => false];
    } elseif ($action === "toggle_status") {
        $stmt = $conn->prepare(
            "UPDATE users
             SET account_status = CASE WHEN account_status = 'active' THEN 'disabled' ELSE 'active' END
             WHERE id = ?"
        );
        $stmt->bind_param("i", $target_user_id);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        $_SESSION["admin_users_flash"] = [
            "message" => $ok ? "User account status updated." : "User not found.",
            "success" => $ok,
        ];
    } elseif ($action === "toggle_role") {
        $stmt = $conn->prepare(
            "UPDATE users
             SET role = CASE WHEN role = 'admin' THEN 'user' ELSE 'admin' END
             WHERE id = ?"
        );
        $stmt->bind_param("i", $target_user_id);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        $_SESSION["admin_users_flash"] = [
            "message" => $ok ? "User role updated." : "User not found.",
            "success" => $ok,
        ];
    } else {
        $_SESSION["admin_users_flash"] = ["message" => "Unsupported user action.", "success" => false];
    }

    header("Location: users.php");
    exit;
}

$search = trim((string) ($_GET["search"] ?? ""));

$query = "SELECT id, name, email, role, account_status, created_at, last_login_at FROM users";
$params = [];
if ($search !== "") {
    $query .= " WHERE name LIKE ? OR email LIKE ?";
    $term = "%" . $search . "%";
    $params = [$term, $term];
}
$query .= " ORDER BY created_at DESC, id DESC";
$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param("ss", $params[0], $params[1]);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$flash = $_SESSION["admin_users_flash"] ?? null;
unset($_SESSION["admin_users_flash"]);

$page_title = "Manage Users";
$page_category = "ADMIN";
$page_heading = "Manage Users";
$active_page = "admin-users";
require_once "../includes/header.php";
?>

<?php if ($flash): ?>
    <div class="alert <?= $flash["success"] ? "alert-success" : "alert-error" ?>" role="<?= $flash["success"] ? "status" : "alert" ?>">
        <span><?= htmlspecialchars((string) $flash["message"], ENT_QUOTES, "UTF-8") ?></span>
        <button type="button" class="alert-dismiss" aria-label="Dismiss notice">&times;</button>
    </div>
<?php endif; ?>

<section class="dashboard-card open-panel admin-section animate-in" aria-labelledby="users-heading">
    <div class="card-header">
        <div>
            <p class="section-kicker">Register</p>
            <h2 id="users-heading">Registered users</h2>
        </div>
        <form method="get" class="filter-inline">
            <label class="visually-hidden" for="user-search">Search users</label>
            <input id="user-search" name="search" type="search" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Name or email">
            <button type="submit" class="primary-button">Search</button>
        </form>
    </div>

    <?php if (!$users): ?>
        <div class="empty-state">
            <h4>No users found</h4>
            <p>Try a different name or email search.</p>
        </div>
    <?php else: ?>
        <div class="holdings-table-wrap">
            <table class="data-table" data-paginate data-page-size="8">
                <caption class="visually-hidden">Registered users</caption>
                <thead>
                    <tr>
                        <th scope="col" class="index-cell">#</th>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Last sign-in</th>
                        <th scope="col">Joined</th>
                        <th scope="col" class="numeric-cell">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user_index => $user): ?>
                        <?php $is_self = (int) $user["id"] === $current_user_id; ?>
                        <tr>
                            <td class="index-cell"><?= str_pad((string) ($user_index + 1), 2, "0", STR_PAD_LEFT) ?></td>
                            <th scope="row">
                                <?= htmlspecialchars((string) $user["name"], ENT_QUOTES, "UTF-8") ?>
                                <?php if ($is_self): ?>
                                    <span class="muted-cell">(You)</span>
                                <?php endif; ?>
                            </th>
                            <td><?= htmlspecialchars((string) $user["email"], ENT_QUOTES, "UTF-8") ?></td>
                            <td>
                                <span class="status-badge<?= $user["role"] === "admin" ? " role-admin" : "" ?>">
                                    <?= htmlspecialchars(ucfirst((string) $user["role"]), ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge<?= $user["account_status"] === "disabled" ? " status-danger" : "" ?>">
                                    <?= htmlspecialchars(ucfirst((string) $user["account_status"]), ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>
                            <td class="muted-cell">
                                <?= !empty($user["last_login_at"]) ? htmlspecialchars(date("M j, Y", strtotime((string) $user["last_login_at"])), ENT_QUOTES, "UTF-8") : "Never" ?>
                            </td>
                            <td class="muted-cell"><?= htmlspecialchars(date("M j, Y", strtotime((string) $user["created_at"])), ENT_QUOTES, "UTF-8") ?></td>
                            <td class="numeric-cell">
                                <?php if ($is_self): ?>
                                    <span class="muted-cell">&mdash;</span>
                                <?php else: ?>
                                    <div class="row-actions">
                                        <form method="post" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                                            <input type="hidden" name="action" value="toggle_role">
                                            <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                            <button type="submit" class="action-link">
                                                <?= $user["role"] === "admin" ? "Make user" : "Make admin" ?>
                                            </button>
                                        </form>
                                        <form method="post" class="inline-form" data-confirm="<?= $user["account_status"] === "active" ? "Disable" : "Enable" ?> account for <?= htmlspecialchars((string) $user["name"], ENT_QUOTES, "UTF-8") ?>?">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                            <button type="submit" class="action-link<?= $user["account_status"] === "active" ? "-danger" : "" ?>">
                                                <?= $user["account_status"] === "active" ? "Disable" : "Enable" ?>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require_once "../includes/footer.php"; ?>