<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/db.php";

$search = trim((string) ($_GET["search"] ?? ""));
$sql = "SELECT id, name, description, price, image
        FROM foods";
$params = [];
$types = "";

if ($search !== "") {
    $sql .= " WHERE name LIKE ? OR description LIKE ?";
    $params = ["%" . $search . "%", "%" . $search . "%"];
    $types = "ss";
}
$sql .= " ORDER BY id ASC";

$foods = [];
if ($types === "") {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        while ($food = mysqli_fetch_assoc($result)) {
            $foods[] = $food;
        }
    }
} else {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($food = mysqli_fetch_assoc($result)) {
        $foods[] = $food;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Foodie</title>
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

<section class="menu-header">
    <h1>Our Menu</h1>
    <p>Choose your favourite food</p>
</section>

<section class="search-section">
    <form method="GET" action="index.php">
        <input type="text" name="search" id="searchInput"
               value="<?= e($search) ?>" placeholder="Search food...">
    </form>
</section>

<section class="food-menu">
    <div class="food-container">
        <?php foreach ($foods as $food): ?>
            <div class="food-card">
                <div class="food-image">
                    <?php if (!empty($food["image"])): ?>
                        <?php
                        $image = (string) $food["image"];
                        $imageUrl = str_starts_with($image, "uploads/")
                            ? "../assets/" . $image
                            : "../assets/uploads/foods/" . $image;
                        ?>
                        <img src="<?= e($imageUrl) ?>"
                             alt="<?= e($food["name"]) ?>"
                             style="width:100%;height:100%;object-fit:cover;border-radius:inherit;">
                    <?php else: ?>
                        🍔
                    <?php endif; ?>
                </div>
                <div class="food-info">
                    <h3><?= e($food["name"]) ?></h3>
                    <p><?= e($food["description"]) ?></p>
                    <div class="food-bottom">
                        <span class="price">Rs. <?= e($food["price"]) ?></span>
                        <a href="food-details.php?id=<?= (int) $food["id"] ?>"
                           class="view-button">View Details</a>
                    </div>
                    <form action="../cart/add.php" method="POST">
                        <input type="hidden" name="food_id" value="<?= (int) $food["id"] ?>">
                        <label>Quantity:
                            <input type="number" name="quantity" value="1" min="1" max="99" required>
                        </label>
                        <button type="submit" disabled>Add to Cart</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if ($foods === []): ?>
            <p>No foods found.</p>
        <?php endif; ?>
    </div>
</section>

<footer><p>&copy; 2026 Foodie. All Rights Reserved.</p></footer>
<script src="../assets/js/script.js"></script>
<script src="../assets/js/cart-csrf.js"></script>
</body>
</html>