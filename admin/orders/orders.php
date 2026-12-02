<?php
session_start();
require_once "../../backend/database.php";

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

$sql = "
    SELECT
        o.id,
        o.user_id,
        o.total_amount,
        o.order_status,
        o.delivery_address,
        o.phone,
        o.created_at,
        u.name AS customer_name,
        u.email AS customer_email
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.id
    ORDER BY o.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare orders query.");
}

$stmt->execute();
$result = $stmt->get_result();
$orders = [];

while ($order = $result->fetch_assoc()) {
    $orderId = (int)$order["id"];

    $itemSql = "
        SELECT
            oi.id,
            oi.dish_id,
            oi.quantity,
            oi.price,
            d.name AS dish_name,
            d.image
        FROM order_items oi
        INNER JOIN dishes d
            ON oi.dish_id = d.id
        WHERE oi.order_id = ?
        ORDER BY oi.id ASC
    ";

    $itemStmt = $conn->prepare($itemSql);

    if (!$itemStmt) {
        die("Failed to prepare order items query.");
    }

    $itemStmt->bind_param("i", $orderId);
    $itemStmt->execute();
    $itemResult = $itemStmt->get_result();
    $order["items"] = [];

    while ($item = $itemResult->fetch_assoc()) {
        $item["quantity"] = (int)$item["quantity"];
        $item["price"] = (float)$item["price"];
        $item["item_total"] = $item["quantity"] * $item["price"];
        $order["items"][] = $item;
    }

    $itemStmt->close();
    $orders[] = $order;
}

$stmt->close();

function getStatusClass($status)
{
    return strtolower(
        str_replace(
            " ",
            "-",
            trim($status)
        )
    );
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/admin_orders.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">

</head>

<body>

    <header>
        <a href="../index.php" class="logo">
            <img src="../../assets/images/logo.png" alt="Logo of RoKo Foodies">
            <h2>RoKo Foodies Admin</h2>
        </a>


        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
            <ul>
                <li>
                    <a href="../index.php">Dashboard</a>
                </li>
                <li>
                    <a href="orders.php" class="active">Orders</a>
                </li>
                <li>
                    <a href="../customers/customers.php">Customers</a>
                </li>
                <li>
                    <a href="../dishes/dishes.php">Dishes</a>
                </li>
                <li>
                    <a href="categories/categories.php">Categories</a>
                </li>
                <li>
                    <a href="../../index.php">View Website</a>
                </li>
                <li>
                    <a href="../../logout.php" class="colored-btn">Logout</a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="admin-page-header">
            <div>
                <h1>Manage Orders</h1>
                <p>View and manage customer orders.</p>
            </div>

            <div class="order-count">
                <i class="fa-solid fa-receipt"></i>
                <span>
                    <?= count($orders) ?>
                    <?= count($orders) === 1 ? "Order" : "Orders" ?>
                </span>
            </div>
        </div>

        <?php if (empty($orders)): ?>

            <section class="empty-orders">
                <div class="empty-orders-icon">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <h2>No Orders Found</h2>
                <p>There are currently no customer orders.</p>
            </section>

        <?php else: ?>

            <section class="orders-list">

                <?php foreach ($orders as $order): ?>

                    <article class="admin-order-card">

                        <div class="admin-order-header">
                            <div class="order-heading">
                                <h2>
                                    <i class="fa-solid fa-receipt"></i>
                                    Order #<?= (int)$order["id"] ?>
                                </h2>
                                <p>
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= date("d M Y, h:i A", strtotime($order["created_at"])) ?>
                                </p>
                            </div>

                            <div class="order-status <?= htmlspecialchars(getStatusClass($order["order_status"])) ?>">
                                <?= htmlspecialchars($order["order_status"]) ?>
                            </div>
                        </div>

                        <div class="customer-details">
                            <div>
                                <span>
                                    <i class="fa-solid fa-user"></i>
                                    Customer
                                </span>
                                <strong>
                                    <?= htmlspecialchars($order["customer_name"]) ?>
                                </strong>
                            </div>

                            <div>
                                <span>
                                    <i class="fa-solid fa-envelope"></i>
                                    Email
                                </span>
                                <strong>
                                    <?= htmlspecialchars($order["customer_email"]) ?>
                                </strong>
                            </div>

                            <div>
                                <span>
                                    <i class="fa-solid fa-phone"></i>
                                    Phone
                                </span>
                                <strong>
                                    <?= htmlspecialchars($order["phone"]) ?>
                                </strong>
                            </div>
                        </div>

                        <div class="admin-order-items">
                            <h3>
                                <i class="fa-solid fa-basket-shopping"></i>
                                Order Items
                            </h3>

                            <?php foreach ($order["items"] as $item): ?>

                                <div class="admin-order-item">
                                    <div class="admin-item-info">
                                        <img
                                            src="../../<?= htmlspecialchars($item["image"]) ?>"
                                            alt="<?= htmlspecialchars($item["dish_name"]) ?>">

                                        <div>
                                            <h4><?= htmlspecialchars($item["dish_name"]) ?></h4>
                                            <p>
                                                Qty:
                                                <?= (int)$item["quantity"] ?>
                                                ×
                                                &#8377;<?= number_format((float)$item["price"], 2) ?>
                                            </p>
                                        </div>
                                    </div>

                                    <strong>
                                        &#8377;<?= number_format((float)$item["item_total"], 2) ?>
                                    </strong>
                                </div>

                            <?php endforeach; ?>
                        </div>

                        <div class="admin-delivery-details">
                            <div class="delivery-info">
                                <h3>
                                    <i class="fa-solid fa-location-dot"></i>
                                    Delivery Address
                                </h3>
                                <p>
                                    <?= nl2br(htmlspecialchars($order["delivery_address"])) ?>
                                </p>
                            </div>

                            <div class="order-total">
                                <span>Total Amount</span>
                                <strong>
                                    &#8377;<?= number_format((float)$order["total_amount"], 2) ?>
                                </strong>
                            </div>
                        </div>

                        <div class="order-actions">
                            <form action="update_order_status.php" method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?= (int)$order["id"] ?>">

                                <label for="status-<?= (int)$order["id"] ?>">
                                    Update Status
                                </label>

                                <select
                                    id="status-<?= (int)$order["id"] ?>"
                                    name="order_status"
                                    required>

                                    <option
                                        value="Pending"
                                        <?= $order["order_status"] === "Pending" ? "selected" : "" ?>>
                                        Pending
                                    </option>

                                    <option
                                        value="Confirmed"
                                        <?= $order["order_status"] === "Confirmed" ? "selected" : "" ?>>
                                        Confirmed
                                    </option>

                                    <option
                                        value="Preparing"
                                        <?= $order["order_status"] === "Preparing" ? "selected" : "" ?>>
                                        Preparing
                                    </option>

                                    <option
                                        value="Out for Delivery"
                                        <?= $order["order_status"] === "Out for Delivery" ? "selected" : "" ?>>
                                        Out for Delivery
                                    </option>

                                    <option
                                        value="Delivered"
                                        <?= $order["order_status"] === "Delivered" ? "selected" : "" ?>>
                                        Delivered
                                    </option>

                                    <option
                                        value="Cancelled"
                                        <?= $order["order_status"] === "Cancelled" ? "selected" : "" ?>>
                                        Cancelled
                                    </option>
                                </select>

                                <button type="submit" class="colored-btn">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    Update Status
                                </button>
                            </form>
                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>
    </main>

    <footer>
        <div class="footer-container">

            <div class="footer-box">
                <h3>RoKo Foodies Admin</h3>
                <p>Manage customer orders and restaurant operations.</p>
            </div>

            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="../index.php">Dashboard</a>
                <a href="orders.php">Orders</a>
                <a href="../customers/customers.php">Customers</a>
                <a href="../dishes/dishes.php">Dishes</a>
                <a href="../../index.php">View Website</a>
            </div>

            <div class="footer-box">
                <h3>Customer Website</h3>
                <a href="../../menu.php">Menu</a>
                <a href="../../cart.php">Cart</a>
                <a href="../../orders.php">My Orders</a>
            </div>

            <div class="footer-box">
                <h3>Admin Account</h3>
                <p>
                    <i class="fa-solid fa-user-shield"></i>
                    <?= htmlspecialchars($_SESSION["user_name"] ?? "Admin") ?>
                </p>

                <?php if (isset($_SESSION["user_email"])): ?>
                    <p>
                        <i class="fa-solid fa-envelope"></i>
                        <?= htmlspecialchars($_SESSION["user_email"]) ?>
                    </p>
                <?php endif; ?>
            </div>

        </div>

        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>
        </div>
    </footer>


    <script src="../../assets/js/common.js" defer></script>
</body>

</html>