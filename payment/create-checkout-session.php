
<?php

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../includes/functions.php";

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/stripe_api.php";

// Check customer login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
requireCustomer();

// Accept POST only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../checkout/checkout.php");
    exit;
}

// Verify CSRF token
verifyCSRFToken();

// Get customer information
$userId = (int) $_SESSION["user_id"];

$customerName = isset($_POST["customer_name"]) && is_string($_POST["customer_name"])
    ? trim($_POST["customer_name"])
    : "";
$phone = isset($_POST["phone"]) && is_string($_POST["phone"])
    ? trim($_POST["phone"])
    : "";
$address = isset($_POST["address"]) && is_string($_POST["address"])
    ? trim($_POST["address"])
    : "";
$couponCode = isset($_POST["coupon_code"]) && is_string($_POST["coupon_code"])
    ? strtoupper(trim($_POST["coupon_code"]))
    : "";

if (
    $customerName === "" ||
    $phone === "" ||
    $address === ""
) {
    die("Please complete all checkout fields.");
}

if (
    strlen($customerName) > 100 ||
    strlen($address) > 255 ||
    strlen($phone) > 50 ||
    strlen($couponCode) > 50
) {
    die("Please enter valid customer information.");
}

// Check cart
if (empty($_SESSION["cart"])) {
    die("Your shopping cart is empty.");
}

$cartItems = [];
$totalAmount = 0;
$discountAmount = 0;
$finalAmount = 0;
$transactionStarted = false;

try {

    // Get current food prices from database
    $foodStmt = $conn->prepare(
        "SELECT id, name, price
         FROM foods
         WHERE id = ?"
    );

    foreach ($_SESSION["cart"] as $foodId => $quantity) {

        $foodId = (int) $foodId;
        $quantity = (int) $quantity;

        if ($foodId <= 0 || $quantity <= 0 || $quantity > 99) {
            throw new Exception("Invalid cart item.");
        }

        $foodStmt->bind_param("i", $foodId);
        $foodStmt->execute();

        $food = $foodStmt->get_result()->fetch_assoc();

        if (!$food) {
            throw new Exception("A food item is no longer available.");
        }

        $price = (float) $food["price"];
        $subtotal = $price * $quantity;

        $cartItems[] = [
            "food_id" => $foodId,
            "name" => $food["name"],
            "price" => $price,
            "quantity" => $quantity,
            "subtotal" => $subtotal
        ];

        $totalAmount += $subtotal;
    }

    $foodStmt->close();

    if (empty($cartItems) || $totalAmount <= 0) {
        throw new Exception("Invalid order total.");
    }

    // Validate coupon if the customer entered one
    $couponCodeToSave = null;

    if ($couponCode !== "") {

        $couponStmt = $conn->prepare(
            "SELECT discount, discount_type
             FROM coupons
             WHERE code = ?
             AND status = 'active'
             AND expiry_date >= CURDATE()"
        );

        $couponStmt->bind_param("s", $couponCode);
        $couponStmt->execute();

        $coupon = $couponStmt->get_result()->fetch_assoc();

        $couponStmt->close();

        if (!$coupon) {
            throw new Exception(
                "Invalid, inactive or expired coupon code."
            );
        }

        $discount = (float) $coupon["discount"];

        if ($coupon["discount_type"] === "percentage") {

            $discountAmount = $totalAmount * ($discount / 100);

        } elseif ($coupon["discount_type"] === "fixed") {

            $discountAmount = $discount;

        } else {

            throw new Exception("Invalid coupon discount type.");

        }

        // Discount cannot exceed the order total
        $discountAmount = min($discountAmount, $totalAmount);

        $couponCodeToSave = $couponCode;
    }

    // Calculate final amount
    $finalAmount = round($totalAmount - $discountAmount, 2);

    if ($finalAmount <= 0) {
        throw new Exception("The final payment amount must be greater than zero.");
    }

    // Create order and order items in a transaction
    $conn->begin_transaction();
    $transactionStarted = true;

    $status = "Pending";

    $orderStmt = $conn->prepare(
        "INSERT INTO orders
        (
            user_id,
            customer_name,
            total_amount,
            status,
            address,
            phone,
            coupon_code,
            discount_amount
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $orderStmt->bind_param(
        "isdssssd",
        $userId,
        $customerName,
        $finalAmount,
        $status,
        $address,
        $phone,
        $couponCodeToSave,
        $discountAmount
    );

    $orderStmt->execute();

    $orderId = $conn->insert_id;

    $orderStmt->close();

    // Save original food prices in order_items
    $itemStmt = $conn->prepare(
        "INSERT INTO order_items
        (order_id, food_id, quantity, price)
        VALUES (?, ?, ?, ?)"
    );

    foreach ($cartItems as $item) {

        $foodId = $item["food_id"];
        $quantity = $item["quantity"];
        $price = $item["price"];

        $itemStmt->bind_param(
            "iiid",
            $orderId,
            $foodId,
            $quantity,
            $price
        );

        $itemStmt->execute();
    }

    $itemStmt->close();

    $conn->commit();
    $transactionStarted = false;

    // Create one Stripe line item using the final discounted amount
    $lineItems = [
        "line_items[0][price_data][currency]" => STRIPE_CURRENCY,

        "line_items[0][price_data][product_data][name]"
            => "Foodie Order #" . $orderId,

        "line_items[0][price_data][unit_amount]"
            => (int) round($finalAmount * 100),

        "line_items[0][quantity]" => 1
    ];

    // Create Checkout Session parameters
    $payload = array_merge($lineItems, [

        "mode" => "payment",

        "success_url" =>
            BASE_URL . "/payment/success.php?session_id={CHECKOUT_SESSION_ID}",

        "cancel_url" =>
            BASE_URL . "/payment/cancel.php?order_id=" . $orderId,

        "client_reference_id" => (string) $userId,

        "metadata[order_id]" => (string) $orderId,

        "metadata[user_id]" => (string) $userId,

        "metadata[coupon_code]" => $couponCodeToSave ?? "",

        "metadata[discount_amount]" => (string) $discountAmount,

        "payment_intent_data[metadata][order_id]"
            => (string) $orderId

    ]);

    // Add customer email if available
    if (!empty($_SESSION["user_email"])) {
        $payload["customer_email"] = $_SESSION["user_email"];
    }

    // Send request to Stripe
    $stripeSession = stripeApiRequest(
        "POST",
        "/checkout/sessions",
        $payload,
        "foodie-order-" . $orderId
    );

    if (empty($stripeSession["id"]) || empty($stripeSession["url"])) {
        throw new Exception("Stripe did not return a Checkout URL.");
    }

    $sessionId = $stripeSession["id"];

    // Save Stripe session ID
    $updateStmt = $conn->prepare(
        "UPDATE orders
         SET stripe_session_id = ?
         WHERE id = ? AND user_id = ?"
    );

    $updateStmt->bind_param(
        "sii",
        $sessionId,
        $orderId,
        $userId
    );

    $updateStmt->execute();

    $updateStmt->close();

    // Redirect customer to Stripe Checkout
    header("Location: " . $stripeSession["url"], true, 303);
    exit;

} catch (Throwable $e) {

    if ($transactionStarted) {
        $conn->rollback();
        $transactionStarted = false;
    }

    $message = $e->getMessage();
    error_log("Stripe Checkout Error: " . $message);

    http_response_code(500);
    header("Content-Type: text/plain; charset=UTF-8");
    die("Unable to start payment. " . $message);
}
