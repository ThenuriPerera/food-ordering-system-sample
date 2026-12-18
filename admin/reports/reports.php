<?php

require_once __DIR__ . "/../../includes/auth.php";

require_once "../../config/db.php";

// Check admin login
if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

// ========================================
// 1. TOTAL REVENUE
// ========================================

$revenueQuery = "
    SELECT COALESCE(SUM(total_amount), 0) AS total_revenue
    FROM orders
    WHERE payment_status = 'paid'
";

$revenueResult = mysqli_query($conn, $revenueQuery);

$totalRevenue = 0;

if ($revenueResult) {
    $row = mysqli_fetch_assoc($revenueResult);
    $totalRevenue = (float) $row["total_revenue"];
    mysqli_free_result($revenueResult);
}

// ========================================
// 2. TOTAL PAID ORDERS
// ========================================

$paidOrdersQuery = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE payment_status = 'paid'
";

$paidOrdersResult = mysqli_query($conn, $paidOrdersQuery);

$totalPaidOrders = 0;

if ($paidOrdersResult) {
    $row = mysqli_fetch_assoc($paidOrdersResult);
    $totalPaidOrders = (int) $row["total"];
    mysqli_free_result($paidOrdersResult);
}

// ========================================
// 3. TOTAL UNPAID ORDERS
// ========================================

$unpaidOrdersQuery = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE payment_status = 'unpaid'
";

$unpaidOrdersResult = mysqli_query($conn, $unpaidOrdersQuery);

$totalUnpaidOrders = 0;

if ($unpaidOrdersResult) {
    $row = mysqli_fetch_assoc($unpaidOrdersResult);
    $totalUnpaidOrders = (int) $row["total"];
    mysqli_free_result($unpaidOrdersResult);
}

// ========================================
// 4. TOTAL ORDERS
// ========================================

$totalOrdersQuery = "
    SELECT COUNT(*) AS total
    FROM orders
";

$totalOrdersResult = mysqli_query($conn, $totalOrdersQuery);

$totalOrders = 0;

if ($totalOrdersResult) {
    $row = mysqli_fetch_assoc($totalOrdersResult);
    $totalOrders = (int) $row["total"];
    mysqli_free_result($totalOrdersResult);
}

// ========================================
// 5. AVERAGE PAID ORDER VALUE
// ========================================

$averageQuery = "
    SELECT COALESCE(AVG(total_amount), 0) AS average_value
    FROM orders
    WHERE payment_status = 'paid'
";

$averageResult = mysqli_query($conn, $averageQuery);

$averageOrderValue = 0;

if ($averageResult) {
    $row = mysqli_fetch_assoc($averageResult);
    $averageOrderValue = (float) $row["average_value"];
    mysqli_free_result($averageResult);
}

// ========================================
// 6. TOTAL DISCOUNTS GIVEN
// ========================================

$discountQuery = "
    SELECT COALESCE(SUM(discount_amount), 0) AS total_discount
    FROM orders
    WHERE payment_status = 'paid'
";

$discountResult = mysqli_query($conn, $discountQuery);

$totalDiscounts = 0;

if ($discountResult) {
    $row = mysqli_fetch_assoc($discountResult);
    $totalDiscounts = (float) $row["total_discount"];
    mysqli_free_result($discountResult);
}

// ========================================
// 7. TODAY'S REVENUE
// ========================================

$todayQuery = "
    SELECT COALESCE(SUM(total_amount), 0) AS today_revenue
    FROM orders
    WHERE payment_status = 'paid'
    AND DATE(created_at) = CURDATE()
";

$todayResult = mysqli_query($conn, $todayQuery);

$todayRevenue = 0;

if ($todayResult) {
    $row = mysqli_fetch_assoc($todayResult);
    $todayRevenue = (float) $row["today_revenue"];
    mysqli_free_result($todayResult);
}

// ========================================
// 8. THIS MONTH'S REVENUE
// ========================================

$monthQuery = "
    SELECT COALESCE(SUM(total_amount), 0) AS month_revenue
    FROM orders
    WHERE payment_status = 'paid'
    AND YEAR(created_at) = YEAR(CURDATE())
    AND MONTH(created_at) = MONTH(CURDATE())
";

$monthResult = mysqli_query($conn, $monthQuery);

$monthRevenue = 0;

if ($monthResult) {
    $row = mysqli_fetch_assoc($monthResult);
    $monthRevenue = (float) $row["month_revenue"];
    mysqli_free_result($monthResult);
}

// ========================================
// 9. DATE-WISE SALES REPORT
// ========================================

$startDate = "";
$endDate = "";
$dateRevenue = 0;
$dateOrders = 0;
$dateDiscounts = 0;
$dateReportGenerated = false;
$dateError = "";

if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET["filter_dates"])) {

    $startDate = isset($_GET["start_date"]) && is_string($_GET["start_date"])
        ? $_GET["start_date"]
        : "";
    $endDate = isset($_GET["end_date"]) && is_string($_GET["end_date"])
        ? $_GET["end_date"]
        : "";

    // Validate date format
    $start = DateTime::createFromFormat("!Y-m-d", $startDate);
    $end = DateTime::createFromFormat("!Y-m-d", $endDate);

    $validStart = $start && $start->format("Y-m-d") === $startDate;
    $validEnd = $end && $end->format("Y-m-d") === $endDate;

    if (!$validStart || !$validEnd) {

        $dateError = "Please select valid start and end dates.";

    } elseif ($startDate > $endDate) {

        $dateError = "Start date cannot be later than end date.";

    } else {

        $dateQuery = "
            SELECT
                COALESCE(SUM(total_amount), 0) AS revenue,
                COUNT(*) AS total_orders,
                COALESCE(SUM(discount_amount), 0) AS discounts
            FROM orders
            WHERE payment_status = 'paid'
            AND DATE(created_at) BETWEEN ? AND ?
        ";

        $dateStmt = mysqli_prepare($conn, $dateQuery);

        if ($dateStmt) {

            mysqli_stmt_bind_param(
                $dateStmt,
                "ss",
                $startDate,
                $endDate
            );

            if (mysqli_stmt_execute($dateStmt)) {

                mysqli_stmt_bind_result(
                    $dateStmt,
                    $dateRevenue,
                    $dateOrders,
                    $dateDiscounts
                );

                mysqli_stmt_fetch($dateStmt);

                $dateRevenue = (float) $dateRevenue;
                $dateOrders = (int) $dateOrders;
                $dateDiscounts = (float) $dateDiscounts;

                $dateReportGenerated = true;

            } else {

                $dateError = "Unable to generate the date-wise report.";

            }

            mysqli_stmt_close($dateStmt);

        } else {

            $dateError = "Unable to prepare the date-wise report.";

        }
    }
}
// ========================================
// 10. ORDER STATUS REPORT
// ========================================

$orderStatusCounts = [
    "Pending" => 0,
    "Processing" => 0,
    "Completed" => 0,
    "Cancelled" => 0
];

$statusQuery = "
    SELECT status, COUNT(*) AS total
    FROM orders
    GROUP BY status
";

$statusResult = mysqli_query($conn, $statusQuery);

if ($statusResult) {

    while ($row = mysqli_fetch_assoc($statusResult)) {

        $status = $row["status"];

        if (array_key_exists($status, $orderStatusCounts)) {
            $orderStatusCounts[$status] = (int) $row["total"];
        }
    }

    mysqli_free_result($statusResult);
}

// ========================================
// 13. ANALYTICS REPORT FILTER
// ========================================

$analyticsStartDate = isset($_GET["analytics_start_date"]) &&
    is_string($_GET["analytics_start_date"])
        ? $_GET["analytics_start_date"]
        : "";
$analyticsEndDate = isset($_GET["analytics_end_date"]) &&
    is_string($_GET["analytics_end_date"])
        ? $_GET["analytics_end_date"]
        : "";

$analyticsDateCondition = "";
$analyticsFilterError = "";

if ($analyticsStartDate !== "" || $analyticsEndDate !== "") {

    $start = DateTime::createFromFormat(
        "!Y-m-d",
        $analyticsStartDate
    );

    $end = DateTime::createFromFormat(
        "!Y-m-d",
        $analyticsEndDate
    );

    $validStart = $start &&
        $start->format("Y-m-d") === $analyticsStartDate;

    $validEnd = $end &&
        $end->format("Y-m-d") === $analyticsEndDate;

    if (!$validStart || !$validEnd) {

        $analyticsFilterError =
            "Please select both valid start and end dates.";

    } elseif ($analyticsStartDate > $analyticsEndDate) {

        $analyticsFilterError =
            "Start date cannot be later than end date.";

    } else {

        $analyticsDateCondition = "
            AND DATE(o.created_at) BETWEEN ? AND ?
        ";
    }
}

// ========================================
// 11. BEST-SELLING FOOD REPORT
// ========================================

$bestSellingFoods = [];

$bestSellingQuery = "
    SELECT
        f.name AS food_name,
        SUM(oi.quantity) AS total_sold,
        SUM(oi.quantity * oi.price) AS total_sales
    FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    INNER JOIN foods f ON oi.food_id = f.id
    WHERE o.payment_status = 'paid' $analyticsDateCondition
    GROUP BY f.id, f.name
    ORDER BY total_sold DESC
    LIMIT 5
";

$bestSellingStmt = mysqli_prepare($conn, $bestSellingQuery);

if (!$bestSellingStmt) {
    die("Unable to prepare the best-selling report.");
}

if ($analyticsDateCondition !== "") {
    mysqli_stmt_bind_param(
        $bestSellingStmt,
        "ss",
        $analyticsStartDate,
        $analyticsEndDate
    );
}

if (mysqli_stmt_execute($bestSellingStmt)) {
    $bestSellingResult = mysqli_stmt_get_result($bestSellingStmt);

    while ($row = mysqli_fetch_assoc($bestSellingResult)) {
        $bestSellingFoods[] = $row;
    }

    mysqli_free_result($bestSellingResult);
} else {
    die("Unable to load the best-selling report.");
}
mysqli_stmt_close($bestSellingStmt);
// ========================================
// 12. CATEGORY-WISE SALES REPORT
// ========================================

$categorySales = [];

$categorySalesQuery = "
    SELECT
        c.name AS category_name,
        SUM(oi.quantity) AS total_sold,
        SUM(oi.quantity * oi.price) AS total_sales
    FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    INNER JOIN foods f ON oi.food_id = f.id
    INNER JOIN categories c ON f.category_id = c.id
    WHERE o.payment_status = 'paid' $analyticsDateCondition
    GROUP BY c.id, c.name
    ORDER BY total_sales DESC
";

$categorySalesStmt = mysqli_prepare($conn, $categorySalesQuery);

if (!$categorySalesStmt) {
    die("Unable to prepare the category sales report.");
}

if ($analyticsDateCondition !== "") {
    mysqli_stmt_bind_param(
        $categorySalesStmt,
        "ss",
        $analyticsStartDate,
        $analyticsEndDate
    );
}

if (mysqli_stmt_execute($categorySalesStmt)) {
    $categorySalesResult = mysqli_stmt_get_result($categorySalesStmt);

    while ($row = mysqli_fetch_assoc($categorySalesResult)) {
        $categorySales[] = $row;
    }

    mysqli_free_result($categorySalesResult);
} else {
    die("Unable to load the category sales report.");
}
mysqli_stmt_close($categorySalesStmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports and Analytics - Foodie</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

    <!-- HEADER -->

    <header>

        <div class="logo">Foodie Admin</div>

        <nav>
            <a href="../dashboard.php">Dashboard</a>
            <a href="../foods/foods.php">Foods</a>
            <a href="../categories/categories.php">Categories</a>
            <a href="../orders/orders.php">Orders</a>
            <a href="../coupons.php">Coupons</a>
            <a href="../reviews.php">Reviews</a>
            <a href="reports.php">Reports</a>
            <form class="logout-form" method="POST" action="../../auth/logout.php">
                <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                <button class="logout-button" type="submit">Logout</button>
            </form>
        </nav>

    </header>

    <!-- REPORTS PAGE -->

    <section class="food-management">

        <div class="food-management-container">

            <h1>Reports and Analytics</h1>

            <p>View sales and order performance information.</p>

            <!-- SALES AND REVENUE REPORT CARDS -->

          <div class="dashboard-stats">

            <h2 style="margin-top: 35px; margin-bottom: 20px;">
                Sales and Revenue Summary
            </h2>

              <div class="dashboard-card">
                  <h3>Total Revenue</h3>
                  <p>Rs. <?= number_format($totalRevenue, 2) ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Total Orders</h3>
                  <p><?= $totalOrders ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Paid Orders</h3>
                  <p><?= $totalPaidOrders ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Unpaid Orders</h3>
                  <p><?= $totalUnpaidOrders ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Average Order Value</h3>
                  <p>Rs. <?= number_format($averageOrderValue, 2) ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Total Discounts</h3>
                  <p>Rs. <?= number_format($totalDiscounts, 2) ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>Today's Revenue</h3>
                  <p>Rs. <?= number_format($todayRevenue, 2) ?></p>
              </div>

              <div class="dashboard-card">
                  <h3>This Month's Revenue</h3>
                  <p>Rs. <?= number_format($monthRevenue, 2) ?></p>
              </div>

          </div>

          <!-- DATE-WISE SALES REPORT -->

          <h2 style="margin-top: 45px; margin-bottom: 20px;">
              Date-wise Sales Report
          </h2>

          <form method="GET" action="reports.php" class="date-report-form">

              <div class="date-report-field">

                  <label for="start_date">Start Date</label>

                  <input
                      type="date"
                      id="start_date"
                      name="start_date"
                      value="<?= htmlspecialchars($startDate) ?>"
                      required
                  >

              </div>

              <div class="date-report-field">

                  <label for="end_date">End Date</label>

                  <input
                      type="date"
                      id="end_date"
                      name="end_date"
                      value="<?= htmlspecialchars($endDate) ?>"
                      required
                  >

              </div>

              <button
                  type="submit"
                  name="filter_dates"
                  value="1"
                  class="add-food-button">

                  Generate Report

              </button>

          </form>
            <a
                href="export-reports.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>"
                class="add-food-button"
                style="display: inline-block; margin-top: 15px;"
            >
                Export Sales Report (CSV)
            </a>

          <?php if (!empty($dateError)): ?>

              <p class="date-report-error">
                  <?= htmlspecialchars($dateError) ?>
              </p>

          <?php endif; ?>

          <?php if ($dateReportGenerated): ?>

              <h3 class="date-report-result-title">
                  Sales Report Results
              </h3>

              <p>
                  Period:
                  <?= htmlspecialchars($startDate) ?>
                  to
                  <?= htmlspecialchars($endDate) ?>
              </p>

              <div class="dashboard-stats">

                  <div class="dashboard-card">

                      <h3>Total Revenue</h3>

                      <p>
                          Rs. <?= number_format($dateRevenue, 2) ?>
                      </p>

                  </div>

                  <div class="dashboard-card">

                      <h3>Paid Orders</h3>

                      <p><?= $dateOrders ?></p>

                  </div>

                  <div class="dashboard-card">

                      <h3>Total Discounts</h3>

                      <p>
                          Rs. <?= number_format($dateDiscounts, 2) ?>
                      </p>

                  </div>

              </div>

          <?php endif; ?>

            <!-- ORDER STATUS REPORT -->

            <h2 style="margin-top: 45px; margin-bottom: 20px;">
                Order Status Report
            </h2>

            <div class="dashboard-stats">

                <div class="dashboard-card">
                    <h3>Pending Orders</h3>
                    <p><?= $orderStatusCounts["Pending"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Processing Orders</h3>
                    <p><?= $orderStatusCounts["Processing"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Completed Orders</h3>
                    <p><?= $orderStatusCounts["Completed"] ?></p>
                </div>

                <div class="dashboard-card">
                    <h3>Cancelled Orders</h3>
                    <p><?= $orderStatusCounts["Cancelled"] ?></p>
                </div>

            </div>

            <!-- ANALYTICS REPORT FILTER -->

            <h2 style="margin-top: 45px; margin-bottom: 20px;">
                Filter Analytics Reports
            </h2>

            <form method="GET" action="reports.php" class="date-report-form">

                <div class="date-report-field">
                    <label for="analytics_start_date">Start Date</label>

                    <input
                        type="date"
                        id="analytics_start_date"
                        name="analytics_start_date"
                        value="<?= htmlspecialchars($analyticsStartDate) ?>"
                    >
                </div>

                <div class="date-report-field">
                    <label for="analytics_end_date">End Date</label>

                    <input
                        type="date"
                        id="analytics_end_date"
                        name="analytics_end_date"
                        value="<?= htmlspecialchars($analyticsEndDate) ?>"
                    >
                </div>

                <button type="submit" class="add-food-button">
                    Apply Filter
                </button>

                <a href="reports.php" class="add-food-button">
                    Clear Filter
                </a>

            </form>

            <?php if (!empty($analyticsFilterError)): ?>

                <p class="date-report-error">
                    <?= htmlspecialchars($analyticsFilterError) ?>
                </p>

            <?php endif; ?>

            <!-- BEST-SELLING FOOD REPORT -->

            <h2 style="margin-top: 45px; margin-bottom: 20px;">
                Best-Selling Foods
            </h2>

            <div class="table-container">

                <table class="reviews-table">

                    <thead>
                        <tr>
                            <th>Food Name</th>
                            <th>Quantity Sold</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($bestSellingFoods)): ?>

                            <?php foreach ($bestSellingFoods as $food): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($food["food_name"]) ?>
                                    </td>

                                    <td>
                                        <?= (int) $food["total_sold"] ?>
                                    </td>

                                    <td>
                                        Rs. <?= number_format(
                                            (float) $food["total_sales"],
                                            2
                                        ) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3">No paid food orders available.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- CATEGORY-WISE SALES REPORT -->

            <h2 style="margin-top: 45px; margin-bottom: 20px;">
                Category-Wise Sales Report
            </h2>

            <div class="table-container">

                <table class="reviews-table">

                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Quantity Sold</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($categorySales)): ?>

                            <?php foreach ($categorySales as $category): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($category["category_name"]) ?>
                                    </td>

                                    <td>
                                        <?= (int) $category["total_sold"] ?>
                                    </td>

                                    <td>
                                        Rs. <?= number_format(
                                            (float) $category["total_sales"],
                                            2
                                        ) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="3">No category sales available.</td>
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

mysqli_close($conn);

?>
