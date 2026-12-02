<?php

session_start();

require_once "backend/database.php";

// LOGIN CHECK
if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;
}


$userId = (int) $_SESSION["user_id"];

// GET USER ORDERS
$orderSql = "
    SELECT
        o.id AS order_id,
        o.total_amount,
        o.order_status,
        o.delivery_address,
        o.phone,
        o.created_at,

        oi.dish_id,
        oi.quantity,
        oi.price AS item_price,

        d.name AS dish_name,
        d.image AS dish_image

    FROM orders o

    LEFT JOIN order_items oi
        ON o.id = oi.order_id

    LEFT JOIN dishes d
        ON oi.dish_id = d.id

    WHERE o.user_id = ?

    ORDER BY o.created_at DESC
";


$orderStmt = $conn->prepare($orderSql);


if (!$orderStmt) {
    die("Order query failed.");
}


$orderStmt->bind_param(
    "i",
    $userId
);


$orderStmt->execute();


$orderResult = $orderStmt->get_result();

// ORGANIZE ORDERS
$orders = [];


while ($row = $orderResult->fetch_assoc()) {

    $orderId = (int) $row["order_id"];

    /* Create order if it doesn't exist */

    if (!isset($orders[$orderId])) {

        $orders[$orderId] = [

            "id" => $orderId,

            "total_amount" =>
            (float) $row["total_amount"],

            "order_status" =>
            $row["order_status"],

            "delivery_address" =>
            $row["delivery_address"],

            "phone" =>
            $row["phone"],

            "created_at" =>
            $row["created_at"],

            "items" => []

        ];
    }


    /* Add order item */

    if ($row["dish_id"] !== null) {

        $orders[$orderId]["items"][] = [

            "dish_id" =>
            (int) $row["dish_id"],

            "name" =>
            $row["dish_name"],

            "image" =>
            $row["dish_image"],

            "quantity" =>
            (int) $row["quantity"],

            "price" =>
            (float) $row["item_price"]

        ];
    }
}


$orderStmt->close();

?>


<!doctype html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders - RoKo Foodies</title>

    <link
        rel="stylesheet"
        href="assets/css/common.css">

    <link
        rel="stylesheet"
        href="assets/css/orders.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body>

    <!-- HEADER -->
    <header>

        <a
            href="index.php"
            class="logo">

            <img
                src="assets/images/logo.png"
                alt="Logo of the RoKo Foodies">

            <h2>RoKo Foodies</h2>

        </a>

        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">

            <ul>

                <li>
                    <a href="index.php">Home</a>
                </li>

                <li>
                    <a href="menu.php">Menu</a>
                </li>

                <li>
                    <a href="offer.php">Offer</a>
                </li>

                <li>
                    <a href="about.php">About Us</a>
                </li>

                <li>
                    <a href="contact.php">Contact Us</a>
                </li>

                <li>
                    <a href="cart.php">Cart</a>
                </li>

                <li>

                    <span class="welcome-user">

                        Welcome,
                        <?= htmlspecialchars(
                            $_SESSION["user_name"]
                        ) ?>

                    </span>

                </li>

                <li>

                    <a href="logout.php" class="colored-btn">Logout</a>

                </li>

            </ul>

        </nav>

    </header>

    <!-- MAIN -->
    <main>

        <h2>My Orders</h2>

        <?php if (empty($orders)): ?>


            <!-- EMPTY ORDERS -->

            <section class="empty-orders">

                <div class="empty-orders-icon">

                    <i class="fa-solid fa-box-open"></i>

                </div>

                <h3> No Orders Yet</h3>

                <p> You haven't placed any orders yet. Explore our menu and order something delicious! </p>

                <a
                    href="menu.php"
                    class="colored-btn">

                    <i class="fa-solid fa-utensils"></i>

                    Browse Menu

                </a>

            </section>


        <?php else: ?>


            <!-- ORDER LIST -->

            <section class="orders-container">

                <?php foreach ($orders as $order): ?>

                    <article class="order-card">

                        <!-- ORDER HEADER -->

                        <div class="order-card-header">

                            <div>

                                <h3>
                                    <i class="fa-solid fa-receipt"></i>
                                    Order #<?= $order["id"] ?>
                                </h3>

                                <p>

                                    <i class="fa-regular fa-calendar"></i>

                                    <?= date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $order["created_at"]
                                        )
                                    ) ?>

                                </p>

                            </div>


                            <span
                                class="order-status <?= strtolower(
                                                        htmlspecialchars(
                                                            $order["order_status"]
                                                        )
                                                    ) ?>">

                                <?= htmlspecialchars(
                                    $order["order_status"]
                                ) ?>

                            </span>

                        </div>

                        <!-- ORDER ITEMS -->

                        <div class="order-items">

                            <?php foreach ($order["items"] as $item): ?>

                                <div class="order-item">

                                    <div class="order-item-info">

                                        <?php if (!empty($item["image"])): ?>

                                            <img
                                                src="<?= htmlspecialchars(
                                                            $item["image"]
                                                        ) ?>"
                                                alt="<?= htmlspecialchars(
                                                            $item["name"]
                                                        ) ?>">

                                        <?php else: ?>

                                            <div class="item-placeholder">

                                                <i class="fa-solid fa-utensils"></i>

                                            </div>

                                        <?php endif; ?>

                                        <div>

                                            <h4>

                                                <?= htmlspecialchars(
                                                    $item["name"]
                                                ) ?>

                                            </h4>

                                            <p>
                                                Qty:
                                                <?= $item["quantity"] ?>

                                                ×

                                                &#8377;<?= number_format(
                                                            $item["price"],
                                                            2
                                                        ) ?>

                                            </p>

                                        </div>

                                    </div>

                                    <strong>

                                        &#8377;<?= number_format(
                                                    $item["price"] *
                                                        $item["quantity"],
                                                    2
                                                ) ?>

                                    </strong>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <!-- ORDER FOOTER -->

                        <div class="order-card-footer">

                            <div class="order-delivery">

                                <span>
                                    <i class="fa-solid fa-location-dot"></i>
                                    Delivery Address
                                </span>

                                <p>
                                    <?= nl2br(
                                        htmlspecialchars(
                                            $order["delivery_address"]
                                        )
                                    ) ?>
                                </p>

                            </div>

                            <div class="order-total">

                                <span>Total Amount</span>

                                <strong>

                                    &#8377;<?= number_format(
                                                $order["total_amount"],
                                                2
                                            ) ?>

                                </strong>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>

    </main>

    <!-- FOOTER -->
    <footer>

        <div class="footer-container">

            <div class="footer-box">

                <h3>RoKo Foodies</h3>

                <p>Delicious food delivered fast at your doorstep. </p>

            </div>

            <div class="footer-box">

                <h3>Quick Links</h3>

                <a href="index.php">Home</a>

                <a href="menu.php">Menu</a>

                <a href="offer.php">Offers</a>

                <a href="contact.php">Contact</a>

            </div>

            <div class="footer-box">

                <h3>Contact</h3>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    Varanasi, India
                </p>

                <p>
                    <i class="fa-solid fa-phone"></i>
                    +91 9598794204
                </p>

                <p>
                    <i class="fa-solid fa-envelope"></i>
                    support@rokofoodies.com
                </p>

            </div>

            <div class="footer-box">

                <h3>Follow Us</h3>

                <div class="social-icons">

                    <i class="fa-brands fa-facebook-f"></i>

                    <i class="fa-brands fa-instagram"></i>

                    <i class="fa-brands fa-x-twitter"></i>

                </div>

            </div>

        </div>

        <div class="footer-bottom">

            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>

        </div>

    </footer>

    <!-- JAVASCRIPT -->
    <script src="assets/js/common.js" defer></script>
</body>

</html>