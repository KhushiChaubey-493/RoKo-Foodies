<?php

session_start();

require_once "backend/database.php";


//  CSRF token:- Required by cart.php for the ADD-to-cart POST request
if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

$categories = [];
$dishes = [];
$pageError = "";

$search = trim((string)($_GET["search"] ?? ""));
$selectedCategory = trim((string)($_GET["category"] ?? "all"));
$selectedSort = trim((string)($_GET["sort"] ?? ""));

// Fetch categories
$categorySql = "
    SELECT id, name, image
    FROM categories
    ORDER BY id ASC
";

$categoryResult = $conn->query($categorySql);

if ($categoryResult) {
  while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row;
  }
} else {
  $pageError = "We couldn't load the menu right now. Please try again.";
}

// Validate the selected category against the database. This prevents invalid category IDs from being used.

$validCategoryIds = [];

foreach ($categories as $category) {
  $validCategoryIds[] = (string)(int)$category["id"];
}

if (
  $selectedCategory !== "all" &&
  !in_array($selectedCategory, $validCategoryIds, true)
) {
  $selectedCategory = "all";
}

// Only allow known sort values
$allowedSorts = [
  "",
  "name",
  "price_low",
  "price_high",
  "rating"
];

if (!in_array($selectedSort, $allowedSorts, true)) {
  $selectedSort = "";
}

//  Build the dish query
if ($pageError === "") {

  $where = [
    "d.is_available = 1"
  ];

  $params = [];
  $types = "";

  if ($search !== "") {
    $where[] = "
            (
                d.name LIKE ?
                OR d.description LIKE ?
                OR c.name LIKE ?
            )
        ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "sss";
  }

  if ($selectedCategory !== "all") {
    $where[] = "d.category_id = ?";
    $params[] = (int)$selectedCategory;
    $types .= "i";
  }

  $orderBy = "d.id ASC";

  if ($selectedSort === "name") {
    $orderBy = "d.name ASC";
  } elseif ($selectedSort === "price_low") {
    $orderBy = "d.price ASC";
  } elseif ($selectedSort === "price_high") {
    $orderBy = "d.price DESC";
  } elseif ($selectedSort === "rating") {
    $orderBy = "d.rating DESC";
  }

  $dishSql = "
        SELECT
            d.id,
            d.category_id,
            d.name,
            d.description,
            d.price,
            d.image,
            d.rating,
            c.name AS category_name
        FROM dishes d
        INNER JOIN categories c
            ON d.category_id = c.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY " . $orderBy;

  $dishStmt = $conn->prepare($dishSql);

  if ($dishStmt) {

    if (!empty($params)) {
      $bindParams = [$types];

      foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
      }

      call_user_func_array(
        [$dishStmt, "bind_param"],
        $bindParams
      );
    }

    if ($dishStmt->execute()) {
      $dishResult = $dishStmt->get_result();

      while ($row = $dishResult->fetch_assoc()) {
        $dishes[] = $row;
      }
    } else {
      $pageError = "We couldn't load the dishes right now. Please try again.";
    }

    $dishStmt->close();
  } else {
    $pageError = "We couldn't load the dishes right now. Please try again.";
  }
}

function e(string $value): string
{
  return htmlspecialchars(
    $value,
    ENT_QUOTES,
    "UTF-8"
  );
}

function buildMenuUrl(
  string $search,
  string $category,
  string $sort
): string {
  $params = [];

  if ($search !== "") {
    $params["search"] = $search;
  }

  if ($category !== "all") {
    $params["category"] = $category;
  }

  if ($sort !== "") {
    $params["sort"] = $sort;
  }

  if (empty($params)) {
    return "menu.php";
  }

  return "menu.php?" . http_build_query($params);
}

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta
    name="viewport"
    content="width=device-width, initial-scale=1.0">

  <title>RoKo Foodies - Menu</title>

  <link
    rel="stylesheet"
    href="assets/css/common.css">

  <link
    rel="stylesheet"
    href="assets/css/menu.css">

  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body>

  <!-- CUSTOMER HEADER -->

  <header class="menu-page-header">

    <a
      href="index.php"
      class="logo">

      <img
        src="assets/images/logo.png"
        alt="RoKo Foodies Logo">

      <h2>RoKo Foodies</h2>
    </a>

    <button
      type="button"
      class="mobile-menu-toggle"
      id="mobile-menu-toggle"
      aria-label="Open navigation menu"
      aria-controls="customer-navigation"
      aria-expanded="false">

      <i class="fa-solid fa-bars"></i>
    </button>

    <nav
      id="customer-navigation"
      class="customer-navigation">

      <ul>

        <li>
          <a href="index.php">
            Home
          </a>
        </li>

        <li>
          <a
            href="menu.php"
            class="active">
            Menu
          </a>
        </li>

        <li>
          <a href="offer.php">
            Offer
          </a>
        </li>

        <li>
          <a href="about.php">
            About Us
          </a>
        </li>

        <li>
          <a href="contact.php">
            Contact Us
          </a>
        </li>

        <li>
          <a href="cart.php">
            Cart
          </a>
        </li>

        <?php if (isset($_SESSION["user_id"])): ?>

          <li class="mobile-user-item">
            <span class="welcome-user">
              Welcome,
              <?= e((string)$_SESSION["user_name"]) ?>
            </span>
          </li>

          <li>
            <a
              href="logout.php"
              class="colored-btn">
              Logout
            </a>
          </li>

        <?php else: ?>

          <li>
            <a
              href="login.php"
              class="colored-btn">
              Login / Sign Up
            </a>
          </li>

        <?php endif; ?>

      </ul>

    </nav>

  </header>


  <!-- MAIN -->

  <main>

    <!-- SEARCH AREA -->

    <section class="search-area">

      <div class="menu-heading">
        <h1>Our Menu</h1>

        <p>
          Discover delicious dishes made for every craving.
        </p>
      </div>

      <form
        method="GET"
        action="menu.php"
        class="menu-filter-form">

        <div class="search-box">

          <i class="fa-solid fa-magnifying-glass"></i>

          <input
            type="search"
            name="search"
            value="<?= e($search) ?>"
            placeholder="Search for food..."
            aria-label="Search food"
            autocomplete="off">

          <?php if ($search !== ""): ?>

            <a
              href="<?= e(buildMenuUrl("", $selectedCategory, $selectedSort)) ?>"
              class="clear-search"
              aria-label="Clear search">

              <i class="fa-solid fa-xmark"></i>
            </a>

          <?php endif; ?>

          <button
            type="submit"
            class="search-submit"
            aria-label="Search">

            <i class="fa-solid fa-arrow-right"></i>
          </button>

        </div>


        <div class="category-box">

          <select
            name="category"
            class="category-select"
            aria-label="Filter by category"
            onchange="this.form.submit()">

            <option
              value="all"
              <?= $selectedCategory === "all" ? "selected" : "" ?>>
              All Categories
            </option>

            <?php foreach ($categories as $category): ?>

              <option
                value="<?= (int)$category["id"] ?>"
                <?= $selectedCategory === (string)(int)$category["id"] ? "selected" : "" ?>>

                <?= e((string)$category["name"]) ?>

              </option>

            <?php endforeach; ?>

          </select>


          <select
            name="sort"
            class="sort-select"
            aria-label="Sort dishes"
            onchange="this.form.submit()">

            <option
              value=""
              <?= $selectedSort === "" ? "selected" : "" ?>>
              Sort by
            </option>

            <option
              value="name"
              <?= $selectedSort === "name" ? "selected" : "" ?>>
              Name
            </option>

            <option
              value="price_low"
              <?= $selectedSort === "price_low" ? "selected" : "" ?>>
              Price: Low to High
            </option>

            <option
              value="price_high"
              <?= $selectedSort === "price_high" ? "selected" : "" ?>>
              Price: High to Low
            </option>

            <option
              value="rating"
              <?= $selectedSort === "rating" ? "selected" : "" ?>>
              Top Rated
            </option>

          </select>

        </div>

      </form>

    </section>


    <?php if ($pageError !== ""): ?>

      <section class="menu-message error-message">
        <i class="fa-solid fa-circle-exclamation"></i>

        <h3>
          Something went wrong
        </h3>

        <p>
          <?= e($pageError) ?>
        </p>

        <a
          href="menu.php"
          class="colored-btn">
          Try Again
        </a>
      </section>

    <?php else: ?>


      <!-- CATEGORY NAVIGATION -->

      <section
        class="dish-nav"
        aria-label="Food categories">

        <ul>

          <li
            class="<?= $selectedCategory === "all" ? "active-category" : "" ?>">

            <a
              href="<?= e(buildMenuUrl($search, "all", $selectedSort)) ?>">
              All
            </a>

          </li>

          <?php foreach ($categories as $category): ?>

            <?php
            $categoryId = (string)(int)$category["id"];
            ?>

            <li
              class="<?= $selectedCategory === $categoryId ? "active-category" : "" ?>">

              <a
                href="<?= e(buildMenuUrl($search, $categoryId, $selectedSort)) ?>">

                <?= e((string)$category["name"]) ?>

              </a>

            </li>

          <?php endforeach; ?>

        </ul>

      </section>


      <!-- DISHES -->

      <section class="menu">

        <?php if (!empty($dishes)): ?>

          <?php foreach ($dishes as $dish): ?>

            <article
              class="menu-dish"
              data-category-id="<?= (int)$dish["category_id"] ?>">

              <div class="menu-left-wrapper">

                <div class="dish-image-wrapper">

                  <img
                    src="<?= e((string)$dish["image"]) ?>"
                    alt="<?= e((string)$dish["name"]) ?>"
                    loading="lazy">

                </div>


                <div class="menu-left-content">

                  <h4>
                    <?= e((string)$dish["name"]) ?>
                  </h4>

                  <p class="dish-description">
                    <?= e((string)$dish["description"]) ?>
                  </p>

                  <p class="dish-category">
                    <?= e((string)$dish["category_name"]) ?>
                  </p>


                  <div class="dish-another-content">

                    <span class="discount">
                      Available
                    </span>

                    <span class="rating">

                      <i class="fa-solid fa-star"></i>

                      <?= e((string)$dish["rating"]) ?>

                    </span>

                  </div>

                </div>

              </div>


              <div class="menu-right-content">

                <div class="dish-price">
                  &#8377;<?= number_format((float)$dish["price"], 2) ?>
                </div>

                <form
                  action="cart.php"
                  method="POST">

                  <input
                    type="hidden"
                    name="action"
                    value="add">

                  <input
                    type="hidden"
                    name="dish_id"
                    value="<?= (int)$dish["id"] ?>">

                  <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>">

                  <button
                    type="submit"
                    class="colored-btn">

                    <i class="fa-solid fa-cart-plus"></i>
                    ADD

                  </button>

                </form>

              </div>

            </article>

          <?php endforeach; ?>

        <?php else: ?>

          <div class="no-dishes">

            <i class="fa-solid fa-utensils"></i>

            <?php if ($search !== ""): ?>

              <h3>
                No dishes found
              </h3>

              <p>
                We couldn't find a dish matching
                <strong>"<?= e($search) ?>"</strong>.
              </p>

              <a
                href="<?= e(buildMenuUrl("", $selectedCategory, $selectedSort)) ?>"
                class="colored-btn">
                View All Dishes
              </a>

            <?php elseif ($selectedCategory !== "all"): ?>

              <h3>
                No dishes in this category
              </h3>

              <p>
                Try another category or view all dishes.
              </p>

              <a
                href="<?= e(buildMenuUrl($search, "all", $selectedSort)) ?>"
                class="colored-btn">
                View All Dishes
              </a>

            <?php else: ?>

              <h3>
                No dishes available
              </h3>

              <p>
                Please check back later.
              </p>

            <?php endif; ?>

          </div>

        <?php endif; ?>

      </section>

    <?php endif; ?>

  </main>


  <!-- FOOTER -->

  <footer>

    <div class="footer-container">

      <div class="footer-box">

        <h3>
          RoKo Foodies
        </h3>

        <p>
          Delicious food delivered fast at your doorstep.
        </p>

      </div>


      <div class="footer-box">

        <h3>
          Quick Links
        </h3>

        <a href="index.php">
          Home
        </a>

        <a href="menu.php">
          Menu
        </a>

        <a href="offer.php">
          Offers
        </a>

        <a href="contact.php">
          Contact
        </a>

      </div>


      <div class="footer-box">

        <h3>
          Contact
        </h3>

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

        <h3>
          Follow Us
        </h3>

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

  <!-- JAVASCRIPT -->
  <script src="assets/js/common.js" defer></script>
</body>

</html>