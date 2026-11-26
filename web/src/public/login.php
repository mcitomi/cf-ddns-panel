<?php
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../includes/db.php');

$err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = trim($_POST["password"] ?? "");

    $query = $conn->prepare("SELECT u.*, r.role_name, s.status_name FROM users u 
        INNER JOIN roles r ON r.id = u.role_id 
        INNER JOIN user_statuses s ON s.id = u.status_id 
        WHERE u.username = ?"
    );
    
    $query->bind_param("s", $username);

    if (!($query->execute())) {

        $err = "Something went wrong";
    } else {
        $result = $query->get_result();

        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user["password"])) {
            if (($user["status_name"] ?? "") === "expired") {
                $err = "This account has expired";
            }
            else if(($user["status_name"] ?? "") === "banned") {
                $err = "This account has been banned";
            } 
            else if(($user["status_name"] ?? "") === "pending") {
                $err = "This account is pending approval";
            } 
            else {
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["user_role"] = $user["role_name"] ?? "user";
                $_SESSION["user_status"] = $user["status_name"] ?? "unknown";
                $_SESSION["user_created_at"] = $user["created_at"] ?? "";
                $_SESSION["user_expires_at"] = $user["expires_at"] ?? null;

                header("Location: index.php");
                exit;
            }
        } else {
            $err = "Invalid username or password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CloudFalre DDNS Panel - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>

<body>
    <div class="container login-container">
        <h1>Login</h1>
        <form method="post">
            <div class="form-row">
                <label>Username: <input type="text" name="username"></label>
            </div>
            <div class="form-row">
                <label>Password: <input type="password" name="password"></label>
            </div>
            <button type="submit">Login!</button>
        </form>
        <p class="error-text"><?= $err ?></p>
        <a href="register.php">Register</a>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>