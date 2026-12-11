<?php

session_start();

require_once "../config/db.php";

// Check admin login
if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../../auth/login.php");
    exit;
}

// ========================================
// 1. DASHBOARD STATISTICS
// ========================================

$stats = [
    "foods" => 0,
    "categories" => 0,
    "orders" => 0,
    "pending_orders" => 0,
    "revenue" => 0.0,
];

$statsQueries = [
    "foods" => "SELECT COUNT(*) AS total FROM foods",
    "categories" => "SELECT COUNT(*) AS total FROM categories",
    "orders" => "SELECT COUNT(*) AS total FROM orders",
    "pending_orders" => "SELECT COUNT(*) AS total FROM orders WHERE status = 'Pending'",
    "revenue" => "SELECT COALESCE(SUM(total_amount), 0) AS total FROM orders WHERE payment_status = 'paid'"
];

foreach ($statsQueries as $key => $sql) {

    $result = mysqli_query($conn, $sql);

    if ($result) {

        $row = mysqli_fetch_assoc($result);

        if ($key === "revenue") {
            $stats[$key] = (float) $row["total"];
        } else {
            $stats[$key] = (int) $row["total"];
        }

        mysqli_free_result($result);
    }
}

// ========================================
// 2. RECENT ORDERS
// ========================================

$recentOrdersQuery = "
    SELECT
        id,
        customer_name,
        total_amount,
        status,
        payment_status,
        created_at
    FROM orders
    ORDER BY created_at DESC
    LIMIT 5
";

$recentOrdersResult = mysqli_query($conn, $recentOrdersQuery);

// ========================================
// 3. ORDER STATUS OVERVIEW
// ========================================

$statusQuery = "
    SELECT status, COUNT(*) AS total
    FROM orders
    GROUP BY status
";

$statusResult = mysqli_query($conn, $statusQuery);

$orderStatuses = [
    "Pending" => 0,
    "Processing" => 0,
    "Completed" => 0,
    "Cancelled" => 0
];

if ($statusResult) {

    while ($row = mysqli_fetch_assoc($statusResult)) {

        $status = $row["status"];

        if (isset($orderStatuses[$status])) {
            $orderStatuses[$status] = (int) $row["total"];
        }
    }

    mysqli_free_result($statusResult);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Foodie</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <!-- ========================================
         HEADER AND NAVIGATION
    ======================================== -->

    <header>
        <div class="logo">Foodie Admin</div>

        <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="foods/foods.php">Foods</a>
    <a href="categories/categories.php">Categories</a>
    <a href="orders/orders.php">Orders</a>
    <a href="coupons.php">Coupons</a>
    <a href="../../auth/logout.php">Logout</a>
</nav>
    </header>

    <!-- ========================================
         ADMIN DASHBOARD
    ======================================== -->

    <section class="food-management">

        <div class="food-management-container">

            <h1>Admin Dashboard</h1>

            <p>
                Welcome back,
                <?= htmlspecialchars($_SESSION["user_name"] ?? "Admin") ?>.
            </p>

            <!-- ========================================
                 DASHBOARD STATISTICS CARDS
            ======================================== -->

            <div class="dashboard-stats">

                <div class="dashboard-card">
                    <h3>Total Foods</h3>
                    <p><?= $stats["foods"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Total Categories</h3>
                    <p><?= $stats["categories"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Total Orders</h3>
                    <p><?= $stats["orders"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Pending Orders</h3>
                    <p><?= $stats["pending_orders"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Total Revenue</h3>
                    <p>
                        Rs. <?= number_format($stats["revenue"], 2) ?>
                    </p>
                </div>

            </div>

            <!-- ========================================
                 ADMIN MANAGEMENT LINKS
            ======================================== -->

            <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 24px;">

            <a href="foods/foods.php" class="add-food-button">
                Manage Foods
            </a>

            <a href="categories/categories.php" class="add-food-button">
                Manage Categories
            </a>

            <a href="orders/orders.php" class="add-food-button">
                Manage Orders
            </a>

            <a href="coupons.php" class="add-food-button">
                Manage Coupons
            </a>

            <a href="reviews.php" class="add-food-button">
                Manage Reviews
            </a>

        </div>

            <!-- ========================================
                 RECENT ORDERS TABLE
            ======================================== -->

            <h2 style="margin-top: 40px; margin-bottom: 20px;">
                Recent Orders
            </h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Name</th>
                            <th>Total Amount</th>
                            <th>Order Status</th>
                            <th>Payment Status</th>
                            <th>Order Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($recentOrdersResult && mysqli_num_rows($recentOrdersResult) > 0): ?>

                            <?php while ($order = mysqli_fetch_assoc($recentOrdersResult)): ?>

                                <tr>

                                    <td>
                                        <?= (int) $order["id"] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($order["customer_name"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        Rs. <?= number_format((float) $order["total_amount"], 2) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($order["status"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($order["payment_status"] ?? "N/A") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($order["created_at"] ?? "N/A") ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6">
                                    No orders found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- ========================================
                 ORDER STATUS OVERVIEW
            ======================================== -->

            <h2 style="margin-top: 40px; margin-bottom: 20px;">
                Order Status Overview
            </h2>

            <div class="dashboard-stats">

                <div class="dashboard-card">
                    <h3>Pending</h3>
                    <p><?= $orderStatuses["Pending"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Processing</h3>
                    <p><?= $orderStatuses["Processing"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Completed</h3>
                    <p><?= $orderStatuses["Completed"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Cancelled</h3>
                    <p><?= $orderStatuses["Cancelled"] ?></p>
                </div>

            </div>

        <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 24px;">
            <a href="foods/foods.php" class="add-food-button">Manage Foods</a>
            <a href="categories/categories.php" class="add-food-button">Manage Categories</a>
            <a href="orders/orders.php" class="add-food-button">Manage Orders</a>
        </div>

    </section>

    <!-- ========================================
         FOOTER
    ======================================== -->

    <footer>
        <p>&copy; 2026 Foodie. All Rights Reserved.</p>
    </footer>

</body>

</html>

<?php

// Close database connection
if ($recentOrdersResult) {
    mysqli_free_result($recentOrdersResult);
}

mysqli_close($conn);

?>
