<?php

require_once "../../includes/auth.php";
requireAdmin();

require_once "../../config/db.php";
require_once __DIR__ . "/../../includes/functions.php";

$message = "";
$messageType = "success";

// Create a new coupon
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCSRFToken();

    $code = isset($_POST["code"]) && is_string($_POST["code"])
        ? strtoupper(trim($_POST["code"]))
        : "";
    $discount = filter_input(INPUT_POST, "discount", FILTER_VALIDATE_FLOAT);
    $discountType = isset($_POST["discount_type"]) && is_string($_POST["discount_type"])
        ? $_POST["discount_type"]
        : "";
    $expiryDate = isset($_POST["expiry_date"]) && is_string($_POST["expiry_date"])
        ? $_POST["expiry_date"]
        : "";

    if ($code === "" || strlen($code) > 50) {
        $message = "Please enter a valid coupon code.";
        $messageType = "error";

    } elseif ($discount === false || $discount <= 0 || $discount > 99999999.99) {
        $message = "Please enter a valid discount amount.";
        $messageType = "error";

    } elseif (!in_array($discountType, ["percentage", "fixed"], true)) {
        $message = "Invalid discount type.";
        $messageType = "error";

    } elseif ($discountType === "percentage" && $discount > 100) {
        $message = "Percentage discount cannot exceed 100%.";
        $messageType = "error";

    } elseif (
        !($date = DateTime::createFromFormat("!Y-m-d", $expiryDate)) ||
        $date->format("Y-m-d") !== $expiryDate
    ) {
        $message = "Please enter a valid expiry date.";
        $messageType = "error";

    } elseif ($expiryDate < date("Y-m-d")) {
        $message = "Expiry date cannot be in the past.";
        $messageType = "error";

    } else {

        // Check whether the coupon code already exists
        $checkSql = "SELECT id FROM coupons WHERE code = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $code);
        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {

            $message = "This coupon code already exists.";
            $messageType = "error";

        } else {

            // Insert the coupon
            $sql = "INSERT INTO coupons
                    (code, discount, discount_type, expiry_date, status)
                    VALUES (?, ?, ?, ?, 'active')";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "sdss",
                $code,
                $discount,
                $discountType,
                $expiryDate
            );

            if ($stmt->execute()) {
                header("Location: coupons.php?success=1");
                exit;
            } else {
                $message = "Unable to create coupon.";
                $messageType = "error";
            }

            $stmt->close();
        }

        $checkStmt->close();
    }
}

// Success message
if (isset($_GET["success"])) {
    $message = "Coupon created successfully!";
    $messageType = "success";

} elseif (isset($_GET["updated"])) {
    $message = "Coupon updated successfully!";
    $messageType = "success";

} elseif (isset($_GET["deleted"])) {
    $message = "Coupon deleted successfully!";
    $messageType = "success";

} elseif (isset($_GET["status_updated"])) {
    $message = "Coupon status updated successfully!";
    $messageType = "success";
}

// Get all coupons
$sql = "SELECT * FROM coupons ORDER BY id DESC";
$coupons = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Coupons - Foodie</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .coupon-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .coupon-form,
        .coupon-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .coupon-form label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        .coupon-form input,
        .coupon-form select {
            width: 100%;
            padding: 10px;
            margin-top: 8px;
            box-sizing: border-box;
        }

        .coupon-form button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            background: #e8f5e9;
        }

        .message.error {
            background: #ffebee;
        }

        .coupon-card p {
            margin: 8px 0;
        }

    </style>

</head>

<body>

<div class="coupon-container">

    <h1>Coupon Management</h1>

    <?php if ($message !== ""): ?>

        <p class="message <?php echo $messageType === "error" ? "error" : ""; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <div class="coupon-form">

        <h2>Create New Coupon</h2>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

            <label for="code">Coupon Code</label>

            <input
                type="text"
                name="code"
                id="code"
                placeholder="Example: WELCOME10"
                maxlength="50"
                required
            >

            <label for="discount">Discount</label>

            <input
                type="number"
                name="discount"
                id="discount"
                min="0.01"
                step="0.01"
                placeholder="Example: 10"
                required
            >

            <label for="discount_type">Discount Type</label>

            <select name="discount_type" id="discount_type" required>

                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (Rs.)</option>

            </select>

            <label for="expiry_date">Expiry Date</label>

            <input
                type="date"
                name="expiry_date"
                id="expiry_date"
                min="<?php echo date('Y-m-d'); ?>"
                required
            >

            <button type="submit">Create Coupon</button>

        </form>

    </div>

    <h2>Existing Coupons</h2>

    <?php if ($coupons && $coupons->num_rows > 0): ?>

        <?php while ($coupon = $coupons->fetch_assoc()): ?>

            <div class="coupon-card">

                <h3>
                    <?php echo htmlspecialchars($coupon["code"]); ?>
                </h3>

                <p>
                    <strong>Discount:</strong>
                    <?php echo number_format((float)$coupon["discount"], 2); ?>
                    <?php echo $coupon["discount_type"] === "percentage" ? "%" : "Rs."; ?>
                </p>

                <p>
                    <strong>Expiry Date:</strong>
                    <?php echo htmlspecialchars($coupon["expiry_date"]); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?php echo htmlspecialchars($coupon["status"]); ?>
                </p>

                <a href="edit-coupon.php?id=<?php echo (int)$coupon["id"]; ?>">
                    Edit
                </a>

                <form action="coupon-actions.php" method="POST"
                    style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

                    <input type="hidden" name="coupon_id"
                        value="<?php echo (int)$coupon["id"]; ?>">

                    <?php if ($coupon["status"] === "active"): ?>

                        <input type="hidden" name="action" value="deactivate">
                        <button type="submit">Deactivate</button>

                    <?php else: ?>

                        <input type="hidden" name="action" value="activate">
                        <button type="submit">Activate</button>

                    <?php endif; ?>

                </form>

                <form action="coupon-actions.php" method="POST"
                    style="display:inline;"
                    onsubmit="return confirm('Are you sure you want to delete this coupon?');">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

                    <input type="hidden" name="coupon_id"
                        value="<?php echo (int)$coupon["id"]; ?>">

                    <input type="hidden" name="action" value="delete">

                    <button type="submit">Delete</button>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>No coupons have been created yet.</p>

    <?php endif; ?>

</div>

</body>
</html>
