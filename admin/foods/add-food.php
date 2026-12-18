<?php

require_once __DIR__ . "/../../includes/auth.php";
require_once "../../config/db.php";
require_once __DIR__ . "/../../includes/functions.php";

// Allow only logged-in administrators
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    http_response_code(403);
    exit("Access denied. Only administrators can add food.");
}

$message = "";
$messageType = "";

// Get categories from the database
$categorySql = "SELECT id, name FROM categories ORDER BY name ASC";
$categoryResult = mysqli_query($conn, $categorySql);

if (!$categoryResult) {
    die("Unable to load categories.");
}

// Process the form when submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCSRFToken();

    $name = isset($_POST["name"]) && is_string($_POST["name"])
        ? trim($_POST["name"])
        : "";
    $categoryId = filter_input(
        INPUT_POST,
        "category_id",
        FILTER_VALIDATE_INT
    );
    $description = isset($_POST["description"]) && is_string($_POST["description"])
        ? trim($_POST["description"])
        : "";
    $priceInput = isset($_POST["price"]) && is_string($_POST["price"])
        ? trim($_POST["price"])
        : "";
    $price = filter_var($priceInput, FILTER_VALIDATE_FLOAT);

    // Validate required fields
    if (
        $name === "" ||
        strlen($name) > 100 ||
        strlen($description) > 10000 ||
        !$categoryId ||
        $price === false ||
        $price <= 0 ||
        $price > 99999999.99
    ) {
        $message = "Please enter a food name, valid category, and price greater than zero.";
        $messageType = "error";
    } else {

        // Confirm that the category exists
        $categoryCheck = mysqli_prepare(
            $conn,
            "SELECT id FROM categories WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $categoryCheck,
            "i",
            $categoryId
        );

        mysqli_stmt_execute($categoryCheck);
        mysqli_stmt_store_result($categoryCheck);

        if (mysqli_stmt_num_rows($categoryCheck) !== 1) {

            $message = "Please select a valid category.";
            $messageType = "error";

        } else {

            try {
                $imagePath = saveFoodImageUpload($_FILES["image"] ?? null);
            } catch (RuntimeException $exception) {
                $imagePath = null;
                $message = $exception->getMessage();
                $messageType = "error";
            }

            if ($message === "") {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO foods
                    (category_id, name, description, price, image)
                    VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "issds",
                    $categoryId,
                    $name,
                    $description,
                    $price,
                    $imagePath
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    mysqli_stmt_close($categoryCheck);
                    header("Location: foods.php?added=1");
                    exit;
                }

                deleteFoodImage($imagePath);
                $message = "Unable to add the food. Please try again.";
                $messageType = "error";
                mysqli_stmt_close($stmt);
            }
        }

        mysqli_stmt_close($categoryCheck);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Add Food - Foodie Admin</title>

    <link
        rel="stylesheet"
        href="../../assets/css/style.css">
</head>

<body>

<header>
    <div class="logo">🍔 Foodie Admin</div>

    <nav>
        <a href="../../index.php">Home</a>
        <a href="foods.php">Manage Foods</a>
        <a href="../../auth/profile.php">Profile</a>
        <form class="logout-form" method="POST" action="../../auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
            <button class="logout-button" type="submit">Logout</button>
        </form>
    </nav>
</header>

<section class="add-food-section">

    <div class="add-food-container">

        <h1>Add New Food</h1>

        <p>Enter the details of the food item.</p>

        <?php if ($message !== ""): ?>
            <div class="form-message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="add-food.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

            <div class="form-group">
                <label for="name">Food Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="100"
                    value="<?= htmlspecialchars(
                        isset($_POST["name"]) && is_string($_POST["name"])
                            ? $_POST["name"]
                            : ""
                    ) ?>"
                    placeholder="Enter food name"
                    required>
            </div>

            <div class="form-group">
                <label for="category_id">Category</label>

                <select
                    id="category_id"
                    name="category_id"
                    required>

                    <option value="">Select a category</option>

                    <?php while ($category = mysqli_fetch_assoc($categoryResult)): ?>

                        <option
                            value="<?= (int)$category["id"] ?>"
                            <?= isset($_POST["category_id"]) &&
                                is_string($_POST["category_id"]) &&
                                (string) $_POST["category_id"] === (string) $category["id"]
                                    ? "selected"
                                    : "" ?>>

                            <?= htmlspecialchars($category["name"]) ?>

                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Describe the food"><?= htmlspecialchars(
                        isset($_POST["description"]) && is_string($_POST["description"])
                            ? $_POST["description"]
                            : ""
                    ) ?></textarea>
            </div>

            <div class="form-group">
                <label for="price">Price (Rs.)</label>

                <input
                    type="number"
                    id="price"
                    name="price"
                    min="0.01"
                    step="0.01"
                    value="<?= htmlspecialchars(
                        isset($_POST["price"]) && is_string($_POST["price"])
                            ? $_POST["price"]
                            : ""
                    ) ?>"
                    placeholder="Enter price"
                    required>
            </div>

            <div class="form-group">
                <label for="image">Food Image (optional)</label>
                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>

            <button
                type="submit"
                class="register-button">

                Add Food

            </button>

        </form>

        <p class="back-link">
            <a href="foods.php">← Back to Manage Foods</a>
        </p>

    </div>

</section>

<footer>
    <p>&copy; 2026 Foodie. All Rights Reserved.</p>
</footer>

</body>
</html>
