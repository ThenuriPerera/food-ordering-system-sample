<?php

require_once __DIR__ . "/../../includes/auth.php";

require_once "../../config/db.php";

// Check admin access
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Get date filters
$startDate = isset($_GET["start_date"]) && is_string($_GET["start_date"])
    ? $_GET["start_date"]
    : "";
$endDate = isset($_GET["end_date"]) && is_string($_GET["end_date"])
    ? $_GET["end_date"]
    : "";

$whereCondition = "";
$params = [];
$types = "";

if ($startDate !== "" || $endDate !== "") {

    $start = DateTime::createFromFormat("!Y-m-d", $startDate);
    $end = DateTime::createFromFormat("!Y-m-d", $endDate);

    $validStart = $start &&
        $start->format("Y-m-d") === $startDate;

    $validEnd = $end &&
        $end->format("Y-m-d") === $endDate;

    if (!$validStart || !$validEnd || $startDate > $endDate) {
        die("Please provide a valid date range.");
    }

    $whereCondition = "
        AND DATE(created_at) BETWEEN ? AND ?
    ";

    $types = "ss";
    $params = [$startDate, $endDate];
}

// Prepare daily sales query
$query = "
    SELECT
        DATE(created_at) AS sale_date,
        COUNT(*) AS paid_orders,
        COALESCE(SUM(total_amount), 0) AS total_revenue,
        COALESCE(SUM(discount_amount), 0) AS total_discounts
    FROM orders
    WHERE payment_status = 'paid'
    $whereCondition
    GROUP BY DATE(created_at)
    ORDER BY sale_date DESC
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Unable to prepare export report.");
}

if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        $params[0],
        $params[1]
    );
}

if (!mysqli_stmt_execute($stmt)) {
    die("Unable to generate export report.");
}

mysqli_stmt_bind_result(
    $stmt,
    $saleDate,
    $paidOrders,
    $totalRevenue,
    $totalDiscounts
);

// CSV download headers
header("Content-Type: text/csv; charset=utf-8");
header(
    "Content-Disposition: attachment; filename=daily_sales_report.csv"
);

$output = fopen("php://output", "w");

// CSV column headings
fputcsv($output, [
    "Date",
    "Paid Orders",
    "Total Revenue (Rs.)",
    "Total Discounts (Rs.)"
]);

// Export rows
while (mysqli_stmt_fetch($stmt)) {

    fputcsv($output, [
        $saleDate,
        $paidOrders,
        number_format((float) $totalRevenue, 2, ".", ""),
        number_format((float) $totalDiscounts, 2, ".", "")
    ]);
}

fclose($output);

mysqli_stmt_close($stmt);

mysqli_close($conn);

exit;

?>