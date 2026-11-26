<?php
$conn = new mysqli(
    hostname: "db", // a docker hostja
    username: "root",
    password: "root",
    database: "cf_dns_db",
    port: 3306
);

if ($conn->connect_error) {
    die("Connection error");
}

$conn->set_charset("utf8mb4");

