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

/* --------------------------------
   FORM DEFAULT VALUES
-------------------------------- */

$name = "";
$errors = [];

/* --------------------------------
   HELPER: CREATE SLUG
   Example:
   Italian Food -> italian-food
   South Indian -> south-indian
-------------------------------- */

function createCategorySlug(string $name): string
{
    $slug = trim($name);

    // Convert common accented characters when possible.
    if (function_exists("iconv")) {
        $converted = @iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $slug);
        if ($converted !== false) {
            $slug = $converted;
        }
    }

    $slug = strtolower($slug);

    // Replace every group of non-alphanumeric characters with one hyphen.
    $slug = preg_replace("/[^a-z0-9]+/", "-", $slug);
    $slug = trim($slug, "-");

    return $slug;
}

/* --------------------------------
   HELPER: SAFE IMAGE FILE NAME
-------------------------------- */

function createImageFileName(string $originalName, string $extension): string
{
    $baseName = pathinfo($originalName, PATHINFO_FILENAME);

    if (function_exists("iconv")) {
        $converted = @iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $baseName);
        if ($converted !== false) {
            $baseName = $converted;
        }
    }

    $baseName = strtolower($baseName);
    $baseName = preg_replace("/[^a-z0-9]+/", "-", $baseName);
    $baseName = trim($baseName, "-");

    if ($baseName === "") {
        $baseName = "category-image";
    }

    return $baseName . "." . $extension;
}

/* --------------------------------
   HANDLE FORM SUBMISSION
-------------------------------- */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* --------------------------------
       GET FORM VALUES
    -------------------------------- */

    $name = trim($_POST["name"] ?? "");

    /* --------------------------------
       NAME VALIDATION
    -------------------------------- */

    if ($name === "") {

        $errors[] = "Category name is required.";
    } elseif (mb_strlen($name) < 2) {

        $errors[] = "Category name must contain at least 2 characters.";
    } elseif (mb_strlen($name) > 100) {

        $errors[] = "Category name must not exceed 100 characters.";
    }

    /* --------------------------------
       CREATE SLUG
    -------------------------------- */

    $slug = createCategorySlug($name);

    if (empty($errors) && $slug === "") {

        $errors[] = "Category name cannot be converted into a valid folder name.";
    }

    /* --------------------------------
       CHECK DUPLICATE CATEGORY NAME
    -------------------------------- */

    if (empty($errors)) {

        $checkSql = "
            SELECT id
            FROM categories
            WHERE name = ?
            LIMIT 1
        ";

        $checkStmt = $conn->prepare($checkSql);

        if (!$checkStmt) {

            $errors[] = "Failed to validate category.";
        } else {

            $checkStmt->bind_param(
                "s",
                $name
            );

            if (!$checkStmt->execute()) {

                $errors[] = "Failed to validate category.";
            } else {

                $checkResult = $checkStmt->get_result();

                if (
                    $checkResult &&
                    $checkResult->num_rows > 0
                ) {
                    $errors[] =
                        "A category with this name already exists.";
                }
            }

            $checkStmt->close();
        }
    }

    /* --------------------------------
       CHECK DUPLICATE SLUG
       Prevents two category names from
       using the same image folder.
    -------------------------------- */

    if (empty($errors)) {

        $slugCheckSql = "
            SELECT id
            FROM categories
            WHERE slug = ?
            LIMIT 1
        ";

        $slugCheckStmt = $conn->prepare($slugCheckSql);

        if (!$slugCheckStmt) {

            $errors[] = "Failed to validate category folder.";
        } else {

            $slugCheckStmt->bind_param(
                "s",
                $slug
            );

            if (!$slugCheckStmt->execute()) {

                $errors[] = "Failed to validate category folder.";
            } else {

                $slugResult = $slugCheckStmt->get_result();

                if (
                    $slugResult &&
                    $slugResult->num_rows > 0
                ) {
                    $errors[] =
                        "A category with a similar name already exists.";
                }
            }

            $slugCheckStmt->close();
        }
    }

    /* --------------------------------
       IMAGE VARIABLES
    -------------------------------- */

    $imagePath = "";
    $imageTarget = "";
    $imageUploaded = false;
    $imageSavedByThisRequest = false;
    $imageInfo = null;
    $categoryImageDirectory = "";
    $directoryCreated = false;

    /* --------------------------------
       IMAGE REQUIRED
    -------------------------------- */

    $hasImage = (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
    );

    if (!$hasImage) {

        $errors[] = "Category image is required.";
    } else {

        $image = $_FILES["image"];

        /* --------------------------------
           UPLOAD ERROR
        -------------------------------- */

        if ($image["error"] !== UPLOAD_ERR_OK) {

            $errors[] =
                "There was a problem uploading the image.";
        } else {

            /* --------------------------------
               MAXIMUM FILE SIZE
               5 MB
            -------------------------------- */

            $maxFileSize = 5 * 1024 * 1024;

            if ($image["size"] > $maxFileSize) {

                $errors[] =
                    "Image size must not exceed 5 MB.";
            }

            /* --------------------------------
               VERIFY ACTUAL IMAGE
            -------------------------------- */

            if (empty($errors)) {

                $imageInfo = @getimagesize(
                    $image["tmp_name"]
                );

                if ($imageInfo === false) {

                    $errors[] =
                        "Uploaded file must be a valid image.";
                } else {

                    $allowedMimeTypes = [
                        "image/jpeg" => "jpg",
                        "image/png"  => "png",
                        "image/webp" => "webp"
                    ];

                    if (
                        !isset(
                            $allowedMimeTypes[$imageInfo["mime"]]
                        )
                    ) {
                        $errors[] =
                            "Only JPG, PNG and WebP images are allowed.";
                    }
                }
            }
        }
    }

    /* --------------------------------
       CATEGORY IMAGE DIRECTORY
       Derived entirely from DB slug.
    -------------------------------- */

    if (
        empty($errors) &&
        $hasImage
    ) {

        $baseImageDirectory = "../../assets/images/";

        $categoryImageDirectory =
            $baseImageDirectory .
            $slug .
            "/";

        /* --------------------------------
           CREATE CATEGORY FOLDER
        -------------------------------- */

        if (!is_dir($categoryImageDirectory)) {

            if (
                !mkdir(
                    $categoryImageDirectory,
                    0755,
                    true
                )
            ) {
                $errors[] =
                    "Failed to create the category image directory.";
            } else {
                $directoryCreated = true;
            }
        } elseif (!is_writable($categoryImageDirectory)) {

            $errors[] =
                "The category image directory is not writable.";
        }
    }

    /* --------------------------------
       SAVE IMAGE
       No random filename.
       The uploaded image's safe name is used.
    -------------------------------- */

    if (
        empty($errors) &&
        $hasImage
    ) {

        $extensionMap = [
            "image/jpeg" => "jpg",
            "image/png"  => "png",
            "image/webp" => "webp"
        ];

        $extension =
            $extensionMap[$imageInfo["mime"]];

        $fileName = createImageFileName(
            $image["name"],
            $extension
        );

        $imageTarget =
            $categoryImageDirectory .
            $fileName;

        $imagePath =
            "assets/images/" .
            $slug .
            "/" .
            $fileName;

        /* --------------------------------
           HANDLE EXISTING IMAGE
           If the exact image file already
           exists, do not create a duplicate.
        -------------------------------- */

        if (file_exists($imageTarget)) {

            $existingImageHash = @hash_file(
                "sha256",
                $imageTarget
            );

            $uploadedImageHash = @hash_file(
                "sha256",
                $image["tmp_name"]
            );

            if (
                $existingImageHash !== false &&
                $uploadedImageHash !== false &&
                hash_equals(
                    $existingImageHash,
                    $uploadedImageHash
                )
            ) {

                // Same image already exists; reuse it.
                $imageUploaded = true;
                $imageSavedByThisRequest = false;
            } else {

                $errors[] =
                    "An image with the name \"" .
                    $fileName .
                    "\" already exists in this category folder.";
            }
        } else {

            if (
                !move_uploaded_file(
                    $image["tmp_name"],
                    $imageTarget
                )
            ) {

                $errors[] =
                    "Failed to save the uploaded image.";
            } else {

                $imageUploaded = true;
                $imageSavedByThisRequest = true;
            }
        }
    }

    /* --------------------------------
       INSERT CATEGORY
    -------------------------------- */

    if (empty($errors)) {

        if (!$imageUploaded) {

            $errors[] =
                "Category image could not be saved.";
        } else {

            $insertSql = "
                INSERT INTO categories (
                    name,
                    slug,
                    image
                )
                VALUES (?, ?, ?)
            ";

            $insertStmt =
                $conn->prepare(
                    $insertSql
                );

            if (!$insertStmt) {

                if (
                    $imageSavedByThisRequest &&
                    $imageTarget !== "" &&
                    is_file($imageTarget)
                ) {
                    @unlink($imageTarget);
                }

                if (
                    $directoryCreated &&
                    is_dir($categoryImageDirectory)
                ) {
                    @rmdir($categoryImageDirectory);
                }

                $errors[] =
                    "Failed to prepare category insert query.";
            } else {

                $insertStmt->bind_param(
                    "sss",
                    $name,
                    $slug,
                    $imagePath
                );

                if (
                    !$insertStmt->execute()
                ) {

                    /*
                     * Only remove an image that this request
                     * created. Existing reused images stay safe.
                     */
                    if (
                        $imageSavedByThisRequest &&
                        is_file($imageTarget)
                    ) {
                        @unlink($imageTarget);
                    }

                    if (
                        $directoryCreated &&
                        is_dir($categoryImageDirectory)
                    ) {
                        @rmdir($categoryImageDirectory);
                    }

                    $errors[] =
                        "Failed to add category: " .
                        $insertStmt->error;
                } else {

                    $insertStmt->close();

                    /* --------------------------------
                       SUCCESS
                       POST REDIRECT GET
                    -------------------------------- */

                    header(
                        "Location: categories.php?added=1"
                    );
                    exit;
                }
            }
        }
    }
}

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
        content="Add a new food category to RoKo Foodies Admin">

    <title>
        Add Category - RoKo Foodies Admin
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

    <link
        rel="stylesheet"
        href="../../assets/css/add_category.css">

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

                    <a href="../dishes/dishes.php">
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

            <!-- BACK LINK -->

            <a
                href="categories.php"
                class="category-back-link">

                <i class="fa-solid fa-arrow-left"></i>

                <span>
                    Back to Categories
                </span>

            </a>

            <!-- PAGE HEADER -->

            <div class="admin-page-header">

                <div>

                    <h1>
                        Add Category
                    </h1>

                    <p>
                        Create a new food category for your menu.
                    </p>

                </div>

            </div>

            <!-- ERROR MESSAGES -->

            <?php if (!empty($errors)): ?>

                <div class="form-alert form-alert-error">

                    <div class="form-alert-icon">

                        <i class="fa-solid fa-circle-exclamation"></i>

                    </div>

                    <div>

                        <strong>
                            Please fix the following:
                        </strong>

                        <ul>

                            <?php foreach ($errors as $error): ?>

                                <li>

                                    <?= htmlspecialchars(
                                        $error,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                </div>

            <?php endif; ?>

            <!-- =================================
                 ADD CATEGORY CARD
            ================================== -->

            <section class="category-form-card">

                <form
                    action="add_category.php"
                    method="POST"
                    enctype="multipart/form-data"
                    class="category-form">

                    <!-- CATEGORY INFORMATION -->

                    <div class="form-section">

                        <div class="form-section-header">

                            <h2>

                                <i class="fa-solid fa-layer-group"></i>

                                Category Information

                            </h2>

                            <p>
                                Enter the basic information for this category.
                            </p>

                        </div>

                        <!-- CATEGORY NAME -->

                        <div class="form-group">

                            <label for="name">

                                Category Name

                                <span class="required">
                                    *
                                </span>

                            </label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?= htmlspecialchars(
                                            $name,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>"
                                placeholder="e.g. Pizza"
                                maxlength="100"
                                required>

                            <small>
                                Maximum 100 characters.
                            </small>

                        </div>

                    </div>

                    <!-- CATEGORY IMAGE -->

                    <div class="form-section">

                        <div class="form-section-header">

                            <h2>

                                <i class="fa-solid fa-image"></i>

                                Category Image

                            </h2>

                            <p>
                                Upload an image representing this category.
                            </p>

                        </div>

                        <div class="image-upload-box">

                            <label
                                for="image"
                                class="image-upload-label">

                                <div class="image-upload-icon">

                                    <i class="fa-solid fa-cloud-arrow-up"></i>

                                </div>

                                <strong>
                                    Choose Category Image
                                </strong>

                                <span>
                                    JPG, PNG or WebP
                                </span>

                                <span>
                                    Maximum 5 MB
                                </span>

                            </label>

                            <input
                                type="file"
                                id="image"
                                name="image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                required>

                            <div
                                id="image-preview"
                                class="image-preview">
                            </div>

                        </div>

                    </div>

                    <!-- FORM ACTIONS -->

                    <div class="form-actions">

                        <a
                            href="categories.php"
                            class="cancel-btn">

                            <i class="fa-solid fa-xmark"></i>

                            Cancel

                        </a>

                        <button
                            type="submit"
                            class="save-dish-btn colored-btn">

                            <i class="fa-solid fa-plus"></i>

                            Add Category

                        </button>

                    </div>

                </form>

            </section>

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

    <!-- =================================
         JAVASCRIPT
    ================================== -->

    <script>
        const imageInput =
            document.getElementById("image");

        const imagePreview =
            document.getElementById("image-preview");

        if (
            imageInput &&
            imagePreview
        ) {

            imageInput.addEventListener(
                "change",
                function() {

                    imagePreview.innerHTML = "";

                    if (
                        !this.files ||
                        !this.files[0]
                    ) {
                        return;
                    }

                    const file =
                        this.files[0];

                    const allowedTypes = [
                        "image/jpeg",
                        "image/png",
                        "image/webp"
                    ];

                    if (
                        !allowedTypes.includes(
                            file.type
                        )
                    ) {
                        return;
                    }

                    const reader =
                        new FileReader();

                    reader.onload =
                        function(event) {

                            const img =
                                document.createElement(
                                    "img"
                                );

                            img.src =
                                event.target.result;

                            img.alt =
                                "Category image preview";

                            imagePreview.appendChild(
                                img
                            );
                        };

                    reader.readAsDataURL(file);

                }
            );
        }
    </script>


<script src="../../assets/js/common.js" defer></script>
</body>

</html>