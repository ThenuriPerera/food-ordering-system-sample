
<?php

// Start session if it has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the user is logged in
function requireLogin()
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: ../auth/login.php");
        exit;
    }
}

// Check whether the logged-in user is a customer
function requireCustomer()
{
    requireLogin();

    if ($_SESSION["user_role"] !== "customer") {
        header("Location: ../index.php");
        exit;
    }
}

// Check whether the logged-in user is an admin
function requireAdmin()
{
    requireLogin();

    if ($_SESSION["user_role"] !== "admin") {
        header("Location: ../index.php");
        exit;
    }
}

?>
