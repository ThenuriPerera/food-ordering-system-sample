<?php

require_once "../includes/auth.php";
requireCustomer();

require_once "../config/db.php";
require_once __DIR__ . "/../includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: reviews.php");
    exit;
}

verifyCSRFToken();

$userId = $_SESSION["user_id"];

$reviewId = filter_input(INPUT_POST, "review_id", FILTER_VALIDATE_INT);

if (!$reviewId || $reviewId < 1) {
    die("Invalid review ID.");
}

// Delete only the logged-in customer's own review
$sql = "DELETE FROM reviews
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $reviewId, $userId);

if ($stmt->execute()) {
    header("Location: reviews.php?deleted=1");
    exit;
} else {
    echo "Unable to delete your review.";
}

$stmt->close();

?>
