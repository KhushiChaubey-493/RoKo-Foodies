<?php
session_start();
require_once "../../backend/database.php";

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$search = trim($_GET["search"] ?? "");

$customers = [];

$sql = "SELECT u.id, u.name, u.email, u.role, u.created_at,
COUNT(CASE WHEN o.order_status != 'Cancelled' THEN o.id END) AS total_orders,
COALESCE(SUM(CASE WHEN o.order_status != 'Cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
FROM users u
LEFT JOIN orders o ON u.id = o.user_id
WHERE u.role = 'user'";

if ($search !== "") {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
}

$sql .= " GROUP BY u.id, u.name, u.email, u.role, u.created_at ORDER BY u.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare customers query.");
}

if ($search !== "") {
    $searchValue = "%" . $search . "%";
    $stmt->bind_param("ss", $searchValue, $searchValue);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $row["total_orders"] = (int) $row["total_orders"];
    $row["total_spent"] = (float) $row["total_spent"];
    $customers[] = $row;
}

$stmt->close();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/admin_customers.css">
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
                <li>
                    <a href="../categories/categories.php">Categories</a>
                </li>
                <li><a href="../../index.php">View Website</a></li>
                <li><a href="../../logout.php" class="colored-btn">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="customers-main">
        <div class="customers-page-header">
            <div>
                <h1>Customers</h1>
                <p>View registered customers and their order activity.</p>
            </div>
            <div class="customer-count">
                <i class="fa-solid fa-users"></i>
                <span><?= count($customers) ?> <?= count($customers) === 1 ? "Customer" : "Customers" ?></span>
            </div>
        </div>

        <section class="customers-toolbar">
            <form action="customers.php" method="GET" class="customer-search-form">
                <div class="search-input-wrapper">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name or email">
                </div>
                <button type="submit" class="colored-btn">
                    <i class="fa-solid fa-search"></i>
                    Search
                </button>
                <?php if ($search !== ""): ?>
                    <a href="customers.php" class="clear-search">Clear</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="customers-section">
            <?php if (empty($customers)): ?>
                <div class="empty-customers">
                    <div class="empty-customers-icon">
                        <i class="fa-solid fa-users-slash"></i>
                    </div>
                    <h2>No Customers Found</h2>
                    <p>
                        <?php if ($search !== ""): ?>
                            No customers matched "<strong><?= htmlspecialchars($search) ?></strong>".
                        <?php else: ?>
                            There are currently no registered customers.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="customers-table-wrapper">
                    <table class="customers-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Registered</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td>
                                        <div class="customer-name">
                                            <div class="customer-avatar">
                                                <i class="fa-solid fa-user"></i>
                                            </div>
                                            <div>
                                                <a href="customer_details.php?id=<?= (int) $customer["id"] ?>" class="customer-details-link">
                                                    <strong><?= htmlspecialchars($customer["name"]) ?></strong>
                                                </a>
                                                <span>#<?= (int) $customer["id"] ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="customer-email">
                                            <i class="fa-solid fa-envelope"></i>
                                            <?= htmlspecialchars($customer["email"]) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="registered-date">
                                            <i class="fa-regular fa-calendar"></i>
                                            <?= date("d M Y", strtotime($customer["created_at"])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="orders-count"><?= (int) $customer["total_orders"] ?></span>
                                    </td>
                                    <td>
                                        <strong class="customer-spent">₹<?= number_format((float) $customer["total_spent"], 2) ?></strong>
                                    </td>
                                    <td>
                                        <span class="role-badge"><?= htmlspecialchars(ucfirst($customer["role"])) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>
        </div>
    </footer>

<script src="../../assets/js/common.js" defer></script>
</body>

</html>