<?php
require_once(__DIR__ . '/../includes/db.php');

$err = "";
$ok = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($username == "" || $password == "") {
        $err = "All field needed";
    } else {
        $hash = password_hash($password, PASSWORD_ARGON2ID);

        $userCountQuery = $conn->prepare("SELECT COUNT(*) AS user_count FROM users");
        $userCountQuery->execute();
        $userCountResult = $userCountQuery->get_result();
        $userCount = (int)($userCountResult->fetch_assoc()["user_count"] ?? 0);

        // az elso regelt user lesz az owner.
        $roleName = $userCount === 0 ? "owner" : "user";
        $statusName = $userCount === 0 ? "active" : "pending";

        $roleIdQuery = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
        $roleIdQuery->bind_param("s", $roleName);
        $roleIdQuery->execute();
        $roleIdResult = $roleIdQuery->get_result();

        $roleRow = $roleIdResult->fetch_assoc();

        if (!$roleRow) {
            $err = "Something went wrong";
        } else {
            $roleId = (int)$roleRow["id"];

            $userStatusQuery = $conn->prepare("SELECT id FROM user_statuses WHERE status_name = ?");
            $userStatusQuery->bind_param("s", $statusName);
            $userStatusQuery->execute();
            $userStatusResult = $userStatusQuery->get_result();

            $statusRow = $userStatusResult->fetch_assoc();

            if (!$statusRow) {
                $err = "Something went wrong";
            } else {
                $userStatusId = (int)$statusRow["id"];

                $query = $conn->prepare("INSERT INTO users (username, password, role_id, status_id) VALUES (?,?,?,?)");
                $query->bind_param("ssii", $username, $hash, $roleId, $userStatusId);

                try {
                    $query->execute();
                    $ok = "Successfully registered";
                } catch (mysqli_sql_exception $exception) {
                    if ($exception->getCode() === 1062) {
                        $err = "This username is already taken";
                    } else {
                        throw $exception;
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CloudFalre DDNS Panel - Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/register.css">
</head>

<body>
    <div class="container register-container">
        <h1>Register</h1>
        <form method="post">
            <div class="form-row">
                <label>Username: <input type="text" name="username"></label>
            </div>
            <div class="form-row">
                <label>Password: <input type="password" name="password"></label>
            </div>
            <button type="submit">Register!</button>
        </form>
        <p class="error-text"><?= $err ?></p>
        <p class="success-text"><?= $ok ?></p>

        <a href="login.php">Login</a>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>