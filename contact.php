<?php
session_start();
require_once __DIR__ . "/backend/database.php";

if (empty($_SESSION["contact_csrf_token"])) {
    $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));
}

$success = "";
$error = "";
$name = "";
$email = "";
$phone = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $message = trim($_POST["msg"] ?? "");
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["contact_csrf_token"], $token)) {
        $error = "Your session expired. Please refresh the page and try again.";
    } elseif ($name === "" || mb_strlen($name) > 100) {
        $error = "Please enter your name (maximum 100 characters).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $error = "Please enter a valid email address.";
    } elseif ($phone === "" || !preg_match('/^[0-9+() .-]{7,20}$/', $phone)) {
        $error = "Please enter a valid phone number.";
    } elseif ($message === "" || mb_strlen($message) > 5000) {
        $error = "Please enter a message (maximum 5000 characters).";
    } else {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, phone, message) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            $error = "We could not process your message right now. Please try again later.";
        } else {
            $stmt->bind_param("ssss", $name, $email, $phone, $message);
            if ($stmt->execute()) {
                $success = "Thank you! Your message has been submitted successfully.";
                $name = $email = $phone = $message = "";
                $_SESSION["contact_csrf_token"] = bin2hex(random_bytes(32));
            } else {
                $error = "Message could not be submitted. Please try again.";
            }
            $stmt->close();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us | RoKo Foodies</title>
  <link rel="stylesheet" href="assets/css/common.css" />
  <link rel="stylesheet" href="assets/css/contact.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" />
  <style>
    .contact-alert{padding:12px 15px;margin:0 0 16px;border-radius:8px;font-size:14px}
    .contact-alert.success{background:#e8f7ee;color:#176b38;border:1px solid #a8dfba}
    .contact-alert.error{background:#fff0f0;color:#9b2020;border:1px solid #efb4b4}
    .form-section textarea{resize:vertical;min-height:110px}
  </style>
</head>
<body>
  <header>
    <a href="index.php" class="logo"><img src="assets/images/logo.png" alt="Logo of RoKo Foodies" /><h2>RoKo Foodies</h2></a>
    <nav><ul>
      <li><a href="index.php">Home</a></li><li><a href="menu.php">Menu</a></li><li><a href="offer.php">Offer</a></li><li><a href="about.php">About Us</a></li><li><a href="contact.php">Contact Us</a></li><li><a href="cart.php">Cart</a></li>
      <?php if (isset($_SESSION["user_id"])): ?>
        <li><span class="welcome-user">Welcome, <?= htmlspecialchars($_SESSION["user_name"], ENT_QUOTES, "UTF-8") ?></span></li>
        <li><a href="logout.php" class="colored-btn">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php" class="colored-btn">Login / Sign Up</a></li>
      <?php endif; ?>
    </ul></nav>
  </header>
  <main>
    <h2>CONTACT US</h2>
    <div class="container">
      <section class="our-info">
        <h3>We'd Love to Hear <br />From <span>You</span>!</h3>
        <p>Have a Question or Feedback? Fill out the form <br />and we'll get back to you as soon as possible.</p>
        <div class="contact-box">
          <div class="contact-item"><i class="fa-solid fa-phone"></i><div class="flex"><h5>Phone</h5><p>+919598794204</p></div></div>
          <div class="contact-item"><i class="fa-solid fa-envelope"></i><div class="flex"><h5>Email</h5><p>rokofoodie@gmail.com</p></div></div>
          <div class="contact-item"><i class="fa-solid fa-location-dot"></i><div class="flex"><h5>Address</h5><p>123 Foodie Street, Varanasi, India - 221007</p></div></div>
          <div class="contact-item"><i class="fa-solid fa-clock"></i><div class="flex"><h5>Working Hours</h5><p>Mon-Sun 01:00AM-11:00PM</p></div></div>
        </div>
        <div class="social-icons"><i class="fa-brands fa-facebook" style="color: blue"></i><i class="fa-brands fa-instagram" style="color: palevioletred"></i><i class="fa-brands fa-x-twitter" style="color: rgb(108, 213, 240)"></i><i class="fa-brands fa-youtube" style="color: red"></i></div>
      </section>
      <section class="form-section">
        <h4>Send Us a Message</h4>
        <?php if ($success !== ""): ?><div class="contact-alert success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
        <?php if ($error !== ""): ?><div class="contact-alert error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
        <form action="contact.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["contact_csrf_token"], ENT_QUOTES, "UTF-8") ?>" />
          <input type="text" name="name" placeholder="Your name" maxlength="100" value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>" required />
          <input type="email" name="email" placeholder="Your email" maxlength="150" value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>" required />
          <input type="tel" name="phone" placeholder="Your phone number" maxlength="20" value="<?= htmlspecialchars($phone, ENT_QUOTES, "UTF-8") ?>" required />
          <textarea name="msg" placeholder="Enter your message" rows="4" maxlength="5000" required><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></textarea>
          <button type="submit" class="colored-btn">Send Message</button>
        </form>
      </section>
      <section class="map"><img src="assets/images/map.jpg" alt="Map showing our location" /></section>
    </div>
  </main>
  <footer>
    <div class="footer-container">
      <div class="footer-box"><h3>RoKo Foodies</h3><p>Delicious food delivered fast at your doorstep.</p></div>
      <div class="footer-box"><h3>Quick Links</h3><a href="index.php">Home</a><a href="menu.php">Menu</a><a href="offer.php">Offers</a><a href="contact.php">Contact</a></div>
      <div class="footer-box"><h3>Contact</h3><p><i class="fa-solid fa-location-dot"></i> Varanasi, India</p><p><i class="fa-solid fa-phone"></i> +91 9598794204</p><p><i class="fa-solid fa-envelope"></i> support@rokofoodies.com</p></div>
      <div class="footer-box"><h3>Follow Us</h3><div class="social-icons"><i class="fa-brands fa-facebook-f"></i><i class="fa-brands fa-instagram"></i><i class="fa-brands fa-x-twitter"></i></div></div>
    </div>
    <div class="footer-bottom"><p>© 2026 RoKo Foodies. All Rights Reserved.</p></div>
  </footer>
</body>
</html>
