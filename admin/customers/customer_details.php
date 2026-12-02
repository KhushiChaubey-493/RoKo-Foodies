<?php
session_start();
require_once "../../backend/database.php";

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$customerId = (int) ($_GET["id"] ?? 0);

if ($customerId <= 0) {
    header("Location: customers.php");
    exit;
}

$sql = "SELECT id, name, email, role, created_at FROM users WHERE id = ? AND role = 'user' LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare customer query.");
}

$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: customers.php");
    exit;
}

$customer = $result->fetch_assoc();
$stmt->close();

$totalOrders = 0;
$totalSpent = 0;

$sql = "SELECT COUNT(*) AS total_orders, COALESCE(SUM(CASE WHEN order_status != 'Cancelled' THEN total_amount ELSE 0 END), 0) AS total_spent FROM orders WHERE user_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare customer statistics query.");
}

$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $totalOrders = (int) $row["total_orders"];
    $totalSpent = (float) $row["total_spent"];
}

$stmt->close();

$customerOrders = [];

$sql = "SELECT id, total_amount, order_status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare customer orders query.");
}

$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

while ($order = $result->fetch_assoc()) {
    $order["total_amount"] = (float) $order["total_amount"];
    $customerOrders[] = $order;
}

$stmt->close();

function getCustomerStatusClass($status)
{
    return strtolower(str_replace(" ", "-", trim($status)));
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($customer["name"]) ?> - Customer Details - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/customer_details.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/responsive.css">

</head>

<body>
    <header>
        <a href="../index.php" class="logo">
            <img src="../../assets/images/logo.png" alt="RoKo Foodies Logo">
            <h2>RoKo Foodies Admin</h2>
        </a>
        
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
            <ul>
                <li><a href="../index.php">Dashboard</a></li>
                <li><a href="../orders/orders.php">Orders</a></li>
                <li><a href="customers.php" class="active">Customers</a></li>
                <li><a href="../dishes/dishes.php">Dishes</a></li>
                <li><a href="../../index.php">View Website</a></li>
                <li><a href="../../logout.php" class="colored-btn">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="customer-details-main">
        <div class="customer-details-container">
            <a href="customers.php" class="customer-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Customers
            </a>

            <div class="customer-details-header">
                <div class="customer-details-title">
                    <h1>Customer Details</h1>
                    <p>View customer information and order activity.</p>
                </div>
            </div>

            <section class="customer-profile-card">
                <div class="customer-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="customer-profile-info">
                    <h2><?= htmlspecialchars($customer["name"]) ?></h2>
                    <p>
                        <i class="fa-solid fa-envelope"></i>
                        <?= htmlspecialchars($customer["email"]) ?>
                    </p>
                    <p>
                        <i class="fa-regular fa-calendar"></i>
                        Registered: <?= date("d M Y", strtotime($customer["created_at"])) ?>
                    </p>
                </div>
            </section>

            <section class="customer-stats">
                <div class="customer-stat-card">
                    <div class="customer-stat-icon">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div class="customer-stat-info">
                        <h3><?= $totalOrders ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>

                <div class="customer-stat-card">
                    <div class="customer-stat-icon">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                    <div class="customer-stat-info">
                        <h3>₹<?= number_format($totalSpent, 2) ?></h3>
                        <p>Total Spent</p>
                    </div>
                </div>

                <div class="customer-stat-card">
                    <div class="customer-stat-icon">
                        <i class="fa-solid fa-user-tag"></i>
                    </div>
                    <div class="customer-stat-info">
                        <h3><?= htmlspecialchars(ucfirst($customer["role"])) ?></h3>
                        <p>Account Role</p>
                    </div>
                </div>
            </section>

            <section class="customer-section">
                <div class="customer-section-header">
                    <h2>
                        <i class="fa-solid fa-user"></i>
                        Customer Information
                    </h2>
                </div>

                <div class="customer-information-grid">
                    <div class="customer-information-item">
                        <span>
                            <i class="fa-solid fa-user"></i>
                            Customer Name
                        </span>
                        <strong><?= htmlspecialchars($customer["name"]) ?></strong>
                    </div>

                    <div class="customer-information-item">
                        <span>
                            <i class="fa-solid fa-envelope"></i>
                            Email Address
                        </span>
                        <strong><?= htmlspecialchars($customer["email"]) ?></strong>
                    </div>

                    <div class="customer-information-item">
                        <span>
                            <i class="fa-regular fa-calendar"></i>
                            Registered
                        </span>
                        <strong><?= date("d M Y, h:i A", strtotime($customer["created_at"])) ?></strong>
                    </div>

                    <div class="customer-information-item">
                        <span>
                            <i class="fa-solid fa-user-shield"></i>
                            Account Role
                        </span>
                        <strong><?= htmlspecialchars(ucfirst($customer["role"])) ?></strong>
                    </div>
                </div>
            </section>

            <section class="customer-section">
                <div class="customer-section-header">
                    <h2>
                        <i class="fa-solid fa-box-open"></i>
                        Order History
                    </h2>
                    <span>
                        <?= count($customerOrders) ?>
                        <?= count($customerOrders) === 1 ? "Order" : "Orders" ?>
                    </span>
                </div>

                <?php if (empty($customerOrders)): ?>
                    <div class="customer-no-orders">
                        <i class="fa-solid fa-box-open"></i>
                        <h3>No Orders Found</h3>
                        <p>This customer has not placed any orders yet.</p>
                    </div>
                <?php else: ?>
                    <div class="customer-orders-wrapper">
                        <table class="customer-orders-table">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customerOrders as $order): ?>
                                    <?php $statusClass = getCustomerStatusClass($order["order_status"]); ?>
                                    <tr>
                                        <td>
                                            <span class="customer-order-id">
                                                #<?= (int) $order["id"] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="customer-order-date">
                                                <?= date("d M Y, h:i A", strtotime($order["created_at"])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="customer-order-status status-<?= htmlspecialchars($statusClass) ?>">
                                                <?= htmlspecialchars($order["order_status"]) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="customer-order-amount">
                                                ₹<?= number_format($order["total_amount"], 2) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="../orders/order_details.php?id=<?= (int) $order["id"] ?>" class="view-order-btn">
                                                <i class="fa-solid fa-eye"></i>
                                                View Order
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer>
        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>
        </div>
    </footer>

<script src="../../assets/js/common.js" defer></script>
</body>

</html>