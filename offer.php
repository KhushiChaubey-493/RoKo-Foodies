<?php
session_start();
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>RoKo Foodies - Delicious Food, Delivered Fast</title>
  <link rel="stylesheet" href="assets/css/offer.css" />
  <link rel="stylesheet" href="assets/css/common.css" />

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
    <!-- Heading Section -->
    <section class="heading">
      <h1>Exciting <span>Offers</span> for You</h1>
      <p>Enjoy amazing discounts and deals on your favourite food.</p>
    </section>

    <!-- Card Section -->
    <section class="container">
      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/pizza/paneer-tikka-pizza.jpg"
            alt="Chicken Pizza" />
          <span class="discount">Flat 20% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 20% OFF</h3>
          <p>On order above ₹299</p>
          <div class="coupon">
            Use Code:
            <span>PIZZA20</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>

      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/burger/crispy-veg-burger.jpg"
            alt="Crispy veg burger" />
          <span class="discount">Flat 30% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 30% OFF</h3>
          <p>On order above ₹249</p>
          <div class="coupon">
            Use Code:
            <span>BURGER30</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>

      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/non-veg/chicken-biryani.jpg"
            alt="Chicken biryani" />
          <span class="discount">Flat 50% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 50% OFF</h3>
          <p>On order above ₹499</p>
          <div class="coupon">
            Use Code:
            <span>BIRYANI50</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>

      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/beverages/lemon-mojito.jpg"
            alt="Lemon mojito" />
          <span class="discount">Flat 15% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 15% OFF</h3>
          <p>On order above ₹149</p>
          <div class="coupon">
            Use Code:
            <span>DRINK15</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>

      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/desserts/vanilla-ice-cream.jpg"
            alt="Vanilla ice-cream" />
          <span class="discount">Flat 25% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 25% OFF</h3>
          <p>On order above ₹399</p>
          <div class="coupon">
            Use Code:
            <span>SWEET25</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>

      <div class="card">
        <div class="offer-image">
          <img
            src="assets/images/chinese/schezwan-chicken-noodles.jpg"
            alt="Schezwan chicken noodles" />
          <span class="discount">Flat 35% <span>OFF</span></span>
        </div>
        <div class="content">
          <h3 class="off">Flat 35% OFF</h3>
          <p>On order above ₹299</p>
          <div class="coupon">
            Use Code:
            <span>NOODLE35</span>
          </div>
          <button class="btn">Order Now</button>
        </div>
      </div>
    </section>

    <!-- Why choose us Section -->
    <section class="offer-benefits">
      <div class="benefit">
        <i class="fa-solid fa-circle-check"></i>
        <h3>Best Deals</h3>
        <p>Great savings every time</p>
      </div>

      <div class="benefit">
        <i class="fa-solid fa-bag-shopping"></i>
        <h3>Easy Ordering</h3>
        <p>Simple steps to order food</p>
      </div>

      <div class="benefit">
        <i class="fa-solid fa-truck-fast"></i>
        <h3>Fast Delivery</h3>
        <p>On-time delivery at your doorstep</p>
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

  <!-- JAVASCRIPT -->
<script src="assets/js/common.js" defer></script>
</body>

</html>