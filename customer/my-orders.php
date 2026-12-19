<?php

// Include authentication functions
require_once "../includes/auth.php";

// Allow only logged-in customers
requireCustomer();

// Connect to database
require_once "../config/db.php";

// Get logged-in customer's ID
$userId = $_SESSION["user_id"];

// Retrieve all orders belonging to this customer
$sql = "SELECT id, customer_name, total_amount,
               status, payment_status, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $userId);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders - Foodie</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .orders-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .order-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .order-card p {
            margin: 10px 0;
        }

        .track-btn {
            display: inline-block;
            background: #ff6b35;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }

        .track-btn:hover {
            background: #e85b29;
        }

        .empty-message {
            background: white;
            padding: 25px;
            text-align: center;
            border-radius: 10px;
        }

    </style>

</head>

<body>

    <h1 style="text-align:center;">My Orders</h1>

    <div class="orders-container">

        <?php if ($result->num_rows > 0): ?>

            <?php while ($order = $result->fetch_assoc()): ?>

                <div class="order-card">

                    <h2>
                        Order #<?php echo (int)$order["id"]; ?>
                    </h2>

                    <p>
                        <strong>Customer:</strong>
                        <?php echo htmlspecialchars($order["customer_name"]); ?>
                    </p>

                    <p>
                        <strong>Total:</strong>
                        Rs. <?php echo number_format((float)$order["total_amount"], 2); ?>
                    </p>

                    <p>
                        <strong>Order Status:</strong>
                        <?php echo htmlspecialchars($order["status"]); ?>
                    </p>

                    <p>
                        <strong>Payment Status:</strong>
                        <?php echo htmlspecialchars($order["payment_status"]); ?>
                    </p>

                    <p>
                        <strong>Order Date:</strong>
                        <?php echo htmlspecialchars($order["created_at"]); ?>
                    </p>

                    <a
                        href="track-order.php?order_id=<?php echo (int)$order["id"]; ?>"
                        class="track-btn">

                        Track Order

                    </a>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-message">

                <h3>You haven't placed any orders yet.</h3>

                <a href="../menu/index.php">Explore Our Menu</a>

            </div>

        <?php endif; ?>

    </div>

</body>

</html>

<?php

$stmt->close();

?>
