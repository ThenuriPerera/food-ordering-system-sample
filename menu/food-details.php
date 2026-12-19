<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/db.php";

$foodId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$foodId || $foodId < 1) {
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, description, price, image FROM foods WHERE id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $foodId);
mysqli_stmt_execute($stmt);
$food = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$food) {
    mysqli_close($conn);
    header("Location: index.php");
    exit;
}

mysqli_close($conn);

$imageUrl = "";
if (!empty($food["image"])) {
    $image = (string) $food["image"];
    $imageUrl = str_starts_with($image, "uploads/")
        ? "../assets/" . $image
        : "../assets/uploads/foods/" . $image;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($food["name"]) ?> - Foodie</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header>
    <div class="logo">🍔 Foodie</div>
    <nav>
        <a href="../index.php">Home</a>
        <a href="index.php">Menu</a>
        <a href="../cart/cart.php">Cart</a>
    </nav>
</header>

<section class="food-details">
    <div class="food-details-image">
        <div class="food-image">
            <?php if ($imageUrl !== ""): ?>
                <img src="<?= e($imageUrl) ?>"
                     alt="<?= e($food["name"]) ?>"
                     style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
            <?php else: ?>
                🍔
            <?php endif; ?>
        </div>
    </div>
    <div class="food-details-info">
        <h1><?= e($food["name"]) ?></h1>
        <p class="food-details-price">Rs. <?= e($food["price"]) ?></p>
        <p><?= e($food["description"]) ?></p>
        <form action="../cart/add.php" method="POST">
            <input type="hidden" name="food_id" value="<?= (int) $food["id"] ?>">
            <label>Quantity:
                <input type="number" name="quantity" value="1" min="1" max="99" required>
            </label>
            <button class="add-cart-button" type="submit" disabled>Add to Cart</button>
        </form>
        <br><br>
        <a href="index.php" class="back-menu">← Back to Menu</a>
    </div>
</section>

<footer><p>&copy; 2026 Foodie. All Rights Reserved.</p></footer>
<script src="../assets/js/cart-csrf.js"></script>
</body>
</html>