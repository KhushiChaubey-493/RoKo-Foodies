<?php
session_start();
require_once "../../backend/database.php";

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}
$dishMessage = $_SESSION["dish_message"] ?? null;
unset($_SESSION["dish_message"]);
$search = trim($_GET["search"] ?? "");
$categoryId = trim($_GET["category"] ?? "all");
$availability = trim($_GET["availability"] ?? "all");
$categories = [];
$categoryStmt = $conn->prepare("SELECT id, name FROM categories ORDER BY id ASC");
if (!$categoryStmt) die("Failed to prepare categories query.");
$categoryStmt->execute();
$categoryResult = $categoryStmt->get_result();
while ($category = $categoryResult->fetch_assoc()) $categories[] = $category;
$categoryStmt->close();
$sql = "SELECT d.id, d.category_id, d.name, d.description, d.price, d.image, d.rating, d.is_available, c.name AS category_name FROM dishes d LEFT JOIN categories c ON d.category_id = c.id WHERE 1 = 1";
$params = [];
$types = "";
if ($search !== "") {
    $sql .= " AND (d.name LIKE ? OR d.description LIKE ? OR c.name LIKE ?)";
    $value = "%" . $search . "%";
    $params = [$value, $value, $value];
    $types = "sss";
}
if ($categoryId !== "all" && ctype_digit($categoryId) && (int)$categoryId > 0) {
    $sql .= " AND d.category_id = ?";
    $params[] = (int)$categoryId;
    $types .= "i";
}
if ($availability === "available") {
    $sql .= " AND d.is_available = 1";
} elseif ($availability === "unavailable") {
    $sql .= " AND d.is_available = 0";
}
$sql .= " ORDER BY d.id ASC";
$stmt = $conn->prepare($sql);
if (!$stmt) die("Failed to prepare dishes query.");
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$dishes = [];
while ($dish = $result->fetch_assoc()) {
    $dish["id"] = (int)$dish["id"];
    $dish["category_id"] = (int)$dish["category_id"];
    $dish["price"] = (float)$dish["price"];
    $dish["rating"] = (float)$dish["rating"];
    $dish["is_available"] = (int)$dish["is_available"];
    $dishes[] = $dish;
}
$stmt->close();
$totalDishes = count($dishes);
$availableDishes = 0;
$unavailableDishes = 0;
foreach ($dishes as $dish) {
    if ($dish["is_available"] === 1) $availableDishes++;
    else $unavailableDishes++;
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dishes - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/dishes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/responsive.css">

</head>

<body>
    <header>
        <a href="../index.php" class="logo">
            <img src="../../assets/images/logo.png" alt="RoKo Foodies Logo">
            <h2>RoKo Foodies Admin</h2>
        </a>
        
        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">
            <ul>
                <li><a href="../index.php">Dashboard</a></li>
                <li><a href="../orders/orders.php">Orders</a></li>
                <li><a href="../customers/customers.php">Customers</a></li>
                <li><a href="dishes.php" class="active">Dishes</a></li>
                <li>
                    <a href="../categories/categories.php">Categories</a>
                </li>
                <li><a href="../../index.php">View Website</a></li>
                <li><a href="../../logout.php" class="colored-btn">Logout</a></li>
            </ul>
        </nav>
    </header>
    <main class="dishes-main">
        <div class="dishes-container">
            <?php if ($dishMessage): ?>
                <div class="dish-alert dish-alert-<?= $dishMessage["type"] === "success" ? "success" : "error" ?>" id="dishAlert" role="alert">
                    <div class="dish-alert-icon">
                        <?php if ($dishMessage["type"] === "success"): ?>
                            <i class="fa-solid fa-circle-check"></i>
                        <?php else: ?>
                            <i class="fa-solid fa-circle-exclamation"></i>
                        <?php endif; ?>
                    </div>
                    <div class="dish-alert-content">
                        <strong><?= $dishMessage["type"] === "success" ? "Success" : "Error" ?></strong>
                        <span><?= htmlspecialchars($dishMessage["text"], ENT_QUOTES, "UTF-8") ?></span>
                    </div>
                    <button type="button" class="dish-alert-close" onclick="closeDishAlert()" aria-label="Close message">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            <?php endif; ?>
            <div class="dishes-page-header">
                <div>
                    <h1>Dishes</h1>
                    <p>View and manage dishes available on the restaurant menu.</p>
                </div>
                <div class="dishes-summary">
                    <div class="dish-summary-item">
                        <i class="fa-solid fa-utensils"></i>
                        <span><?= $totalDishes ?> <?= $totalDishes === 1 ? "Dish" : "Dishes" ?></span>
                        <a href="add_dish.php" class="add-dish-btn"><i class="fa-solid fa-plus"></i>Add Dish</a>
                    </div>
                </div>
            </div>
            <section class="dishes-stats">
                <div class="dish-stat-card">
                    <div class="dish-stat-icon"><i class="fa-solid fa-utensils"></i></div>
                    <div><strong><?= $totalDishes ?></strong><span>Total Dishes</span></div>
                </div>
                <div class="dish-stat-card">
                    <div class="dish-stat-icon available-icon"><i class="fa-solid fa-circle-check"></i></div>
                    <div><strong><?= $availableDishes ?></strong><span>Available</span></div>
                </div>
                <div class="dish-stat-card">
                    <div class="dish-stat-icon unavailable-icon"><i class="fa-solid fa-circle-xmark"></i></div>
                    <div><strong><?= $unavailableDishes ?></strong><span>Unavailable</span></div>
                </div>
            </section>
            <section class="dishes-toolbar">
                <form action="dishes.php" method="GET" class="dishes-filter-form">
                    <div class="dish-search-wrapper">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>" placeholder="Search by dish name, description or category..." aria-label="Search dishes">
                    </div>
                    <select name="category" class="dish-filter-select" aria-label="Filter by category">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category["id"] ?>" <?= (string)$categoryId === (string)$category["id"] ? "selected" : "" ?>><?= htmlspecialchars($category["name"], ENT_QUOTES, "UTF-8") ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="availability" class="dish-filter-select" aria-label="Filter by availability">
                        <option value="all" <?= $availability === "all" ? "selected" : "" ?>>All Status</option>
                        <option value="available" <?= $availability === "available" ? "selected" : "" ?>>Available</option>
                        <option value="unavailable" <?= $availability === "unavailable" ? "selected" : "" ?>>Unavailable</option>
                    </select>
                    <button type="submit" class="colored-btn dishes-search-btn"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                    <?php if ($search !== "" || $categoryId !== "all" || $availability !== "all"): ?>
                        <a href="dishes.php" class="clear-dishes-filter">Clear</a>
                    <?php endif; ?>
                </form>
            </section>
            <section class="dishes-section">
                <?php if ($totalDishes > 0): ?>
                    <div class="dishes-table-wrapper">
                        <table class="dishes-table">
                            <thead>
                                <tr>
                                    <th>Dish</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Rating</th>
                                    <th>Availability</th>
                                    <th>ID</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dishes as $dish): ?>
                                    <tr>
                                        <td>
                                            <div class="dish-name-cell">
                                                <div class="dish-image-wrapper">
                                                    <?php if (!empty($dish["image"])): ?>
                                                        <img src="../../<?= htmlspecialchars($dish["image"], ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($dish["name"], ENT_QUOTES, "UTF-8") ?>">
                                                    <?php else: ?>
                                                        <div class="dish-image-placeholder"><i class="fa-solid fa-utensils"></i></div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="dish-name-content">
                                                    <strong><?= htmlspecialchars($dish["name"], ENT_QUOTES, "UTF-8") ?></strong>
                                                    <span><?= htmlspecialchars($dish["description"], ENT_QUOTES, "UTF-8") ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="dish-category"><i class="fa-solid fa-layer-group"></i><?= htmlspecialchars($dish["category_name"] ?? "Uncategorized", ENT_QUOTES, "UTF-8") ?></span>
                                        </td>
                                        <td><span class="dish-price">₹<?= number_format($dish["price"], 2) ?></span></td>
                                        <td><span class="dish-rating"><i class="fa-solid fa-star"></i><?= number_format($dish["rating"], 1) ?></span></td>
                                        <td>
                                            <?php if ($dish["is_available"] === 1): ?>
                                                <span class="dish-status dish-status-available"><i class="fa-solid fa-circle-check"></i> Available</span>
                                            <?php else: ?>
                                                <span class="dish-status dish-status-unavailable"><i class="fa-solid fa-circle-xmark"></i> Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="dish-id">#<?= $dish["id"] ?></span></td>
                                        <td>
                                            <div class="dish-actions">
                                                <a href="edit_dish.php?id=<?= (int)$dish["id"] ?>" class="edit-dish-btn"><i class="fa-solid fa-pen"></i>Edit</a>
                                                <form action="delete_dish.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this dish?');">
                                                    <input type="hidden" name="dish_id" value="<?= (int)$dish["id"] ?>">
                                                    <button type="submit" class="delete-dish-btn"><i class="fa-solid fa-trash"></i>Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="dishes-empty">
                        <div class="dishes-empty-icon"><i class="fa-solid fa-utensils"></i></div>
                        <h2>No dishes found</h2>
                        <p>No dishes match the current search or filters.</p>
                        <?php if ($search !== "" || $categoryId !== "all" || $availability !== "all"): ?>
                            <a href="dishes.php" class="colored-btn">Clear Filters</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
    <footer>
        <div class="footer-container">
            <div class="footer-box">
                <h3>RoKo Foodies Admin</h3>
                <p>Manage customer orders and restaurant operations.</p>
            </div>
            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="../index.php">Dashboard</a>
                <a href="../orders/orders.php">Orders</a>
                <a href="../customers/customers.php">Customers</a>
                <a href="../dishes/dishes.php">Dishes</a>
                <a href="../../index.php">View Website</a>
            </div>
            <div class="footer-box">
                <h3>Customer Website</h3>
                <a href="../../menu.php">Menu</a>
                <a href="../../cart.php">Cart</a>
                <a href="../orders/orders.php">My Orders</a>
            </div>
            <div class="footer-box">
                <h3>Admin Account</h3>
                <p><i class="fa-solid fa-user-shield"></i> <?= htmlspecialchars($_SESSION["user_name"] ?? "Admin", ENT_QUOTES, "UTF-8") ?></p>
                <p><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($_SESSION["user_email"] ?? "", ENT_QUOTES, "UTF-8") ?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>
        </div>
    </footer>
    <script>
        function closeDishAlert() {
            const alert = document.getElementById("dishAlert");
            if (!alert) return;
            alert.classList.add("dish-alert-closing");
            setTimeout(function() {
                alert.remove();
            }, 200);
        }
    </script>

<script src="../../assets/js/common.js" defer></script>
</body>

</html>