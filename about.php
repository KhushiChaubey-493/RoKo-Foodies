<?php
session_start();
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>RoKo Foodies - Delicious Food, Delivered Fast</title>

  <link rel="stylesheet" href="assets/css/common.css" />
  <link rel="stylesheet" href="assets/css/about.css" />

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
              Welcome, <?= htmlspecialchars($_SESSION["user_name"]) ?>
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
    <!-- Hero Section -->
    <section class="hero">
      <div class="hero-content">
        <h4>ABOUT US</h4>
        <h2>
          Good food brings <br />people
          <span>together</span>
        </h2>
        <p>
          At ROKO Foodie, we believe that good food <br />brings people
          together. We are <br />committed to delivering delicious,
          <br />fresh and hygienic food right to <br />your doorstep.
        </p>
      </div>
      <div class="hero-img">
        <img
          src="assets/images/hero-about-img.jpg"
          alt="peoples at restaurant" />
      </div>
    </section>

    <!-- Achievements Section -->
    <section class="achievements">
      <div class="achievement-item">
        <h3>1000+</h3>
        <p>Happy Customers</p>
      </div>
      <div class="achievement-item">
        <h3>500+</h3>
        <p>Restaurants</p>
      </div>
      <div class="achievement-item">
        <h3>2000+</h3>
        <p>Food Items</p>
      </div>
      <div class="achievement-item">
        <h3>50+</h3>
        <p>Cities</p>
      </div>
    </section>

    <!-- Features Section -->
    <section class="features">
      <h2>Why Choose Us?</h2>
      <div class="features-container">
        <div class="feature-item">
          <i class="fa-solid fa-utensils"></i>
          <h3>Quality Food</h3>
          <p>We serve the best quality food.</p>
        </div>
        <div class="feature-item">
          <i class="fa-solid fa-truck-fast"></i>
          <h3>Fast Delivery</h3>
          <p>On time delivery, everytime.</p>
        </div>
        <div class="feature-item">
          <i class="fa-solid fa-user-check"></i>
          <h3>Best Service</h3>
          <p>Customer satisfaction is our priority.</p>
        </div>
      </div>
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