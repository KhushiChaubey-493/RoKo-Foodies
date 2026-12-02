<?php

session_start();

require_once "backend/database.php";

/*  Authentication */
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

/*  POST only */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php");
    exit;
}

/*  CSRF validation */
$submittedToken = (string) ($_POST["csrf_token"] ?? "");
$sessionToken = (string) ($_SESSION["csrf_token"] ?? "");

if ($sessionToken === "" || $submittedToken === "" || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit("Invalid request. Please return to checkout and try again.");
}

$userId = (int) $_SESSION["user_id"];
$address = trim((string) ($_POST["address"] ?? ""));
$phone = trim((string) ($_POST["phone"] ?? ""));

/*  Input validation */
if ($address === "") {
    exit("Delivery address is required.");
}

if (mb_strlen($address) > 500) {
    exit("Delivery address must not exceed 500 characters.");
}

$phone = preg_replace("/[\s-]+/", "", $phone);
if (!preg_match("/^(?:\+91)?[6-9][0-9]{9}$/", $phone)) {
    exit("Please enter a valid Indian mobile number.");
}

$conn->begin_transaction();

try {
    /*  Lock this user's cart so concurrent submissions cannot reuse it. */
    $cartStmt = $conn->prepare("
        SELECT id
        FROM cart
        WHERE user_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    if (!$cartStmt) {
        throw new Exception("Cart query failed.");
    }
    $cartStmt->bind_param("i", $userId);
    $cartStmt->execute();
    $cartResult = $cartStmt->get_result();

    if ($cartResult->num_rows === 0) {
        $cartStmt->close();
        throw new Exception("Your cart is empty.");
    }

    $cartId = (int) $cartResult->fetch_assoc()["id"];
    $cartStmt->close();

    /*  Read and lock cart items; validate current dish state and prices. */
    $itemStmt = $conn->prepare("
        SELECT ci.dish_id, ci.quantity, d.price, d.is_available
        FROM cart_items ci
        INNER JOIN dishes d ON ci.dish_id = d.id
        WHERE ci.cart_id = ?
        FOR UPDATE
    ");
    if (!$itemStmt) {
        throw new Exception("Cart items query failed.");
    }
    $itemStmt->bind_param("i", $cartId);
    $itemStmt->execute();
    $itemResult = $itemStmt->get_result();

    $cartItems = [];
    $cartTotal = 0.0;

    while ($item = $itemResult->fetch_assoc()) {
        $dishId = (int) $item["dish_id"];
        $quantity = (int) $item["quantity"];
        $price = (float) $item["price"];
        $isAvailable = (int) $item["is_available"];

        if ($quantity < 1 || $quantity > 99) {
            throw new Exception("Invalid cart quantity.");
        }
        if ($isAvailable !== 1) {
            throw new Exception("One or more items in your cart are currently unavailable. Please return to your cart.");
        }
        if ($price < 0) {
            throw new Exception("Invalid dish price.");
        }

        $itemTotal = $price * $quantity;
        $cartTotal += $itemTotal;
        $cartItems[] = [
            "dish_id" => $dishId,
            "quantity" => $quantity,
            "price" => $price
        ];
    }
    $itemStmt->close();

    if (empty($cartItems)) {
        throw new Exception("Your cart is empty.");
    }

    /* Create order */
    $orderStatus = "Pending";
    $orderStmt = $conn->prepare("
        INSERT INTO orders
            (user_id, total_amount, order_status, delivery_address, phone)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$orderStmt) {
        throw new Exception("Order creation failed.");
    }
    $orderStmt->bind_param("idsss", $userId, $cartTotal, $orderStatus, $address, $phone);
    if (!$orderStmt->execute()) {
        $orderStmt->close();
        throw new Exception("Order could not be created.");
    }
    $orderId = (int) $conn->insert_id;
    $orderStmt->close();

    /* Store order line items using the server-side prices. */
    $orderItemStmt = $conn->prepare("
        INSERT INTO order_items (order_id, dish_id, quantity, price)
        VALUES (?, ?, ?, ?)
    ");
    if (!$orderItemStmt) {
        throw new Exception("Order item preparation failed.");
    }

    foreach ($cartItems as $item) {
        $dishId = $item["dish_id"];
        $quantity = $item["quantity"];
        $price = $item["price"];
        $orderItemStmt->bind_param("iiid", $orderId, $dishId, $quantity, $price);
        if (!$orderItemStmt->execute()) {
            $orderItemStmt->close();
            throw new Exception("Order item could not be added.");
        }
    }
    $orderItemStmt->close();

    /*  Clear cart only after all order data is safely written. */
    $deleteStmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    if (!$deleteStmt) {
        throw new Exception("Cart cleanup failed.");
    }
    $deleteStmt->bind_param("i", $cartId);
    if (!$deleteStmt->execute()) {
        $deleteStmt->close();
        throw new Exception("Cart could not be cleared.");
    }
    $deleteStmt->close();

    $conn->commit();

    /*  One-time success reference + rotate token to prevent replay. */
    $_SESSION["last_order_id"] = $orderId;
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

    header("Location: order_success.php");
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    error_log("RoKo Foodies order placement failed: " . $e->getMessage());
    http_response_code(500);
    exit("Something went wrong while placing your order. Please try again.");
}
