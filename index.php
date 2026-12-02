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

  <link rel="stylesheet" href="assets/css/index.css" />

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" />
  <link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body>

  <!-- HEADER -->

  <header>

    <a href="index.php" class="logo">
      <img src="assets/images/logo.png" alt="RoKo Foodies Logo" />
      <h2>RoKo Foodies</h2>
    </a>

    <!-- Mobile Menu Button -->
    <button
      type="button"
      class="mobile-menu-toggle"
      id="mobile-menu-toggle"
      aria-label="Open navigation menu"
      aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav>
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

  <!-- MAIN -->

  <main>

    <!-- Hero Section -->
    <section class="hero">

      <div class="left-side-heroSec">

        <h2>Delicious Food<br />Delivered To Your<br />
          <span class="orange">Doorstep</span>
        </h2>

        <p>Order your favourite meals from the best<br class="desktop-break" />restaurants and get them delivered hot &amp; fresh.</p>

        <!-- Hero Buttons -->
        <div class="hero-buttons">

          <a href="cart.php" class="hero-order-btn">Order Now</a>

          <a href="menu.php" class="hero-menu-btn">View Menu</a>

        </div>

      </div>

      <div class="right-side-heroSec">

        <!-- Offer Badge -->
        <img id="offLogo" src="assets/images/off-logo.png" alt="Up to 50% Off Badge" />

        <!-- Hero Image -->
        <img class="hero-main-image" src="assets/images/hero-img-for-home-page.jpg" alt="RoKo Foodies delicious food" />

      </div>

    </section>

    <!-- Categories Section -->

    <section class="categories">

      <h3>Top <span class="orange">Categories</span></h3>

      <div class="food-items">

        <div class="item">
          <img src="assets/images/pizza/cheese-burst-pizza.jpg" alt="Cheese Burst Pizza" />
          <p>Pizza</p>
        </div>

        <div class="item">
          <img src="assets/images/burger/cheese-burger.jpg" alt="Cheese Burger" />
          <p>Burger</p>
        </div>

        <div class="item">
          <img src="assets/images/non-veg/chicken-biryani.jpg" alt="Chicken Biryani" />
          <p>Biryani</p>
        </div>

        <div class="item">
          <img src="assets/images/beverages/lemon-mojito.jpg" alt="Lemon Mojito" />
          <p>Drinks</p>
        </div>

        <div class="item">
          <img src="assets/images/bakery/red-velvet-cake.jpg" alt="Red Velvet Cake" />
          <p>Desserts</p>
        </div>

        <div class="item">
          <img src="assets/images/chinese/schezwan-chicken-noodles.jpg" alt="Schezwan Chicken Noodles" />
          <p>Noodles</p>
        </div>

      </div>

    </section>

    <!-- Dishes Section -->

    <section class="dishes">

      <!-- Dishes Content -->
      <div class="dishes-content">

        <h3>Popular <span class="orange">Dishes</span></h3>

        <p>
          <a href="menu.php">View All
            <i class="fa-solid fa-arrow-right"></i>
          </a>
        </p>

      </div>

      <!-- Dishes Items -->

      <div class="dishes-items">

        <!-- Farmhouse Pizza -->
        <div class="dish">

          <img src="assets/images/pizza/farmhouse-pizza.jpg" alt="Farmhouse Pizza" />

          <p>Farmhouse Pizza</p>

          <div class="dish-info">

            <div class="rating">
              <i class="fa-solid fa-star orange"></i>4.5
            </div>

            <div class="price">₹300</div>

            <a href="cart.php" class="quantity" aria-label="Add Chicken Pizza to cart">
              <i class="fa-solid fa-plus"></i>
            </a>

          </div>

        </div>

        <!-- Cheese Burger -->
        <div class="dish">

          <img src="assets/images/burger/cheese-burger.jpg" alt="Cheese Burger" />

          <p>Cheese Burger</p>

          <!-- dish information -->
          <div class="dish-info">

            <div class="rating">
              <i class="fa-solid fa-star orange"></i>4.5
            </div>

            <div class="price">₹300</div>

            <a href="cart.php" class="quantity" aria-label="Add Cheese Burger to cart">
              <i class="fa-solid fa-plus"></i>
            </a>

          </div>

        </div>

        <!-- Dal Makhani -->
        <div class="dish">

          <img src="assets/images/North-Indian/dal-makhani.jpg" alt="Dal Makhani" />

          <p>Dal Makhani</p>

          <div class="dish-info">

            <div class="rating">
              <i class="fa-solid fa-star orange"></i>4.5
            </div>

            <div class="price">₹300</div>

            <a href="cart.php" class="quantity" aria-label="Add Dal Makhani to cart">
              <i class="fa-solid fa-plus"></i>
            </a>

          </div>

        </div>

        <!-- White Sauce Pasta -->
        <div class="dish">

          <img src="assets/images/chinese/white-sause-pasta.jpg" alt="White Sauce Pasta" />

          <p>White Sauce Pasta</p>

          <div class="dish-info">

            <div class="rating">
              <i class="fa-solid fa-star orange"></i>4.5
            </div>

            <div class="price">₹300</div>

            <a href="cart.php" class="quantity" aria-label="Add White Sauce Pasta to cart">
              <i class="fa-solid fa-plus"></i>
            </a>

          </div>

        </div>

        <!-- Mango Shake -->
        <div class="dish">

          <img src="assets/images/beverages/mango-shake.jpg" alt="Mango Shake" />

          <p>Mango Shake</p>

          <div class="dish-info">

            <div class="rating">
              <i class="fa-solid fa-star orange"></i>4.5
            </div>

            <div class="price">₹200</div>

            <a href="cart.php" class="quantity" aria-label="Add Mango Shake to cart">
              <i class="fa-solid fa-plus"></i>
            </a>

          </div>

        </div>

      </div>

    </section>

    <!-- Facilities Section -->

    <section class="facilities">

      <div class="facility">

        <i class="fa-solid fa-truck-fast"></i>

        <div class="facility-content">
          <h5>Fast Delivery</h5>
          <p>On time, every time</p>
        </div>

      </div>

      <div class="facility">

        <i class="fa-solid fa-tags"></i>

        <div class="facility-content">
          <h5>Best Offers</h5>
          <p>Get exciting offers</p>
        </div>

      </div>

      <div class="facility">

        <i class="fa-solid fa-hand-holding-dollar"></i>

        <div class="facility-content">
          <h5>Secure Payment</h5>
          <p>100% secure payments</p>

        </div>

      </div>

      <div class="facility">

        <i class="fa-solid fa-headset"></i>

        <div class="facility-content">
          <h5>24/7 Support</h5>
          <p>We are here to help</p>
        </div>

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
          <i class="fa-solid fa-location-dot"></i>Varanasi, India
        </p>

        <p>
          <i class="fa-solid fa-phone"></i>+91 9598794204
        </p>

        <p>
          <i class="fa-solid fa-envelope"></i>support@rokofoodies.com
        </p>

      </div>

      <div class="footer-box">

        <h3>Follow Us</h3>

        <div class="social-icons">

          <a href="#" aria-label="Facebook">
            <i class="fa-brands fa-facebook-f"></i>
          </a>

          <a href="#" aria-label="Instagram">
            <i class="fa-brands fa-instagram"></i>
          </a>

          <a href="#" aria-label="X">
            <i class="fa-brands fa-x-twitter"></i>
          </a>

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