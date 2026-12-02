<?php
session_start();

require_once "backend/database.php";

/* CSRF protection for order submission */
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["csrf_token"];

/* User must be logged in */
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$cartItems = [];
$cartTotal = 0;
$cartId = null;


/* Get user's cart */
$cartSql = "
    SELECT id
    FROM cart
    WHERE user_id = ?
    LIMIT 1
";

$cartStmt = $conn->prepare($cartSql);
$cartStmt->bind_param("i", $userId);
$cartStmt->execute();

$cartResult = $cartStmt->get_result();

if ($cartResult->num_rows > 0) {

    $cart = $cartResult->fetch_assoc();
    $cartId = (int) $cart["id"];

    /* Get cart items */
    $itemSql = "
        SELECT
            ci.id AS cart_item_id,
            ci.dish_id,
            ci.quantity,
            d.name,
            d.price,
            d.image
        FROM cart_items ci
        INNER JOIN dishes d
            ON ci.dish_id = d.id
        WHERE ci.cart_id = ?
    ";

    $itemStmt = $conn->prepare($itemSql);
    $itemStmt->bind_param("i", $cartId);
    $itemStmt->execute();

    $itemResult = $itemStmt->get_result();

    while ($row = $itemResult->fetch_assoc()) {

        $row["item_total"] =
            (float) $row["price"] * (int) $row["quantity"];

        $cartTotal += $row["item_total"];

        $cartItems[] = $row;
    }

    $itemStmt->close();
}

$cartStmt->close();


/* If cart is empty, go back to cart */
if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout - RoKo Foodies</title>

    <link rel="stylesheet" href="assets/css/common.css">
    <link rel="stylesheet" href="assets/css/checkout.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body>

    <!-- HEADER -->

    <header>

        <a href="index.php" class="logo">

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
                        <?= htmlspecialchars($_SESSION["user_name"]) ?>
                    </span>
                </li>

                <li>
                    <a href="logout.php" class="colored-btn">
                        Logout
                    </a>
                </li>

            </ul>

        </nav>

    </header>


    <!-- MAIN -->

    <main>

        <h2>Checkout</h2>


        <div class="checkout-container">


            <!-- DELIVERY DETAILS -->

            <section class="delivery-section">

                <h3>
                    <i class="fa-solid fa-location-dot"></i>
                    Delivery Details
                </h3>


                <form action="place_order.php" method="POST">

                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

                    <div class="form-group">

                        <label for="address">
                            Delivery Address
                        </label>

                        <textarea
                            id="address"
                            name="address"
                            rows="5"
                            placeholder="Enter your complete delivery address"
                            required></textarea>

                    </div>


                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                        </label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            required>

                    </div>


                    <button
                        type="submit"
                        class="colored-btn">
                        Place Order
                    </button>

                </form>

            </section>


            <!-- ORDER SUMMARY -->

            <section class="order-summary">

                <h3>
                    <i class="fa-solid fa-receipt"></i>
                    Order Summary
                </h3>


                <?php foreach ($cartItems as $item): ?>

                    <div class="checkout-item">

                        <div class="checkout-item-info">

                            <img
                                src="<?= htmlspecialchars($item["image"]) ?>"
                                alt="<?= htmlspecialchars($item["name"]) ?>">

                            <div>

                                <h4>
                                    <?= htmlspecialchars($item["name"]) ?>
                                </h4>

                                <p>
                                    Qty:
                                    <?= (int) $item["quantity"] ?>
                                </p>

                            </div>

                        </div>


                        <strong>
                            &#8377;<?= number_format(
                                        (float) $item["item_total"],
                                        2
                                    ) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>


                <div class="checkout-total">

                    <span>
                        Total Amount
                    </span>

                    <strong>
                        &#8377;<?= number_format(
                                    $cartTotal,
                                    2
                                ) ?>
                    </strong>

                </div>

            </section>

        </div>

    </main>


    <!-- FOOTER -->

    <footer>

        <div class="footer-container">

            <div class="footer-box">

                <h3>RoKo Foodies</h3>

                <p>
                    Delicious food delivered fast at your doorstep.
                </p>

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

            <p>
                © 2026 RoKo Foodies. All Rights Reserved.
            </p>

        </div>

    </footer>


<script src="assets/js/common.js" defer></script>
</body>

</html>