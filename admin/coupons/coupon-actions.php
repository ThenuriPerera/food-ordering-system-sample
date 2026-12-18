<?php

require_once "../../includes/auth.php";
requireAdmin();

require_once "../../config/db.php";
require_once __DIR__ . "/../../includes/functions.php";

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: coupons.php");
    exit;
}

verifyCSRFToken();

$couponId = filter_input(INPUT_POST, "coupon_id", FILTER_VALIDATE_INT);
$action = $_POST["action"] ?? "";

if (!$couponId || $couponId < 1) {
    die("Invalid coupon ID.");
}

// Activate coupon
if ($action === "activate") {

    $sql = "UPDATE coupons SET status = 'active' WHERE id = ?";

// Deactivate coupon
} elseif ($action === "deactivate") {

    $sql = "UPDATE coupons SET status = 'inactive' WHERE id = ?";

// Delete coupon
} elseif ($action === "delete") {

    $sql = "DELETE FROM coupons WHERE id = ?";

} else {

    die("Invalid action.");
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $couponId);

if ($stmt->execute()) {

    if ($action === "delete") {
        header("Location: coupons.php?deleted=1");
    } else {
        header("Location: coupons.php?status_updated=1");
    }

    exit;

} else {

    echo "Unable to perform the requested action.";

}

$stmt->close();

?>
