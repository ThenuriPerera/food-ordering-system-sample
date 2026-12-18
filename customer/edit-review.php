<?php

require_once "../includes/auth.php";
requireCustomer();

require_once "../config/db.php";
require_once __DIR__ . "/../includes/functions.php";

$userId = $_SESSION["user_id"];

$reviewId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$reviewId || $reviewId < 1) {
    die("Invalid review ID.");
}

// Get only the review belonging to the logged-in customer
$sql = "SELECT id, food_id, rating, comment
        FROM reviews
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $reviewId, $userId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Review not found or you do not have permission to edit it.");
}

$review = $result->fetch_assoc();
$stmt->close();

$message = "";

// Update review
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCSRFToken();

    $rating = filter_input(INPUT_POST, "rating", FILTER_VALIDATE_INT);
    $comment = isset($_POST["comment"]) && is_string($_POST["comment"])
        ? trim($_POST["comment"])
        : "";

    if (!$rating || $rating < 1 || $rating > 5 || strlen($comment) > 2000) {
        $message = "Please select a rating between 1 and 5.";
    } else {

        $updateSql = "UPDATE reviews
                      SET rating = ?, comment = ?
                      WHERE id = ? AND user_id = ?";

        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param(
            "isii",
            $rating,
            $comment,
            $reviewId,
            $userId
        );

        if ($updateStmt->execute()) {
            header("Location: reviews.php?updated=1");
            exit;
        } else {
            $message = "Unable to update your review.";
        }

        $updateStmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Review - Foodie</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <h1>Edit Your Review</h1>

    <?php if ($message !== ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

        <label for="rating">Rating</label>

        <select name="rating" id="rating" required>
            <option value="5" <?php echo ((int)$review["rating"] === 5) ? "selected" : ""; ?>>5 - Excellent</option>
            <option value="4" <?php echo ((int)$review["rating"] === 4) ? "selected" : ""; ?>>4 - Very Good</option>
            <option value="3" <?php echo ((int)$review["rating"] === 3) ? "selected" : ""; ?>>3 - Good</option>
            <option value="2" <?php echo ((int)$review["rating"] === 2) ? "selected" : ""; ?>>2 - Fair</option>
            <option value="1" <?php echo ((int)$review["rating"] === 1) ? "selected" : ""; ?>>1 - Poor</option>
        </select>

        <br><br>

        <label for="comment">Comment</label>

        <textarea name="comment" id="comment" rows="4"><?php
            echo htmlspecialchars($review["comment"] ?? "");
        ?></textarea>

        <br><br>

        <button type="submit">Update Review</button>

        <a href="reviews.php">Cancel</a>

    </form>

</body>
</html>
