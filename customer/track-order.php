<?php

// Include authentication functions
require_once "../includes/auth.php";

// Allow only logged-in customers
requireCustomer();

// Connect to database
require_once "../config/db.php";

// Get logged-in customer ID
$userId = $_SESSION["user_id"];

// Get order ID from URL
$orderId = filter_input(INPUT_GET, "order_id", FILTER_VALIDATE_INT);

// Validate order ID
if (!$orderId || $orderId < 1) {
    die("Invalid order ID.");
}

// Retrieve order belonging to this customer
$sql = "SELECT *
        FROM orders
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $orderId, $userId);
$stmt->execute();

$result = $stmt->get_result();

// Check whether order exists
if ($result->num_rows !== 1) {
    die("Order not found.");
}

$order = $result->fetch_assoc();

$stmt->close();

// Retrieve ordered food items
$itemSql = "SELECT foods.name,
                   order_items.quantity,
                   order_items.price
            FROM order_items
            INNER JOIN foods
            ON order_items.food_id = foods.id
            WHERE order_items.order_id = ?";

$itemStmt = $conn->prepare($itemSql);
$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();

$items = $itemStmt->get_result();

// Define order progress
$statuses = ["Pending", "Processing", "Completed"];

$currentStatus = $order["status"];

$currentIndex = array_search($currentStatus, $statuses);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Track Order - Foodie</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .tracking-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
        }

        .status-box {
            padding: 15px;
            background: #f2f2f2;
            border-radius: 8px;
            margin: 20px 0;
        }

        .progress {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 30px 0;
        }

        .step {
            flex: 1;
            text-align: center;
            padding: 12px 5px;
            border-radius: 8px;
            background: #ddd;
            color: #333;
        }

        .step.active {
            background: #28a745;
            color: white;
        }

        .cancelled {
            background: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 8px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .items-table th,
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .back-btn {
            display: inline-block;
            background: #ff6b35;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }

        @media (max-width: 500px) {

            .progress {
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<div class="tracking-container">

    <h1>Track Your Order</h1>

    <h2>
        Order #<?php echo (int)$order["id"]; ?>
    </h2>

    <div class="status-box">

        <p>
            <strong>Order Status:</strong>
            <?php echo htmlspecialchars($currentStatus); ?>
        </p>

        <p>
            <strong>Payment Status:</strong>
            <?php echo htmlspecialchars($order["payment_status"]); ?>
        </p>

        <p>
            <strong>Total Amount:</strong>
            Rs. <?php echo number_format((float)$order["total_amount"], 2); ?>
        </p>

        <p>
            <strong>Order Date:</strong>
            <?php echo htmlspecialchars($order["created_at"]); ?>
        </p>

    </div>

    <h2>Order Progress</h2>

    <?php if ($currentStatus === "Cancelled"): ?>

        <div class="cancelled">
            Your order has been cancelled.
        </div>

    <?php elseif ($currentIndex !== false): ?>

        <div class="progress">

            <?php foreach ($statuses as $index => $status): ?>

                <div class="step <?php echo ($index <= $currentIndex) ? "active" : ""; ?>">

                    <?php echo htmlspecialchars($status); ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>
            Current status:
            <?php echo htmlspecialchars($currentStatus); ?>
        </p>

    <?php endif; ?>

    <h2>Ordered Items</h2>

    <table class="items-table">

        <thead>

            <tr>
                <th>Food</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>

        </thead>

        <tbody>

            <?php while ($item = $items->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($item["name"]); ?>
                    </td>

                    <td>
                        <?php echo (int)$item["quantity"]; ?>
                    </td>

                    <td>
                        Rs. <?php echo number_format((float)$item["price"], 2); ?>
                    </td>

                    <td>
                        Rs. <?php
                        echo number_format(
                            (float)$item["price"] * (int)$item["quantity"],
                            2
                        );
                        ?>
                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

    <a href="my-orders.php" class="back-btn">
        Back to My Orders
    </a>

</div>

</body>

</html>

<?php

$itemStmt->close();

?>

