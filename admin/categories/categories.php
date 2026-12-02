<?php

session_start();

require_once "../../backend/database.php";

/* --------------------------------
   ADMIN LOGIN CHECK
-------------------------------- */

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

/* CSRF TOKEN INITIALIZATION */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* --------------------------------
   GET ALL CATEGORIES
-------------------------------- */

$sql = "
    SELECT
        id,
        name,
        image,
        created_at
    FROM categories
    ORDER BY id ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Failed to prepare categories query.");
}

$stmt->execute();

$result = $stmt->get_result();

$categories = [];

while ($category = $result->fetch_assoc()) {
    $category["id"] = (int) $category["id"];
    $category["name"] = trim((string) $category["name"]);
    $category["image"] = trim((string) ($category["image"] ?? ""));
    $category["created_at"] = trim((string) ($category["created_at"] ?? ""));

    $categories[] = $category;
}

$stmt->close();

/* --------------------------------
   CATEGORY COUNT
-------------------------------- */

$categoryCount = count($categories);

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Manage food categories for RoKo Foodies Admin">

    <title>
        Manage Categories - RoKo Foodies Admin
    </title>

    <!-- COMMON CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/common.css">

    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/admin.css">

    <!-- CATEGORIES CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/admin_categories.css">

    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">


</head>

<body>

    <!-- =================================
         ADMIN HEADER
    ================================== -->

    <header>

        <a
            href="../index.php"
            class="logo">

            <img
                src="../../assets/images/logo.png"
                alt="RoKo Foodies Logo">

            <h2>
                RoKo Foodies Admin
            </h2>

        </a>


        <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation menu" aria-controls="site-navigation" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <nav id="site-navigation">

            <ul>

                <li>
                    <a href="../index.php">
                        Dashboard
                    </a>
                </li>

                <li>
                    <a href="../orders/orders.php">
                        Orders
                    </a>
                </li>

                <li>
                    <a href="../customers/customers.php">
                        Customers
                    </a>
                </li>

                <li>
                    <a
                        href="../dishes/dishes.php">
                        Dishes
                    </a>
                </li>

                <li>
                    <a
                        href="categories.php"
                        class="active">
                        Categories
                    </a>
                </li>

                <li>
                    <a href="../../index.php">
                        View Website
                    </a>
                </li>

                <li>
                    <a
                        href="../../logout.php"
                        class="colored-btn">
                        Logout
                    </a>
                </li>

            </ul>

        </nav>

    </header>

    <!-- =================================
         MAIN
    ================================== -->

    <main class="categories-main">

        <div class="categories-container">

            <!-- PAGE HEADER -->

            <div class="admin-page-header">

                <div>

                    <h1>
                        Manage Categories
                    </h1>

                    <p>
                        Add, edit and manage food categories.
                    </p>

                </div>

                <div class="category-count">

                    <i class="fa-solid fa-layer-group"></i>

                    <span>
                        <?= $categoryCount ?>
                        <?= $categoryCount === 1 ? "Category" : "Categories" ?>
                    </span>

                </div>

            </div>

            <!-- ACTION BAR -->

            <div class="categories-actions">

                <a
                    href="add_category.php"
                    class="colored-btn">

                    <i class="fa-solid fa-plus"></i>

                    Add Category

                </a>

            </div>

            <!-- =================================
                 CATEGORIES
            ================================== -->

            <?php if (
                isset($_GET["error"]) &&
                $_GET["error"] === "category_has_dishes"
            ): ?>

                <div class="alert alert-danger">
                    This category cannot be deleted because it contains dishes.
                    Please remove or reassign its dishes first.
                </div>

            <?php elseif (
                isset($_GET["deleted"]) &&
                $_GET["deleted"] === "1"
            ): ?>

                <div class="alert alert-success">
                    Category deleted successfully!
                </div>

            <?php endif; ?>

            <?php if (empty($categories)): ?>

                <section class="empty-categories">

                    <div class="empty-categories-icon">

                        <i class="fa-solid fa-layer-group"></i>

                    </div>

                    <h2>
                        No Categories Found
                    </h2>

                    <p>
                        There are currently no food categories.
                    </p>

                    <a
                        href="add_category.php"
                        class="colored-btn">

                        <i class="fa-solid fa-plus"></i>

                        Add First Category

                    </a>

                </section>

            <?php else: ?>

                <section class="categories-list">

                    <?php foreach ($categories as $category): ?>

                        <article class="category-card">

                            <!-- CATEGORY IMAGE -->

                            <div class="category-image">

                                <?php if ($category["image"] !== ""): ?>

                                    <img
                                        src="../../<?= htmlspecialchars(
                                                        $category["image"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ) ?>"
                                        alt="<?= htmlspecialchars(
                                                    $category["name"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                        loading="lazy">

                                <?php else: ?>

                                    <div class="category-image-fallback">

                                        <i class="fa-solid fa-layer-group"></i>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- CATEGORY INFORMATION -->

                            <div class="category-info">

                                <span class="category-id">
                                    Category #<?= $category["id"] ?>
                                </span>

                                <h2>
                                    <?= htmlspecialchars(
                                        $category["name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </h2>

                                <p>

                                    <i class="fa-regular fa-calendar"></i>

                                    <?php
                                    $categoryDate = "Date unavailable";

                                    if ($category["created_at"] !== "") {

                                        $timestamp = strtotime(
                                            $category["created_at"]
                                        );

                                        if ($timestamp !== false) {
                                            $categoryDate = date(
                                                "d M Y, h:i A",
                                                $timestamp
                                            );
                                        }
                                    }
                                    ?>

                                    <?= htmlspecialchars(
                                        $categoryDate,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </p>

                            </div>

                            <!-- CATEGORY ACTIONS -->

                            <div class="category-actions">

                                <a
                                    href="edit_category.php?id=<?= $category["id"] ?>"
                                    class="category-edit-btn">

                                    <i class="fa-solid fa-pen-to-square"></i>

                                    Edit

                                </a>

                                <form
                                    action="delete_category.php"
                                    method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">

                                    <input
                                        type="hidden"
                                        name="category_id"
                                        value="<?= $category["id"] ?>">

                                    <button
                                        type="submit"
                                        class="category-delete-btn">

                                        <i class="fa-solid fa-trash"></i>

                                        Delete

                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </section>

            <?php endif; ?>

        </div>

    </main>

    <!-- =================================
         FOOTER
    ================================== -->

    <footer>

        <div class="footer-container">

            <div class="footer-box">

                <h3>
                    RoKo Foodies Admin
                </h3>

                <p>
                    Manage restaurant categories and menu operations.
                </p>

            </div>

            <div class="footer-box">

                <h3>
                    Quick Links
                </h3>

                <a href="../index.php">
                    Dashboard
                </a>

                <a href="../orders/orders.php">
                    Orders
                </a>

                <a href="../customers/customers.php">
                    Customers
                </a>

                <a href="../dishes/dishes.php">
                    Dishes
                </a>

                <a href="categories.php">
                    Categories
                </a>

            </div>

            <div class="footer-box">

                <h3>
                    Customer Website
                </h3>

                <a href="../../menu.php">
                    Menu
                </a>

                <a href="../../cart.php">
                    Cart
                </a>

                <a href="../../orders.php">
                    My Orders
                </a>

            </div>

            <div class="footer-box">

                <h3>
                    Admin Account
                </h3>

                <p>

                    <i class="fa-solid fa-user-shield"></i>

                    <?= htmlspecialchars(
                        $_SESSION["user_name"] ?? "Admin",
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </p>

                <?php if (isset($_SESSION["user_email"])): ?>

                    <p>

                        <i class="fa-solid fa-envelope"></i>

                        <?= htmlspecialchars(
                            $_SESSION["user_email"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </p>

                <?php endif; ?>

            </div>

        </div>

        <div class="footer-bottom">

            <p>
                © 2026 RoKo Foodies. All Rights Reserved.
            </p>

        </div>

    </footer>


    <script src="../../assets/js/common.js" defer></script>
</body>

</html>