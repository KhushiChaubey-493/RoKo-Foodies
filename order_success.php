<?php

session_start();

require_once "backend/database.php";

//  LOGIN CHECK
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// CHECK ORDER ID
if (!isset($_SESSION["last_order_id"])) {
    header("Location: index.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$orderId = (int) $_SESSION["last_order_id"];

//  GET ORDER DETAILS
$orderSql = "
    SELECT
        id,
        total_amount,
        order_status,
        delivery_address,
        phone,
        created_at
    FROM orders
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
";

$orderStmt = $conn->prepare($orderSql);

if (!$orderStmt) {
    die("Order query failed.");
}

$orderStmt->bind_param(
    "ii",
    $orderId,
    $userId
);

$orderStmt->execute();

$orderResult = $orderStmt->get_result();

if ($orderResult->num_rows === 0) {

    $orderStmt->close();

    unset($_SESSION["last_order_id"]);

    header("Location: index.php");
    exit;
}

$order = $orderResult->fetch_assoc();

$orderStmt->close();

//  REMOVE ORDER ID FROM SESSION
unset($_SESSION["last_order_id"]);

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Successful - RoKo Foodies</title>

    <link
        rel="stylesheet"
        href="assets/css/common.css">

    <link
        rel="stylesheet"
        href="assets/css/order_success.css">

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

                    <a
                        href="logout.php"
                        class="colored-btn">
                        Logout
                    </a>

                </li>

            </ul>

        </nav>

    </header>



    <!-- MAIN -->

    <main>

        <section class="success-container">

            <!-- SUCCESS ICON -->

            <div class="success-icon">
                <i class="fa-solid fa-check"></i>
            </div>

            <!-- MESSAGE -->

            <h1> Order Placed Successfully!</h1>

            <p class="success-message">

                Thank you for ordering from
                <strong>RoKo Foodies</strong>.

                Your delicious food is on its way!

            </p>

            <!-- ORDER DETAILS -->

            <div class="order-details">

                <div class="detail-row">

                    <span>Order ID</span>

                    <strong>
                        #<?= $order["id"] ?>
                    </strong>

                </div>

                <div class="detail-row">

                    <span>Total Amount</span>

                    <strong class="amount">

                        &#8377;<?= number_format(
                                    (float) $order["total_amount"],
                                    2
                                ) ?>

                    </strong>

                </div>

                <div class="detail-row">

                    <span>Order Status</span>

                    <strong class="status">

                        <?= htmlspecialchars(
                            $order["order_status"]
                        ) ?>

                    </strong>

                </div>

                <div class="detail-row">

                    <span>Phone</span>

                    <strong>

                        <?= htmlspecialchars(
                            $order["phone"]
                        ) ?>

                    </strong>

                </div>

                <div class="delivery-address">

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

            </div>

            <!-- BUTTONS -->
            <div class="success-actions">


                <a
                    href="menu.php"
                    class="colored-btn">

                    <i class="fa-solid fa-utensils"></i>
                    Continue Shopping
                </a>

                <a
                    href="orders.php"
                    class="secondary-btn">

                    <i class="fa-solid fa-box"></i>
                    My Orders
                </a>

            </div>

        </section>

    </main>

    <!-- FOOTER -->

    <footer>

        <div class="footer-container">

            <div class="footer-box">

                <h3>RoKo Foodies</h3>

                <p>Delicious food delivered fast at your doorstep.</p>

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