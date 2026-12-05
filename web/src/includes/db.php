<?php
$databaseUser = getenv("DB_USER");
$databasePassword = getenv("DB_PASSWORD");

if ($databaseUser === false || $databaseUser === "" || $databasePassword === false || $databasePassword === "") {
    throw new RuntimeException("Database credentials are not configured");
}

$databaseHost = getenv("DB_HOST") ?: "db";
$databaseName = getenv("DB_NAME") ?: "cf_dns_db";
$databasePort = (int)(getenv("DB_PORT") ?: 3306);

$conn = new mysqli(
    hostname: $databaseHost,
    username: $databaseUser,
    password: $databasePassword,
    database: $databaseName,
    port: $databasePort
);

if ($conn->connect_error) {
    die("Connection error");
}

$conn->set_charset("utf8mb4");

