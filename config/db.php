<?php

$localConfig = __DIR__ . "/db.local.php";

if (is_file($localConfig)) {
    require_once $localConfig;
    return;
}

$host = getenv("DB_HOST");
$username = getenv("DB_USERNAME");
$password = getenv("DB_PASSWORD");
$database = getenv("DB_DATABASE");

if (
    $host === false ||
    $username === false ||
    $password === false ||
    $database === false
) {
    http_response_code(500);
    error_log("Database configuration is missing.");
    exit("Database configuration is missing.");
}

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    http_response_code(500);
    error_log("Database connection failed: " . mysqli_connect_error());
    exit("Database connection failed.");
}
