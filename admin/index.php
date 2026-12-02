<?php

session_start();

require_once "../backend/database.php";


//    ADMIN LOGIN CHECK

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

//    DASHBOARD STATISTICS
$totalOrders = 0;
$pendingOrders = 0;
$totalUsers = 0;
$totalRevenue = 0;


//    TOTAL ORDERS
$sql = "SELECT COUNT(*) AS total FROM orders";

$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $totalOrders = (int) $row["total"];
}

//    PENDING ORDERS
$sql = " SELECT COUNT(*) AS total FROM orders WHERE order_status = 'Pending' ";

$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $pendingOrders = (int) $row["total"];
}

//    TOTAL CUSTOMERS
$sql = " SELECT COUNT(*) AS total FROM users WHERE role = 'user' ";

$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $totalUsers = (int) $row["total"];
}

//    TOTAL REVENUE
$sql = " SELECT COALESCE(SUM(total_amount), 0) AS revenue FROM orders WHERE order_status != 'Cancelled' ";

$result = $conn->query($sql);

if ($result) {
    $row = $result->fetch_assoc();
    $totalRevenue = (float) $row["revenue"];
}

//    RECENT ORDERS
$recentOrders = [];

$sql = "
    SELECT
        o.id,
        o.total_amount,
        o.order_status,
        o.created_at,
        u.name AS customer_name
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 5";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentOrders[] = $row;
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RoKo Foodies</title>

    <link rel="stylesheet" href="../assets/css/common.css">

    <link rel="stylesheet" href="../assets/css/admin.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/responsive.css">

</head>

<body>
    <!-- ADMIN HEADER -->
    <header>
        <a href="index.php" class="logo">
            <img src="../assets/images/logo.png" alt="RoKo Foodies Logo">
            <h2>RoKo Foodies Admin</h2>
        </a>
        
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
            <ul>
                <li>
                    <a href="index.php">Dashboard</a>
                </li>
                <li>
                    <a href="orders/orders.php">Orders</a>
                </li>
                <li>
                    <a href="customers/customers.php">Customers</a>
                </li>
                <li>
                    <a href="dishes/dishes.php">Dishes</a>
                </li>
                <li>
                    <a href="categories/categories.php">Categories</a>
                </li>
                <li>
                    <a href="../index.php">View Website</a>
                </li>
                <li>
                    <a href="../logout.php" class="colored-btn">Logout</a>
                </li>
            </ul>
        </nav>
    </header>

    <!-- MAIN -->
    <main>
        <div class="admin-container">
            <!-- PAGE HEADING -->
            <div class="admin-heading">
                <h1>Admin Dashboard</h1>
                <p>Welcome to the RoKo Foodies administration panel</p>
            </div>

            <!-- STATISTICS -->
            <section class="dashboard-stats">
                <!-- TOTAL ORDERS -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $totalOrders ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>

                <!-- PENDING ORDERS -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pendingOrders ?></h3>
                        <p>Pending Orders</p>
                    </div>
                </div>

                <!-- CUSTOMERS -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $totalUsers ?></h3>
                        <p>Customers</p>
                    </div>
                </div>

                <!-- REVENUE -->
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>

                    <div class="stat-info">
                        <h3>
                            &#8377;<?= number_format(
                                        $totalRevenue,
                                        2
                                    ) ?>
                        </h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </section>

            <!-- QUICK ACTIONS -->
            <section class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-grid">

                    <!-- MANAGE ORDERS -->
                    <a href="orders/orders.php" class="action-card">
                        <i class="fa-solid fa-box-open"></i>
                        <div>
                            <h3>Manage Orders</h3>
                            <p>View and update customer orders</p>
                        </div>
                    </a>

                    <!-- VIEW WEBSITE -->
                    <a href="../index.php" class="action-card">
                        <i class="fa-solid fa-globe"></i>
                        <div>
                            <h3>View Website</h3>
                            <p>Open the customer website</p>
                        </div>
                    </a>
                </div>
            </section>

            <!-- RECENT ORDERS -->
            <section class="recent-orders">
                <div class="section-header">
                    <h2>Recent Orders</h2>
                    <a href="orders.php" class="view-all">View All Orders</a>
                </div>

                <?php if (empty($recentOrders)): ?>

                    <div class="empty-orders">
                        <i class="fa-solid fa-box-open"></i>
                        <h3>No Orders Found</h3>
                        <p>There are currently no customer orders</p>
                    </div>

                <?php else: ?>

                    <div class="orders-table-wrapper">
                        <table class="orders-table">

                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <?php
                                    $statusClass = strtolower(
                                        str_replace(
                                            " ",
                                            "-",
                                            trim($order["order_status"])
                                        )
                                    ); ?>

                                    <tr>
                                        <td>
                                            <strong>
                                                #<?= (int) $order["id"] ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $order["customer_name"]
                                            ) ?>
                                        </td>
                                        <td>
                                            <?= date(
                                                "d M Y, h:i A",
                                                strtotime($order["created_at"])
                                            ) ?>
                                        </td>
                                        <td>
                                            <span
                                                class="status-badge status-<?= htmlspecialchars(
                                                                                $statusClass
                                                                            ) ?>">

                                                <?= htmlspecialchars(
                                                    $order["order_status"]
                                                ) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong>
                                                &#8377;<?= number_format(
                                                            (float) $order["total_amount"],
                                                            2
                                                        ) ?>
                                            </strong>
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

    <!-- FOOTER -->
    <footer>
        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved</p>
        </div>
    </footer>

<script src="../assets/js/common.js" defer></script>
</body>

</html>