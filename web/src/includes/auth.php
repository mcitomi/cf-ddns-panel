<?php
session_start();

function IsLoggedIn(): bool {
    return isset($_SESSION["user_id"]);
}

function RequireLogin() : void {
    if(!IsLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function RequireAdmin() : void {
    if(!IsLoggedIn() || !$_SESSION["is_admin"] || $_SESSION["is_admin"] !== 1) {
        header("Location: login.php");
        exit;
    }
}

function HandleLogout(): void {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}
?>