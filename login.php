<?php

session_start();

require_once "backend/database.php";

$error = "";

// Generate CSRF token for secure form submission
if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $submittedToken = $_POST["csrf_token"] ?? "";

  if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {

    $error = "Invalid form submission. Please refresh the page and try again.";
  } else {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

      $error = "Please enter email and password.";
    } else {

      $sql = "SELECT id, name, email, password_hash, role
                    FROM users
                    WHERE email = ?";

      $stmt = $conn->prepare($sql);

      $stmt->bind_param("s", $email);

      $stmt->execute();

      $result = $stmt->get_result();

      if ($result->num_rows === 0) {

        $error = "Invalid email or password.";
      } else {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password_hash"])) {

          // Prevent session fixation after successful authentication.
          session_regenerate_id(true);

          $_SESSION["user_id"] = $user["id"];
          $_SESSION["user_name"] = $user["name"];
          $_SESSION["user_email"] = $user["email"];
          $_SESSION["user_role"] = $user["role"];

          if ($user["role"] === "admin") {

            header("Location: admin/index.php");
            exit;
          }

          header("Location: index.php");
          exit;
        } else {

          $error = "Invalid email or password.";
        }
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
  <title>RoKo Foodies - Delicious Food, Delivered Fast</title>

  <link rel="stylesheet" href="assets/css/common.css" />
  <link rel="stylesheet" href="assets/css/login.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/responsive.css">
</head>

<body>

  <!-- Header -->
  <header>
    <a href="index.php" class="logo">
      <img src="assets/images/logo.png" alt="Logo of the RoKo Foodies" />
      <h2>RoKo Foodies</h2>
    </a>

    <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle"
      aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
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
        <li>
          <a href="login.php" class="colored-btn">Login / Sign Up</a>
        </li>
      </ul>
    </nav>
  </header>

  <!-- Main -->
  <main>

    <section class="hero">

      <img src="assets/images/hero-img-for-login-page.jpg" alt="hero image" />

      <div class="login">

        <h4>Welcome <span>Back!</span></h4>
        <p>Login to continue to your RoKo Foodies account.</p>

        <form action="login.php" method="POST">

          <!-- CSRF protection token -->
          <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>" />

          <label for="email">
            Email Address <i class="fa-solid fa-envelope"></i>
            <input
              type="email"
              id="email"
              name="email"
              placeholder="Enter your email address"
              required />
          </label>

          <label for="pass">
            Password <i class="fa-solid fa-lock"></i>
            <input
              type="password"
              id="pass"
              name="password"
              placeholder="Enter your password"
              required />
          </label>

          <label class="remember-me">
            <input type="checkbox" name="remember" />
            <span>Remember me</span>
          </label>

          <button type="submit">LOGIN</button>

        </form>

        <?php if ($error !== ""): ?>
          <p class="error-message">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php endif; ?>

        <p>or</p>

        <h6>
          Don't have an account?
          <span><a href="register.php">Create an Account</a></span>
        </h6>

        <div class="privacy">
          <i class="fa-solid fa-user-shield"></i>
          <p>Your privacy is important to us.</p>
        </div>

      </div>
    </section>

    <!-- Hero Lower Content -->
    <div class="hero-lower-content">

      <div class="hero-lower-content-item">
        <i class="fa-solid fa-heart-circle-check"></i>
        <h6>Best Deals</h6>
        <p>Great savings every time</p>
      </div>

      <div class="hero-lower-content-item">
        <i class="fa-solid fa-bag-shopping"></i>
        <h6>Easy Order</h6>
        <p>Simple steps to order food</p>
      </div>

      <div class="hero-lower-content-item">
        <i class="fa-solid fa-truck-fast"></i>
        <h6>Fast Delivery</h6>
        <p>On-time delivery surity</p>
      </div>

    </div>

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

  <!-- JAVASCRIPT -->
  <script src="assets/js/common.js" defer></script>

</body>

</html>