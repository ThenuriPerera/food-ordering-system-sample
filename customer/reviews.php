<?php

require_once "../includes/auth.php";
requireCustomer();

require_once "../config/db.php";
require_once __DIR__ . "/../includes/functions.php";

$userId = $_SESSION["user_id"];
$message = "";

// Submit a review
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCSRFToken();

    $foodId = filter_input(INPUT_POST, "food_id", FILTER_VALIDATE_INT);
    $rating = filter_input(INPUT_POST, "rating", FILTER_VALIDATE_INT);
    $comment = isset($_POST["comment"]) && is_string($_POST["comment"])
        ? trim($_POST["comment"])
        : "";

    if (!$foodId || $foodId < 1) {
        $message = "Please select a valid food item.";
    } elseif (!$rating || $rating < 1 || $rating > 5 || strlen($comment) > 2000) {
        $message = "Please select a rating between 1 and 5.";
    } else {

        // Check whether the selected food exists
        $checkSql = "SELECT id FROM foods WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $foodId);
        $checkStmt->execute();

        $foodResult = $checkStmt->get_result();

        if ($foodResult->num_rows === 1) {

            // Insert the review
            $sql = "INSERT INTO reviews
                    (user_id, food_id, rating, comment)
                    VALUES (?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "iiis",
                $userId,
                $foodId,
                $rating,
                $comment
            );

            if ($stmt->execute()) {
                header("Location: reviews.php?success=1");
                exit;
            } else {
                $message = "Unable to submit your review.";
            }

            $stmt->close();

        } else {
            $message = "Selected food item does not exist.";
        }

        $checkStmt->close();
    }
}

// Success message
if (isset($_GET["success"])) {
    $message = "Your review was submitted successfully!";
} elseif (isset($_GET["updated"])) {
    $message = "Your review was updated successfully!";
} elseif (isset($_GET["deleted"])) {
    $message = "Your review was deleted successfully!";
}

// Get food items for the dropdown
$foodSql = "SELECT id, name FROM foods ORDER BY name ASC";
$foodResult = $conn->query($foodSql);

// Get existing reviews
$reviewSql = "SELECT reviews.id,
                     reviews.user_id,
                     reviews.rating,
                     reviews.comment,
                     reviews.created_at,
                     users.name AS customer_name,
                     foods.name AS food_name
              FROM reviews
              INNER JOIN users ON reviews.user_id = users.id
              INNER JOIN foods ON reviews.food_id = foods.id
              ORDER BY reviews.created_at DESC";

$reviews = $conn->query($reviewSql);

// Get average ratings for each food item
$ratingSql = "SELECT foods.id,
                    foods.name,
                    COUNT(reviews.id) AS total_reviews,
                    AVG(reviews.rating) AS average_rating
              FROM foods
              LEFT JOIN reviews
              ON foods.id = reviews.food_id
              GROUP BY foods.id, foods.name
              ORDER BY foods.name ASC";

$ratingResult = $conn->query($ratingSql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Reviews - Foodie</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .reviews-container {
            max-width: 850px;
            margin: 40px auto;
            padding: 20px;
        }

        .review-form,
        .review-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .review-form label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        .review-form select,
        .review-form textarea {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            box-sizing: border-box;
        }

        .review-form button {
            margin-top: 15px;
            padding: 12px 20px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            background: #e8f5e9;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .error {
            background: #ffebee;
        }

        .stars {
            color: orange;
            font-size: 20px;
        }
    </style>
</head>

<body>

<div class="reviews-container">

    <h1>Customer Reviews</h1>

    <?php if ($message !== ""): ?>
        <p class="message <?php echo isset($_GET["success"]) ? "" : "error"; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <div class="review-form">

        <h2>Write a Review</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

            <label for="food_id">Select Food</label>

            <select name="food_id" id="food_id" required>
                <option value="">Choose Food</option>

                <?php while ($food = $foodResult->fetch_assoc()): ?>
                    <option value="<?php echo (int)$food["id"]; ?>">
                        <?php echo htmlspecialchars($food["name"]); ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <label for="rating">Rating</label>

            <select name="rating" id="rating" required>
                <option value="">Select Rating</option>
                <option value="5">5 - Excellent</option>
                <option value="4">4 - Very Good</option>
                <option value="3">3 - Good</option>
                <option value="2">2 - Fair</option>
                <option value="1">1 - Poor</option>
            </select>

            <label for="comment">Your Comment</label>

            <textarea
                name="comment"
                id="comment"
                rows="4"
                placeholder="Write your experience..."
            ></textarea>

            <button type="submit">Submit Review</button>

        </form>

    </div>


<h2>Food Rating Summary</h2>

<?php if ($ratingResult && $ratingResult->num_rows > 0): ?>

    <?php while ($rating = $ratingResult->fetch_assoc()): ?>

        <div class="review-card">

            <h3>
                <?php echo htmlspecialchars($rating["name"]); ?>
            </h3>

            <?php if ((int)$rating["total_reviews"] > 0): ?>

                <p class="stars">
                    <?php
                    $average = (float)$rating["average_rating"];

                    echo number_format($average, 1) . " / 5";
                    ?>
                    ★
                </p>

                <p>
                    Total Reviews:
                    <?php echo (int)$rating["total_reviews"]; ?>
                </p>

            <?php else: ?>

                <p>No reviews yet.</p>

            <?php endif; ?>

        </div>

    <?php endwhile; ?>

<?php endif; ?>


    <h2>All Customer Reviews</h2>

    <?php if ($reviews && $reviews->num_rows > 0): ?>

        <?php while ($review = $reviews->fetch_assoc()): ?>

            <div class="review-card">

                <h3>
                    <?php echo htmlspecialchars($review["food_name"]); ?>
                </h3>

                <p>
                    <strong>
                        <?php echo htmlspecialchars($review["customer_name"]); ?>
                    </strong>
                </p>

                <p class="stars">
                    <?php
                    echo str_repeat("★", (int)$review["rating"]);
                    echo str_repeat("☆", 5 - (int)$review["rating"]);
                    ?>
                </p>

                <p>
                    <?php echo nl2br(htmlspecialchars($review["comment"] ?? "")); ?>
                </p>

                <small>
                    <?php echo htmlspecialchars($review["created_at"]); ?>
                </small>

                <?php if ((int)$review["user_id"] === (int)$userId): ?>

                <a href="edit-review.php?id=<?php echo (int)$review["id"]; ?>">
                    Edit
                </a>

                <form action="delete-review.php" method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this review?');">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

                    <input type="hidden" name="review_id"
                          value="<?php echo (int)$review["id"]; ?>">

                    <button type="submit">Delete</button>

                </form>

            <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No reviews have been submitted yet.</p>

    <?php endif; ?>

</div>

</body>
</html>
