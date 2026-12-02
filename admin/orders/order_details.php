<?php

session_start();
require_once "../../backend/database.php";

/* =========================================================
   ADMIN LOGIN CHECK
   ========================================================= */

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

/* =========================================================
   ORDER ID VALIDATION
   ========================================================= */

$orderId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if (!$orderId) {
    header("Location: orders.php");
    exit;
}

/* =========================================================
   ALLOWED ORDER STATUSES
   ========================================================= */

$allowedStatuses = [
    "Pending",
    "Confirmed",
    "Preparing",
    "Out for Delivery",
    "Delivered",
    "Cancelled"
];

/* =========================================================
   GET ORDER DETAILS
   ========================================================= */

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
    WHERE o.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    exit("Failed to prepare order query.");
}

$stmt->bind_param("i", $orderId);

if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    exit("Failed to retrieve order.");
}

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    header("Location: orders.php");
    exit;
}

$order = $result->fetch_assoc();
$stmt->close();

/* =========================================================
   NORMALIZE ORDER DATA
   ========================================================= */

$order["id"] = (int) $order["id"];
$order["user_id"] = (int) $order["user_id"];
$order["total_amount"] = (float) $order["total_amount"];

$order["order_status"] = trim(
    (string) ($order["order_status"] ?? "")
);

$order["created_at"] = trim(
    (string) ($order["created_at"] ?? "")
);

/* =========================================================
   NORMALIZE STATUS
   ========================================================= */

if (!in_array($order["order_status"], $allowedStatuses, true)) {
    $order["order_status"] = "Pending";
}

/* =========================================================
   GET ORDER ITEMS
   ========================================================= */

/*
   LEFT JOIN is intentional.

   If a dish is deleted later, its historical order item
   should still appear on the order details page.
*/

$orderItems = [];

$itemSql = "
    SELECT
        oi.id,
        oi.dish_id,
        oi.quantity,
        oi.price,
        d.name AS dish_name,
        d.image
    FROM order_items oi
    LEFT JOIN dishes d
        ON oi.dish_id = d.id
    WHERE oi.order_id = ?
    ORDER BY oi.id ASC
";

$itemStmt = $conn->prepare($itemSql);

if (!$itemStmt) {
    http_response_code(500);
    exit("Failed to prepare order items query.");
}

$itemStmt->bind_param("i", $orderId);

if (!$itemStmt->execute()) {
    $itemStmt->close();
    http_response_code(500);
    exit("Failed to retrieve order items.");
}

$itemResult = $itemStmt->get_result();

if ($itemResult) {
    while ($item = $itemResult->fetch_assoc()) {
        $item["id"] = (int) $item["id"];
        $item["dish_id"] = (int) $item["dish_id"];

        $item["quantity"] = max(
            0,
            (int) $item["quantity"]
        );

        $item["price"] = max(
            0,
            (float) $item["price"]
        );

        /*
           If the dish was deleted from the dishes table,
           keep the order item visible.
        */

        $item["dish_name"] = trim(
            (string) ($item["dish_name"] ?? "")
        );

        if ($item["dish_name"] === "") {
            $item["dish_name"] = "Deleted Dish";
        }

        $item["image"] = trim(
            (string) ($item["image"] ?? "")
        );

        $item["item_total"] =
            $item["quantity"] * $item["price"];

        $orderItems[] = $item;
    }
}

$itemStmt->close();

/* =========================================================
   CALCULATE ITEMS TOTAL
   ========================================================= */

$itemsTotal = 0.00;

foreach ($orderItems as $item) {
    $itemsTotal += $item["item_total"];
}

/* =========================================================
   STATUS CSS CLASS
   ========================================================= */

function getOrderStatusClass(string $status): string
{
    $statusClasses = [
        "Pending" => "pending",
        "Confirmed" => "confirmed",
        "Preparing" => "preparing",
        "Out for Delivery" => "out-for-delivery",
        "Delivered" => "delivered",
        "Cancelled" => "cancelled"
    ];

    return $statusClasses[$status] ?? "pending";
}

$statusClass = getOrderStatusClass(
    $order["order_status"]
);

/* =========================================================
   SAFE DISPLAY VALUES
   ========================================================= */

$customerName = htmlspecialchars(
    trim((string) ($order["customer_name"] ?? "")),
    ENT_QUOTES,
    "UTF-8"
);

$customerEmail = htmlspecialchars(
    trim((string) ($order["customer_email"] ?? "")),
    ENT_QUOTES,
    "UTF-8"
);

$deliveryAddress = htmlspecialchars(
    trim((string) ($order["delivery_address"] ?? "")),
    ENT_QUOTES,
    "UTF-8"
);

$phone = htmlspecialchars(
    trim((string) ($order["phone"] ?? "")),
    ENT_QUOTES,
    "UTF-8"
);

/* =========================================================
   ORDER DATE
   ========================================================= */

$orderDate = "Date unavailable";

if ($order["created_at"] !== "") {
    $timestamp = strtotime($order["created_at"]);

    if ($timestamp !== false) {
        $orderDate = date(
            "d M Y, h:i A",
            $timestamp
        );
    }
}

$orderDate = htmlspecialchars(
    $orderDate,
    ENT_QUOTES,
    "UTF-8"
);

/* =========================================================
   IMAGE URL HELPER
   ========================================================= */

function getOrderItemImageUrl(string $image): string
{
    $image = trim($image);

    if ($image === "") {
        return "";
    }

    /*
       Allow absolute HTTP/HTTPS URLs.
    */

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    /*
       Allow protocol-relative URLs.
    */

    if (str_starts_with($image, "//")) {
        return "https:" . $image;
    }

    /*
       Convert local image path to a path relative
       to the admin/orders folder.
    */

    return "../../" . ltrim(
        $image,
        "/"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">
    <meta
        name="description"
        content="Order details for RoKo Foodies Admin">
    <title>
        Order #<?= $order["id"] ?> - RoKo Foodies Admin
    </title>

    <!-- COMMON CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/common.css">

    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/admin.css">

    <!-- ORDER DETAILS CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/order_details.css">

    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/responsive.css">

</head>

<body>

    <!-- =====================================================
         ADMIN HEADER
         ===================================================== -->

    <header>
        <a
            href="../index.php"
            class="logo">
            <img
                src="../../assets/images/logo.png"
                alt="RoKo Foodies Logo">

            <h2>
                RoKo Foodies Admin
            </h2>
        </a>

        
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
            <ul>
                <li>
                    <a href="../index.php">
                        Dashboard
                    </a>
                </li>

                <li>
                    <a
                        href="orders.php"
                        class="active">
                        Orders
                    </a>
                </li>

                <li>
                    <a href="../customers/customers.php">
                        Customers
                    </a>
                </li>

                <li>
                    <a href="../dishes/dishes.php">
                        Dishes
                    </a>
                </li>

                <li>
                    <a href="../../index.php">
                        View Website
                    </a>
                </li>

                <li>
                    <a
                        href="../../logout.php"
                        class="colored-btn">
                        Logout
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <!-- =====================================================
         MAIN
         ===================================================== -->

    <main class="order-details-main">
        <div class="order-details-container">

            <!-- =================================================
                 BACK LINK
                 ================================================= -->

            <a
                href="orders.php"
                class="order-back-link">
                <i class="fa-solid fa-arrow-left"></i>

                <span>
                    Back to Orders
                </span>
            </a>

            <!-- =================================================
                 PAGE HEADER
                 ================================================= -->

            <div class="order-details-header">
                <div class="order-details-title">
                    <h1>
                        Order #<?= $order["id"] ?>
                    </h1>

                    <p>
                        Placed on <?= $orderDate ?>
                    </p>
                </div>

                <span
                    class="order-status order-status-badge status-<?= htmlspecialchars($statusClass, ENT_QUOTES, "UTF-8") ?>">
                    <?= htmlspecialchars(
                        $order["order_status"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </span>
            </div>

            <!-- =================================================
                 ORDER SUMMARY
                 ================================================= -->

            <section class="order-summary-grid">

                <!-- CUSTOMER -->

                <div class="order-summary-card">
                    <div class="order-summary-icon">
                        <i class="fa-solid fa-user"></i>
                    </div>

                    <div class="order-summary-info">
                        <span>
                            Customer
                        </span>

                        <strong>
                            <?= $customerName !== ""
                                ? $customerName
                                : "Unknown Customer"
                            ?>
                        </strong>
                    </div>
                </div>

                <!-- PHONE -->

                <div class="order-summary-card">
                    <div class="order-summary-icon">
                        <i class="fa-solid fa-phone"></i>
                    </div>

                    <div class="order-summary-info">
                        <span>
                            Phone
                        </span>

                        <strong>
                            <?= $phone !== ""
                                ? $phone
                                : "Not provided"
                            ?>
                        </strong>
                    </div>
                </div>

                <!-- ITEMS -->

                <div class="order-summary-card">
                    <div class="order-summary-icon">
                        <i class="fa-solid fa-box"></i>
                    </div>

                    <div class="order-summary-info">
                        <span>
                            Items
                        </span>

                        <strong>
                            <?= count($orderItems) ?>
                        </strong>
                    </div>
                </div>

                <!-- TOTAL -->

                <div class="order-summary-card">
                    <div class="order-summary-icon">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>

                    <div class="order-summary-info">
                        <span>
                            Order Total
                        </span>

                        <strong>
                            ₹<?= number_format(
                                    $order["total_amount"],
                                    2
                                ) ?>
                        </strong>
                    </div>
                </div>

            </section>

            <!-- =================================================
                 ORDERED ITEMS
                 ================================================= -->

            <section class="order-details-card">
                <div class="order-section-header">
                    <h2>
                        <i class="fa-solid fa-basket-shopping"></i>

                        <span>
                            Ordered Items
                        </span>
                    </h2>

                    <span>
                        <?= count($orderItems) ?>

                        <?= count($orderItems) === 1
                            ? "Item"
                            : "Items"
                        ?>
                    </span>
                </div>

                <?php if (empty($orderItems)): ?>

                    <div class="order-empty-items">
                        <i class="fa-solid fa-box-open"></i>

                        <h3>
                            No items found
                        </h3>

                        <p>
                            No order items are currently associated with this order.
                        </p>
                    </div>

                <?php else: ?>

                    <div class="order-items-list">

                        <?php foreach ($orderItems as $item): ?>

                            <div class="order-item">

                                <!-- ITEM IMAGE -->

                                <div class="order-item-image">

                                    <?php
                                    $imageUrl = getOrderItemImageUrl(
                                        $item["image"]
                                    );
                                    ?>

                                    <?php if ($imageUrl !== ""): ?>

                                        <img
                                            src="<?= htmlspecialchars(
                                                        $imageUrl,
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                            alt="<?= htmlspecialchars(
                                                        $item["dish_name"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                            loading="lazy"
                                            onerror="
                                                this.style.display='none';
                                                this.nextElementSibling.style.display='flex';
                                            ">

                                    <?php endif; ?>

                                    <div
                                        class="order-item-image-fallback"
                                        <?= $imageUrl !== ""
                                            ? 'style="display:none;"'
                                            : ""
                                        ?>>
                                        <i class="fa-solid fa-utensils"></i>
                                    </div>

                                </div>

                                <!-- ITEM INFORMATION -->

                                <div class="order-item-info">
                                    <h3 class="order-item-name">
                                        <?= htmlspecialchars(
                                            $item["dish_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </h3>

                                    <p class="order-item-quantity">
                                        Qty:

                                        <strong>
                                            <?= $item["quantity"] ?>
                                        </strong>

                                        ×

                                        ₹<?= number_format(
                                                $item["price"],
                                                2
                                            ) ?>
                                    </p>
                                </div>

                                <!-- ITEM TOTAL -->

                                <strong class="order-item-total">
                                    ₹<?= number_format(
                                            $item["item_total"],
                                            2
                                        ) ?>
                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <!-- ITEMS TOTAL -->

                <div class="order-items-total">
                    <span>
                        Items Total
                    </span>

                    <strong>
                        ₹<?= number_format(
                                $itemsTotal,
                                2
                            ) ?>
                    </strong>
                </div>

            </section>

            <!-- =================================================
                 CUSTOMER INFORMATION
                 ================================================= -->

            <section class="order-details-card">
                <div class="order-section-header">
                    <h2>
                        <i class="fa-solid fa-user"></i>

                        <span>
                            Customer Information
                        </span>
                    </h2>
                </div>

                <div class="customer-information-grid">

                    <!-- NAME -->

                    <div class="customer-information-item">
                        <i class="fa-solid fa-user"></i>

                        <span>
                            Name
                        </span>

                        <strong>
                            <?= $customerName !== ""
                                ? $customerName
                                : "Not available"
                            ?>
                        </strong>
                    </div>

                    <!-- EMAIL -->

                    <div class="customer-information-item">
                        <i class="fa-solid fa-envelope"></i>

                        <span>
                            Email
                        </span>

                        <strong>
                            <?= $customerEmail !== ""
                                ? $customerEmail
                                : "Not available"
                            ?>
                        </strong>
                    </div>

                    <!-- PHONE -->

                    <div class="customer-information-item">
                        <i class="fa-solid fa-phone"></i>

                        <span>
                            Phone
                        </span>

                        <strong>
                            <?= $phone !== ""
                                ? $phone
                                : "Not provided"
                            ?>
                        </strong>
                    </div>

                    <!-- CUSTOMER ID -->

                    <div class="customer-information-item">
                        <i class="fa-solid fa-id-card"></i>

                        <span>
                            Customer ID
                        </span>

                        <strong>
                            #<?= $order["user_id"] ?>
                        </strong>
                    </div>

                </div>
            </section>

            <!-- =================================================
                 DELIVERY ADDRESS
                 ================================================= -->

            <section class="order-details-card">
                <div class="order-section-header">
                    <h2>
                        <i class="fa-solid fa-location-dot"></i>

                        <span>
                            Delivery Address
                        </span>
                    </h2>
                </div>

                <div class="delivery-address">

                    <?php if ($deliveryAddress !== ""): ?>

                        <p>
                            <?= nl2br($deliveryAddress) ?>
                        </p>

                    <?php else: ?>

                        <p class="no-address">
                            <i class="fa-solid fa-location-dot"></i>
                            No delivery address available.
                        </p>

                    <?php endif; ?>

                </div>
            </section>

            <!-- =================================================
                 ORDER STATUS MANAGEMENT
                 ================================================= -->

            <section class="order-details-card">
                <div class="order-section-header">
                    <h2>
                        <i class="fa-solid fa-clock-rotate-left"></i>

                        <span>
                            Order Status
                        </span>
                    </h2>
                </div>

                <div class="order-status-content">

                    <!-- CURRENT STATUS -->

                    <div class="current-order-status">
                        <span>
                            Current Status
                        </span>

                        <strong
                            class="order-status order-status-badge status-<?= htmlspecialchars(
                                                                                $statusClass,
                                                                                ENT_QUOTES,
                                                                                "UTF-8"
                                                                            ) ?>">
                            <?= htmlspecialchars(
                                $order["order_status"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </strong>
                    </div>

                    <!-- STATUS FORM -->

                    <form
                        action="update_order_status.php"
                        method="POST"
                        class="order-status-form">
                        <input
                            type="hidden"
                            name="order_id"
                            value="<?= $order["id"] ?>">

                        <label for="order-status">
                            Change Status
                        </label>

                        <select
                            id="order-status"
                            name="order_status"
                            required>
                            <?php foreach ($allowedStatuses as $status): ?>

                                <option
                                    value="<?= htmlspecialchars(
                                                $status,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>"
                                    <?= $order["order_status"] === $status
                                        ? "selected"
                                        : ""
                                    ?>>
                                    <?= htmlspecialchars(
                                        $status,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>

                        <button
                            type="submit"
                            class="update-status-btn">
                            <i class="fa-solid fa-pen-to-square"></i>

                            <span>
                                Update Status
                            </span>
                        </button>
                    </form>

                </div>
            </section>

            <!-- =================================================
                 ORDER TOTAL
                 ================================================= -->

            <section class="order-total-card">
                <div class="order-total-content">
                    <div>
                        <span>
                            Order Total
                        </span>

                        <small>
                            Including all ordered items
                        </small>
                    </div>

                    <strong>
                        ₹<?= number_format(
                                $order["total_amount"],
                                2
                            ) ?>
                    </strong>
                </div>
            </section>

        </div>
    </main>

    <!-- =====================================================
         FOOTER
         ===================================================== -->

    <footer>
        <div class="footer-bottom">
            <p>
                © 2026 RoKo Foodies. All Rights Reserved.
            </p>
        </div>
    </footer>


<script src="../../assets/js/common.js" defer></script>
</body>

</html>