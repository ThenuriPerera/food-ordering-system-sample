<?php

require_once "../../includes/auth.php";
requireAdmin();

require_once "../../config/db.php";
require_once __DIR__ . "/../../includes/functions.php";

$couponId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$couponId || $couponId < 1) {
    die("Invalid coupon ID.");
}

// Get the selected coupon
$sql = "SELECT * FROM coupons WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $couponId);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Coupon not found.");
}

$coupon = $result->fetch_assoc();
$stmt->close();

$message = "";

// Update coupon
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

    $date = DateTime::createFromFormat("!Y-m-d", $expiryDate);

    if ($code === "" || strlen($code) > 50) {
        $message = "Please enter a valid coupon code.";

    } elseif ($discount === false || $discount <= 0 || $discount > 99999999.99) {
        $message = "Please enter a valid discount.";

    } elseif (!in_array($discountType, ["percentage", "fixed"], true)) {
        $message = "Invalid discount type.";

    } elseif ($discountType === "percentage" && $discount > 100) {
        $message = "Percentage discount cannot exceed 100%.";

    } elseif (!$date || $date->format("Y-m-d") !== $expiryDate) {
        $message = "Please enter a valid expiry date.";

    } elseif ($expiryDate < date("Y-m-d")) {
        $message = "Expiry date cannot be in the past.";

    } else {

        // Check whether another coupon uses this code
        $checkSql = "SELECT id FROM coupons
                     WHERE code = ? AND id != ?";

        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("si", $code, $couponId);
        $checkStmt->execute();

        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {

            $message = "Another coupon already uses this code.";

        } else {

            $updateSql = "UPDATE coupons
                          SET code = ?,
                              discount = ?,
                              discount_type = ?,
                              expiry_date = ?
                          WHERE id = ?";

            $updateStmt = $conn->prepare($updateSql);

            $updateStmt->bind_param(
                "sdssi",
                $code,
                $discount,
                $discountType,
                $expiryDate,
                $couponId
            );

            if ($updateStmt->execute()) {
                header("Location: coupons.php?updated=1");
                exit;
            } else {
                $message = "Unable to update coupon.";
            }

            $updateStmt->close();
        }

        $checkStmt->close();
    }

    // Keep the submitted values in the form if validation fails
    $coupon["code"] = $code;
    $coupon["discount"] = $discount === false ? "" : $discount;
    $coupon["discount_type"] = $discountType;
    $coupon["expiry_date"] = $expiryDate;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Coupon - Foodie</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <h1>Edit Coupon</h1>

    <?php if ($message !== ""): ?>
        <p style="color:red;">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

        <label for="code">Coupon Code</label><br>

        <input
            type="text"
            name="code"
            id="code"
            maxlength="50"
            value="<?php echo htmlspecialchars($coupon["code"]); ?>"
            required
        >

        <br><br>

        <label for="discount">Discount</label><br>

        <input
            type="number"
            name="discount"
            id="discount"
            min="0.01"
            step="0.01"
            value="<?php echo htmlspecialchars((string)$coupon["discount"]); ?>"
            required
        >

        <br><br>

        <label for="discount_type">Discount Type</label><br>

        <select name="discount_type" id="discount_type" required>

            <option value="percentage"
                <?php echo $coupon["discount_type"] === "percentage" ? "selected" : ""; ?>>
                Percentage (%)
            </option>

            <option value="fixed"
                <?php echo $coupon["discount_type"] === "fixed" ? "selected" : ""; ?>>
                Fixed Amount (Rs.)
            </option>

        </select>

        <br><br>

        <label for="expiry_date">Expiry Date</label><br>

        <input
            type="date"
            name="expiry_date"
            id="expiry_date"
            value="<?php echo htmlspecialchars($coupon["expiry_date"]); ?>"
            required
        >

        <br><br>

        <button type="submit">Update Coupon</button>

        <a href="coupons.php">Cancel</a>

    </form>

</body>
</html>
