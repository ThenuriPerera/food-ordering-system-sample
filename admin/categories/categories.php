
<?php

require_once __DIR__ . "/../../includes/auth.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once "../../config/db.php";

$message = "";
$messageType = "success";

// Display success messages


if (isset($_GET["added"]) && $_GET["added"] === "1") {
    $message = "Category added successfully!";

} elseif (isset($_GET["updated"]) && $_GET["updated"] === "1") {
    $message = "Category updated successfully!";

} elseif (isset($_GET["deleted"]) && $_GET["deleted"] === "1") {
    $message = "Category deleted successfully!";

} elseif (isset($_GET["delete_error"])) {

    $messageType = "error";

    if ($_GET["delete_error"] === "used") {
        $message = "Cannot delete this category because it is used by food items.";

    } elseif ($_GET["delete_error"] === "invalid") {
        $message = "Invalid category ID.";

    } else {
        $message = "Unable to delete the category. Please try again.";
    }
}

// Retrieve all categories
$sql = "SELECT id, name, description
        FROM categories
        ORDER BY id ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Unable to retrieve categories.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Categories - Foodie</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<header>
    <div class="logo">
        Foodie Admin
    </div>

    <nav>
        <a href="../../index.php">Home</a>
        <a href="../foods/foods.php">Manage Foods</a>
        <a href="categories.php">Manage Categories</a>
        <a href="../../auth/profile.php">Profile</a>
        <form class="logout-form" method="POST" action="../../auth/logout.php">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
            <button class="logout-button" type="submit">Logout</button>
        </form>
    </nav>
</header>

<section class="food-management">

    <div class="food-management-container">

        <h1>Manage Categories</h1>

        <p>View and manage your food categories.</p>

        <?php if ($message !== ""): ?>
            <p class="form-message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <a href="add-category.php" class="add-food-button">
            + Add New Category
        </a>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($category = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td>
                                    <?= (int) $category["id"] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($category["name"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($category["description"] ?? "") ?>
                                </td>

                                <td>
                                    <a
                                        href="edit-category.php?id=<?= (int) $category["id"] ?>"
                                        class="edit-food-button">
                                        Edit
                                    </a>

                                    <form
                                        action="delete-category.php"
                                        method="POST"
                                        style="display: inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');">

                                        <input
                                            type="hidden"
                                            name="category_id"
                                            value="<?= (int) $category["id"] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "") ?>"
                                        >

                                        <button type="submit" class="delete-food-button">
                                            Delete
                                        </button>

                                    </form>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No categories found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</section>

<footer>
    <p>&copy; 2026 Foodie. All Rights Reserved.</p>
</footer>

</body>
</html>

<?php
mysqli_free_result($result);
mysqli_close($conn);
?>
