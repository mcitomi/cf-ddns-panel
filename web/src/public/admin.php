<?php
require_once(__DIR__ . '/../includes/db.php');
require_once(__DIR__ . '/../includes/navbar.php');
require_once(__DIR__ . '/../includes/auth.php');

$err = "";
$ok = "";

RequireLogin();
$currentUserId = (int)($_SESSION["user_id"] ?? 0);
$currentUserRole = (string)($_SESSION["user_role"] ?? "");

$canManageUsers = in_array($currentUserRole, ["owner", "admin"], true);
if (!$canManageUsers) {
    header("Location: index.php");
    exit;
}

$roles = [];
$statuses = [];

$rolesResult = $conn->query("SELECT id, role_name FROM roles ORDER BY id ASC");
while ($row = $rolesResult->fetch_assoc()) {
    $roles[] = $row;
}

$statusesResult = $conn->query("SELECT id, status_name FROM user_statuses ORDER BY id ASC");
while ($row = $statusesResult->fetch_assoc()) {
    $statuses[] = $row;
}

// kiválogatjuk a roles-ból a valid role idjeit és a ststus idjeit.
$validRoleIds = array_map(static fn($item) => (int)$item["id"], $roles);
$validStatusIds = array_map(static fn($item) => (int)$item["id"], $statuses);

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update_user") {
    $targetUserId = (int)($_POST["user_id"] ?? 0);
    $newRoleId = (int)($_POST["role_id"] ?? 0);
    $newStatusId = (int)($_POST["status_id"] ?? 0);
    $rawExpiresAt = trim($_POST["expires_at"] ?? "");
    $expiresAt = null;

    if ($rawExpiresAt !== "") {
        $timestamp = strtotime($rawExpiresAt);
        if ($timestamp === false) {
            $err = "Invalid expiration date";
        } else {
            $expiresAt = date("Y-m-d H:i:s", $timestamp);
        }
    }

    if ($targetUserId <= 0) {
        $err = "Invalid user";
    } elseif ($targetUserId === $currentUserId) {
        $err = "You cannot modify your own account from here";
    } elseif (!in_array($newRoleId, $validRoleIds, true) || !in_array($newStatusId, $validStatusIds, true)) {
        $err = "Invalid role or status";
    } elseif ($err === "") {
        $updateQuery = $conn->prepare("UPDATE users SET role_id = ?, status_id = ?, expires_at = ? WHERE id = ?");
        
        if ($updateQuery) {
            $updateQuery->bind_param("iisi", $newRoleId, $newStatusId, $expiresAt, $targetUserId);
            if ($updateQuery->execute()) {
                $ok = "User updated successfully";
            } else {
                $err = "Failed to update user";
            }
        } else {
            $err = "Failed to prepare user update query";
        }
    }
}

$users = [];
$usersQuery = $conn->query(
    "SELECT u.id, u.username, u.created_at, u.expires_at, r.role_name, r.id AS role_id, s.status_name, s.id AS status_id
     FROM users u
     INNER JOIN roles r ON r.id = u.role_id
     INNER JOIN user_statuses s ON s.id = u.status_id
     ORDER BY u.created_at ASC"
);

while ($row = $usersQuery->fetch_assoc()) {
    $users[] = $row;
}

function GetStatusSelectClass(string $statusName): string {
    switch ($statusName) {
        case "active":
            return "status-select-active";
        case "pending":
            return "status-select-pending";
        case "banned":
            return "status-select-banned";
        case "expired":
            return "status-select-expired";
        default:
            return "status-select-default";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CloudFalre DDNS Panel - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body>
    <?php RenderMainNavbar("admin"); ?>

    <main class="container py-4">
        <h1 class="h3 mb-3">User Management</h1>

        <?php if ($err !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <?php if ($ok !== ""): ?>
            <div class="alert alert-success" role="alert"><?= htmlspecialchars($ok) ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Expires At</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= (int)$user["id"] ?></td>
                            <td><?= htmlspecialchars($user["username"]) ?></td>
                            <td>
                                <form method="post" class="d-flex gap-2 flex-wrap">
                                    <input type="hidden" name="action" value="update_user">
                                    <input type="hidden" name="user_id" value="<?= (int)$user["id"] ?>">

                                    <select class="form-select form-select-sm role-select" name="role_id" <?= (int)$user["id"] === $currentUserId ? "disabled" : "" ?>>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= (int)$role["id"] ?>" <?= (int)$role["id"] === (int)$user["role_id"] ? "selected" : "" ?>>
                                                <?= htmlspecialchars($role["role_name"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                            </td>
                            <td>
                                    <select class="form-select form-select-sm status-select <?= GetStatusSelectClass((string)$user["status_name"]) ?>" name="status_id" <?= (int)$user["id"] === $currentUserId ? "disabled" : "" ?>>
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= (int)$status["id"] ?>" data-status-name="<?= htmlspecialchars((string)$status["status_name"]) ?>" <?= (int)$status["id"] === (int)$user["status_id"] ? "selected" : "" ?>>
                                                <?= htmlspecialchars($status["status_name"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                            </td>
                            <td>
                                    <input type="datetime-local" class="form-control form-control-sm" name="expires_at" value="<?= $user["expires_at"] ? htmlspecialchars(date("Y-m-d\TH:i", strtotime($user["expires_at"]))) : "" ?>" <?= (int)$user["id"] === $currentUserId ? "disabled" : "" ?>>
                            </td>
                            <td><?= htmlspecialchars($user["created_at"]) ?></td>
                            <td>
                                    <button type="submit" class="btn btn-sm btn-primary" <?= (int)$user["id"] === $currentUserId ? "disabled" : "" ?>>Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="assets/js/admin.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>
