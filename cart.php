<?php
session_start();

require_once "backend/database.php";

/* =========================================================
   CSRF protection
   ========================================================= */
if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

function verifyCsrfToken(): void
{
  $sessionToken = $_SESSION["csrf_token"] ?? "";
  $postedToken = $_POST["csrf_token"] ?? "";

  if (
    !is_string($sessionToken) ||
    !is_string($postedToken) ||
    $sessionToken === "" ||
    !hash_equals($sessionToken, $postedToken)
  ) {
    http_response_code(403);
    exit("Invalid request.");
  }
}

function requireLogin(): int
{
  if (!isset($_SESSION["user_id"]) || !is_numeric($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
  }

  return (int) $_SESSION["user_id"];
}

/* =========================================================
   ADD DISH TO CART
   ========================================================= */
if (
  $_SERVER["REQUEST_METHOD"] === "POST" &&
  isset($_POST["action"]) &&
  $_POST["action"] === "add" &&
  isset($_POST["dish_id"])
) {

  $userId = requireLogin();
  verifyCsrfToken();

  $dishId = filter_var($_POST["dish_id"], FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
  ]);

  if ($dishId === false) {
    http_response_code(400);
    exit("Invalid dish.");
  }

  /* Verify that the dish exists and is currently available. */
  $dishCheckSql = "
    SELECT id
    FROM dishes
    WHERE id = ?
      AND is_available = 1
    LIMIT 1
  ";

  $dishCheckStmt = $conn->prepare($dishCheckSql);

  if (!$dishCheckStmt) {
    http_response_code(500);
    exit("Unable to process your request.");
  }

  $dishCheckStmt->bind_param("i", $dishId);
  $dishCheckStmt->execute();
  $dishCheckResult = $dishCheckStmt->get_result();

  if ($dishCheckResult->num_rows === 0) {
    $dishCheckStmt->close();
    http_response_code(409);
    exit("This dish is currently unavailable.");
  }

  $dishCheckStmt->close();

  /* Check whether user already has a cart. */
  $cartSql = "
    SELECT id
    FROM cart
    WHERE user_id = ?
    LIMIT 1
  ";

  $cartStmt = $conn->prepare($cartSql);

  if (!$cartStmt) {
    http_response_code(500);
    exit("Unable to process your request.");
  }

  $cartStmt->bind_param("i", $userId);
  $cartStmt->execute();
  $cartResult = $cartStmt->get_result();

  if ($cartResult->num_rows > 0) {
    $cart = $cartResult->fetch_assoc();
    $cartId = (int) $cart["id"];
  } else {

    /* Create new cart for user. */
    $createCartSql = "
      INSERT INTO cart (user_id)
      VALUES (?)
    ";

    $createCartStmt = $conn->prepare($createCartSql);

    if (!$createCartStmt) {
      $cartStmt->close();
      http_response_code(500);
      exit("Unable to process your request.");
    }

    $createCartStmt->bind_param("i", $userId);

    if (!$createCartStmt->execute()) {
      $createCartStmt->close();
      $cartStmt->close();
      http_response_code(500);
      exit("Unable to create your cart.");
    }

    $cartId = (int) $conn->insert_id;
    $createCartStmt->close();
  }

  $cartStmt->close();

  /* Check whether dish already exists in this user's cart. */
  $itemSql = "
    SELECT id, quantity
    FROM cart_items
    WHERE cart_id = ?
      AND dish_id = ?
    LIMIT 1
  ";

  $itemStmt = $conn->prepare($itemSql);

  if (!$itemStmt) {
    http_response_code(500);
    exit("Unable to process your request.");
  }

  $itemStmt->bind_param("ii", $cartId, $dishId);
  $itemStmt->execute();
  $itemResult = $itemStmt->get_result();

  if ($itemResult->num_rows > 0) {

    /* Already exists → increase quantity, maximum 99. */
    $item = $itemResult->fetch_assoc();
    $currentQuantity = (int) $item["quantity"];
    $cartItemId = (int) $item["id"];

    if ($currentQuantity < 99) {
      $newQuantity = $currentQuantity + 1;

      $updateSql = "
        UPDATE cart_items
        SET quantity = ?
        WHERE id = ?
          AND cart_id = ?
      ";

      $updateStmt = $conn->prepare($updateSql);

      if (!$updateStmt) {
        $itemStmt->close();
        http_response_code(500);
        exit("Unable to update your cart.");
      }

      $updateStmt->bind_param("iii", $newQuantity, $cartItemId, $cartId);

      if (!$updateStmt->execute()) {
        $updateStmt->close();
        $itemStmt->close();
        http_response_code(500);
        exit("Unable to update your cart.");
      }

      $updateStmt->close();
    }
  } else {

    /* New dish → add item. */
    $insertSql = "
      INSERT INTO cart_items
        (cart_id, dish_id, quantity)
      VALUES (?, ?, 1)
    ";

    $insertStmt = $conn->prepare($insertSql);

    if (!$insertStmt) {
      $itemStmt->close();
      http_response_code(500);
      exit("Unable to add this dish to your cart.");
    }

    $insertStmt->bind_param("ii", $cartId, $dishId);

    if (!$insertStmt->execute()) {
      $insertStmt->close();
      $itemStmt->close();
      http_response_code(500);
      exit("Unable to add this dish to your cart.");
    }

    $insertStmt->close();
  }

  $itemStmt->close();

  header("Location: cart.php");
  exit;
}

/* =========================================================
   INCREASE
   ========================================================= */
if (
  $_SERVER["REQUEST_METHOD"] === "POST" &&
  isset($_POST["action"]) &&
  $_POST["action"] === "increase" &&
  isset($_POST["cart_item_id"])
) {

  $userId = requireLogin();
  verifyCsrfToken();

  $cartItemId = filter_var($_POST["cart_item_id"], FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
  ]);

  if ($cartItemId === false) {
    http_response_code(400);
    exit("Invalid cart item.");
  }

  $updateSql = "
    UPDATE cart_items ci
    INNER JOIN cart c
      ON ci.cart_id = c.id
    INNER JOIN dishes d
      ON ci.dish_id = d.id
    SET ci.quantity = ci.quantity + 1
    WHERE ci.id = ?
      AND c.user_id = ?
      AND ci.quantity < 99
      AND d.is_available = 1
  ";

  $updateStmt = $conn->prepare($updateSql);

  if (!$updateStmt) {
    http_response_code(500);
    exit("Unable to update your cart.");
  }

  $updateStmt->bind_param("ii", $cartItemId, $userId);

  if (!$updateStmt->execute()) {
    $updateStmt->close();
    http_response_code(500);
    exit("Unable to update your cart.");
  }

  $updateStmt->close();

  header("Location: cart.php");
  exit;
}

/* =========================================================
   DECREASE
   ========================================================= */
if (
  $_SERVER["REQUEST_METHOD"] === "POST" &&
  isset($_POST["action"]) &&
  $_POST["action"] === "decrease" &&
  isset($_POST["cart_item_id"])
) {

  $userId = requireLogin();
  verifyCsrfToken();

  $cartItemId = filter_var($_POST["cart_item_id"], FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
  ]);

  if ($cartItemId === false) {
    http_response_code(400);
    exit("Invalid cart item.");
  }

  $updateSql = "
    UPDATE cart_items ci
    INNER JOIN cart c
      ON ci.cart_id = c.id
    SET ci.quantity = ci.quantity - 1
    WHERE ci.id = ?
      AND c.user_id = ?
      AND ci.quantity > 1
  ";

  $updateStmt = $conn->prepare($updateSql);

  if (!$updateStmt) {
    http_response_code(500);
    exit("Unable to update your cart.");
  }

  $updateStmt->bind_param("ii", $cartItemId, $userId);

  if (!$updateStmt->execute()) {
    $updateStmt->close();
    http_response_code(500);
    exit("Unable to update your cart.");
  }

  $updateStmt->close();

  header("Location: cart.php");
  exit;
}

/* =========================================================
   REMOVE
   ========================================================= */
if (
  $_SERVER["REQUEST_METHOD"] === "POST" &&
  isset($_POST["action"]) &&
  $_POST["action"] === "remove" &&
  isset($_POST["cart_item_id"])
) {

  $userId = requireLogin();
  verifyCsrfToken();

  $cartItemId = filter_var($_POST["cart_item_id"], FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1]
  ]);

  if ($cartItemId === false) {
    http_response_code(400);
    exit("Invalid cart item.");
  }

  $deleteSql = "
    DELETE ci
    FROM cart_items ci
    INNER JOIN cart c
      ON ci.cart_id = c.id
    WHERE ci.id = ?
      AND c.user_id = ?
  ";

  $deleteStmt = $conn->prepare($deleteSql);

  if (!$deleteStmt) {
    http_response_code(500);
    exit("Unable to remove this item.");
  }

  $deleteStmt->bind_param("ii", $cartItemId, $userId);

  if (!$deleteStmt->execute()) {
    $deleteStmt->close();
    http_response_code(500);
    exit("Unable to remove this item.");
  }

  $deleteStmt->close();

  header("Location: cart.php");
  exit;
}

/* =========================================================
   LOAD CART
   ========================================================= */
$cartItems = [];
$cartTotal = 0;
$hasUnavailableItems = false;

if (isset($_SESSION["user_id"])) {

  $userId = requireLogin();

  /* Get user's cart. */
  $cartSql = "
    SELECT id
    FROM cart
    WHERE user_id = ?
    LIMIT 1
  ";

  $cartStmt = $conn->prepare($cartSql);

  if (!$cartStmt) {
    http_response_code(500);
    exit("Unable to load your cart.");
  }

  $cartStmt->bind_param("i", $userId);
  $cartStmt->execute();

  $cartResult = $cartStmt->get_result();

  if ($cartResult->num_rows > 0) {

    $cart = $cartResult->fetch_assoc();
    $cartId = (int) $cart["id"];

    /* Get cart items with current dish details. */
    $itemSql = "
      SELECT
        ci.id AS cart_item_id,
        ci.dish_id,
        ci.quantity,
        d.name,
        d.price,
        d.image,
        d.is_available
      FROM cart_items ci
      INNER JOIN dishes d
        ON ci.dish_id = d.id
      WHERE ci.cart_id = ?
      ORDER BY ci.id ASC
    ";

    $itemStmt = $conn->prepare($itemSql);

    if (!$itemStmt) {
      $cartStmt->close();
      http_response_code(500);
      exit("Unable to load your cart.");
    }

    $itemStmt->bind_param("i", $cartId);
    $itemStmt->execute();

    $itemResult = $itemStmt->get_result();

    while ($row = $itemResult->fetch_assoc()) {
      $row["quantity"] = max(1, min(99, (int) $row["quantity"]));
      $row["is_available"] = (int) $row["is_available"] === 1;
      $row["item_total"] = (float) $row["price"] * $row["quantity"];

      if (!$row["is_available"]) {
        $hasUnavailableItems = true;
      }

      $cartTotal += $row["item_total"];
      $cartItems[] = $row;
    }

    $itemStmt->close();
  }

  $cartStmt->close();
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>RoKo Foodies - Delicious Food, Delivered Fast</title>

  <link rel="stylesheet" href="assets/css/common.css" />
  <link rel="stylesheet" href="assets/css/cart.css" />

  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" />
<link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body>
  <!-- Header -->
  <header>
    <a href="index.php" class="logo">
      <img src="assets/images/logo.png" alt="Logo of the RoKo Foodies" />
      <h2>RoKo Foodies</h2>
    </a>
    
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="menu.php">Menu</a></li>
        <li><a href="offer.php">Offer</a></li>
        <li><a href="about.php">About Us</a></li>
        <li><a href="contact.php">Contact Us</a></li>
        <li><a href="cart.php">Cart</a></li>
        <?php if (isset($_SESSION["user_id"])): ?>
          <li>
            <span class="welcome-user">
              Welcome, <?= htmlspecialchars($_SESSION["user_name"] ?? "User", ENT_QUOTES, "UTF-8") ?>
            </span>
          </li>
          <li>
            <a href="logout.php" class="colored-btn">Logout</a>
          </li>
        <?php else: ?>
          <li>
            <a href="login.php" class="colored-btn">Login / Sign Up</a>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main>
    <h2>Your Cart</h2>

    <!-- Food Cart Section -->
    <section class="food-cart">
      <div class="cart-layout">
        <h5>Item</h5>
        <h5>Price</h5>
        <h5>Quantity</h5>
        <h5>Total</h5>
      </div>

      <?php if (!empty($cartItems)): ?>

        <?php foreach ($cartItems as $item): ?>

          <div class="cart-content">

            <div class="img-box">
              <img
                src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">

              <p>
                <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
              </p>
            </div>

            <div class="price-box">
              <p>
                &#8377;<?= number_format((float)$item['price'], 2) ?>
              </p>
            </div>

            <div class="quantity-box">

              <?php if ($item['is_available']): ?>

                <form action="cart.php" method="POST">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="decrease">
                  <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                  <button type="submit" aria-label="Decrease quantity">-</button>
                </form>

                <span>
                  <?= (int)$item['quantity'] ?>
                </span>

                <form action="cart.php" method="POST">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="increase">
                  <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                  <button type="submit" aria-label="Increase quantity">+</button>
                </form>

              <?php else: ?>

                <span class="cart-unavailable">Unavailable</span>

              <?php endif; ?>

            </div>

            <div class="total-box">

              <p>
                &#8377;<?= number_format((float)$item['item_total'], 2) ?>
              </p>

              <form action="cart.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                <button
                  type="submit"
                  class="delete-btn"
                  aria-label="Remove <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </form>

            </div>

          </div>

        <?php endforeach; ?>

      <?php else: ?>

        <div class="empty-cart">
          <i class="fa-solid fa-cart-shopping"></i>
          <h3>Your cart is empty</h3>
          <p>Add some delicious dishes from our menu.</p>
          <a href="menu.php" class="colored-btn">Browse Menu</a>
        </div>

      <?php endif; ?>

      <?php if (!empty($cartItems)): ?>

        <?php if ($hasUnavailableItems): ?>
          <div class="cart-notice" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            One or more items in your cart are currently unavailable. Remove them before proceeding to checkout.
          </div>
        <?php endif; ?>

        <div class="cart-summary">
          <h3>Cart Summary</h3>

          <div class="cart-total">
            <span>Total Amount</span>
            <strong>
              &#8377;<?= number_format($cartTotal, 2) ?>
            </strong>
          </div>

          <?php if ($hasUnavailableItems): ?>
            <p class="checkout-disabled-message">Remove unavailable items before proceeding to checkout.</p>
          <?php else: ?>
            <a href="checkout.php" class="colored-btn">
              Proceed to Checkout
            </a>
          <?php endif; ?>
        </div>

      <?php endif; ?>
    </section>
  </main>

  <!-- Footer -->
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
        <p><i class="fa-solid fa-location-dot"></i> Varanasi, India</p>
        <p><i class="fa-solid fa-phone"></i> +91 9598794204</p>
        <p><i class="fa-solid fa-envelope"></i> support@rokofoodies.com</p>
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

<script src="assets/js/common.js" defer></script>
</body>

</html>