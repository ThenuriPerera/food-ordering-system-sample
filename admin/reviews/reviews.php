<?php

require_once __DIR__ . "/../../includes/auth.php";

require_once "../../config/db.php";
require_once __DIR__ . "/../../includes/functions.php";

// Check admin login
if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

// ========================================
// 1. DELETE REVIEW
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_review"])) {
    verifyCSRFToken();

    $reviewId = filter_input(INPUT_POST, "review_id", FILTER_VALIDATE_INT);

    if ($reviewId) {

        $deleteQuery = "DELETE FROM reviews WHERE id = ?";
        $stmt = mysqli_prepare($conn, $deleteQuery);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "i", $reviewId);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $_SESSION["review_message"] = "Review deleted successfully.";
            } else {
                $_SESSION["review_message"] = "Review not found.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $_SESSION["review_message"] = "Unable to delete review.";
        }

    } else {
        $_SESSION["review_message"] = "Invalid review ID.";
    }

    header("Location: reviews.php");
    exit;
}

// ========================================
// 2. GET ALL CUSTOMER REVIEWS
// ========================================

$reviewsQuery = "
    SELECT
        reviews.id,
        reviews.rating,
        reviews.comment,
        reviews.created_at,
        users.name AS customer_name,
        foods.name AS food_name
    FROM reviews
    INNER JOIN users ON reviews.user_id = users.id
    INNER JOIN foods ON reviews.food_id = foods.id
    ORDER BY reviews.created_at DESC
";

$reviewsResult = mysqli_query($conn, $reviewsQuery);

$message = $_SESSION["review_message"] ?? "";
unset($_SESSION["review_message"]);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Reviews - Foodie</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

    <!-- HEADER -->

    <header>

        <div class="logo">Foodie Admin</div>

        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="foods/foods.php">Foods</a>
            <a href="categories/categories.php">Categories</a>
            <a href="orders/orders.php">Orders</a>
            <a href="coupons.php">Coupons</a>
            <a href="reviews.php">Reviews</a>
            <form class="logout-form" method="POST" action="../../auth/logout.php">
                <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                <button class="logout-button" type="submit">Logout</button>
            </form>
        </nav>

    </header>

    <!-- REVIEWS MANAGEMENT -->

    <section class="reviews-management">

        <div class="reviews-management-container">

            <h1>Manage Customer Reviews</h1>

            <p>View and manage reviews submitted by customers.</p>

            <?php if (!empty($message)): ?>

                <p style="color: green; margin: 20px 0;">
                    <?= htmlspecialchars($message) ?>
                </p>

            <?php endif; ?>

            <div class="reviews-table-container">

                <table class="reviews-table">

                    <thead>

                        <tr>
                            <th>Review ID</th>
                            <th>Customer Name</th>
                            <th>Food Name</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>Review Date</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($reviewsResult && mysqli_num_rows($reviewsResult) > 0): ?>

                            <?php while ($review = mysqli_fetch_assoc($reviewsResult)): ?>

                                <tr>

                                    <td>
                                        <?= (int) $review["id"] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($review["customer_name"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($review["food_name"]) ?>
                                    </td>

                                    <td class="review-comment">
                                        <?= htmlspecialchars($review["comment"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($review["comment"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($review["created_at"]) ?>
                                    </td>

                                    <td>

                                        <form method="POST"
                                            action="reviews.php"
                                            onsubmit="return confirm('Are you sure you want to delete this review?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="review_id"
                                                value="<?= (int) $review["id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_review"
                                                class="review-delete-button">
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7">
                                    No customer reviews found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

    <!-- FOOTER -->

    <footer>
        <p>&copy; 2026 Foodie. All Rights Reserved.</p>
    </footer>

</body>

</html>

<?php

if ($reviewsResult) {
    mysqli_free_result($reviewsResult);
}

mysqli_close($conn);

?>
