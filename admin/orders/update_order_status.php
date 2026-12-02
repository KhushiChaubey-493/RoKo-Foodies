
<?php

session_start();

require_once "../../backend/database.php";

// ADMIN LOGIN CHECK
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

// REQUEST METHOD CHECK
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit;
}

// CSRF TOKEN VALIDATION
$submittedToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    die("Invalid form submission. Please go back and refresh the page.");
}

// GET FORM DATA
$orderId = (int) ($_POST["order_id"] ?? 0);
$status = trim($_POST["order_status"] ?? "");

// VALIDATE ORDER ID
if ($orderId <= 0) {
    header("Location: orders.php");
    exit;
}

// ALLOWED ORDER STATUSES
$allowedStatuses = [
    "Pending",
    "Confirmed",
    "Preparing",
    "Out for Delivery",
    "Delivered",
    "Cancelled"
];

if (!in_array($status, $allowedStatuses, true)) {
    header("Location: orders.php");
    exit;
}

// UPDATE ORDER STATUS
$sql = "
    UPDATE orders
    SET order_status = ?
    WHERE id = ?
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare order update.");
}

$stmt->bind_param(
    "si",
    $status,
    $orderId
);

if (!$stmt->execute()) {
    die("Failed to update order status.");
}

$stmt->close();
$conn->close();

// BACK TO ADMIN ORDERS
header("Location: orders.php");
exit;
