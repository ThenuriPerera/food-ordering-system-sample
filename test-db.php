<?php

require_once __DIR__ . "/includes/auth.php";

if (($_SESSION["user_role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Admin access is required.");
}

require_once __DIR__ . "/config/db.php";

$sql = "SELECT * FROM categories";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Database test query failed: " . mysqli_error($conn));
    http_response_code(500);
    exit("Unable to query the categories table.");
}

echo "<h1>Categories</h1>";

while ($row = mysqli_fetch_assoc($result)) {

    echo (int) $row["id"] . " - ";
    echo e($row["name"]);
    echo "<br>";
}

?>