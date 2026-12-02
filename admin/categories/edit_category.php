<?php

session_start();

require_once "../../backend/database.php";

/* =========================================================
   ADMIN ACCESS
========================================================= */

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

/* =========================================================
   CATEGORY ID
========================================================= */

$categoryId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$categoryId) {
    header("Location: categories.php");
    exit;
}

/* =========================================================
   HELPERS
========================================================= */

function createCategorySlug(string $name): string
{
    $slug = trim($name);

    if (function_exists("iconv")) {
        $converted = @iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $slug);
        if ($converted !== false) {
            $slug = $converted;
        }
    }

    $slug = strtolower($slug);
    $slug = preg_replace("/[^a-z0-9]+/", "-", $slug);
    return trim($slug, "-");
}

function isAllowedCategoryImage(string $path): bool
{
    $path = ltrim(str_replace("\\", "/", trim($path)), "/");

    return $path !== ""
        && !preg_match("#^https?://#i", $path)
        && !str_starts_with($path, "//")
        && str_starts_with($path, "assets/images/");
}

function getCategoryImageDirectory(string $projectRoot, string $slug): string
{
    return $projectRoot
        . DIRECTORY_SEPARATOR
        . "assets"
        . DIRECTORY_SEPARATOR
        . "images"
        . DIRECTORY_SEPARATOR
        . $slug;
}

function getCategoryImageRelativeDirectory(string $slug): string
{
    return "assets/images/" . $slug;
}

/* =========================================================
   PROJECT ROOT
========================================================= */

$projectRoot = dirname(__DIR__, 2);

/* =========================================================
   GET CURRENT CATEGORY
========================================================= */

$stmt = $conn->prepare(
    "SELECT id, name, slug, image, created_at
     FROM categories
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit("Failed to prepare category query.");
}

$stmt->bind_param("i", $categoryId);

if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    exit("Failed to retrieve category.");
}

$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    header("Location: categories.php");
    exit;
}

$category = $result->fetch_assoc();
$stmt->close();

$name = trim((string)($category["name"] ?? ""));
$currentSlug = trim((string)($category["slug"] ?? ""));
$currentImage = trim((string)($category["image"] ?? ""));
$errors = [];

/*
 * If an older row somehow has no slug, derive one from its name.
 * Normal clean-database rows already have a slug.
 */
if ($currentSlug === "") {
    $currentSlug = createCategorySlug($name);
}

$newSlug = $currentSlug;

/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim((string)($_POST["name"] ?? ""));

    /* ---------------- Category name ---------------- */

    if ($name === "") {
        $errors[] = "Category name is required.";
    } elseif (mb_strlen($name) < 2) {
        $errors[] = "Category name must contain at least 2 characters.";
    } elseif (mb_strlen($name) > 100) {
        $errors[] = "Category name cannot exceed 100 characters.";
    }

    /* ---------------- Slug ----------------

       Slug is the category's storage identifier. It is intentionally
       kept stable when the display name is edited so existing image
       folders and dish image paths do not break.
    */

    $newSlug = $currentSlug;

    if ($newSlug === "") {
        $errors[] = "This category does not have a valid slug.";
    }

    /* ---------------- Duplicate name ---------------- */

    if (empty($errors)) {

        $duplicateStmt = $conn->prepare(
            "SELECT id
             FROM categories
             WHERE LOWER(name) = LOWER(?) AND id != ?
             LIMIT 1"
        );

        if (!$duplicateStmt) {
            $errors[] = "Failed to validate category name.";
        } else {

            $duplicateStmt->bind_param(
                "si",
                $name,
                $categoryId
            );

            if (!$duplicateStmt->execute()) {
                $errors[] = "Failed to validate category name.";
            } else {

                $duplicateResult = $duplicateStmt->get_result();

                if (
                    $duplicateResult &&
                    $duplicateResult->num_rows > 0
                ) {
                    $errors[] = "A category with this name already exists.";
                }
            }

            $duplicateStmt->close();
        }
    }

    /* =====================================================
       IMAGE CHANGE
    ===================================================== */

    $newImagePath = $currentImage;

    $hasNewImage = (
        isset($_FILES["image"]) &&
        (int)$_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
    );

    if (empty($errors) && $hasNewImage) {

        $file = $_FILES["image"];

        if ((int)$file["error"] !== UPLOAD_ERR_OK) {

            $errors[] = "There was a problem uploading the image.";
        } elseif ((int)$file["size"] > 5 * 1024 * 1024) {

            $errors[] = "Category image must be 5 MB or smaller.";
        } elseif (!is_uploaded_file($file["tmp_name"])) {

            $errors[] = "Invalid image upload.";
        }

        $mimeType = "";

        if (empty($errors)) {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string)$finfo->file($file["tmp_name"]);

            if (
                !in_array(
                    $mimeType,
                    ["image/jpeg", "image/png", "image/webp"],
                    true
                )
            ) {
                $errors[] =
                    "Only JPG, PNG and WebP images are allowed.";
            }
        }

        if (
            empty($errors) &&
            @getimagesize($file["tmp_name"]) === false
        ) {
            $errors[] =
                "Uploaded file must be a valid image.";
        }

        /*
         * Image changes are allowed only when the target category
         * folder already exists.
         *
         * The folder is derived from the category's existing slug.
         * We do NOT silently create missing folders from this page.
         */
        $categoryImageDirectory =
            getCategoryImageDirectory(
                $projectRoot,
                $currentSlug
            );

        $categoryImageRelativeDirectory =
            getCategoryImageRelativeDirectory(
                $currentSlug
            );

        if (empty($errors)) {

            if (!is_dir($categoryImageDirectory)) {

                $errors[] =
                    "The category image folder does not exist: "
                    . $categoryImageRelativeDirectory
                    . ". Image changes are not allowed.";
            } elseif (!is_readable($categoryImageDirectory)) {

                $errors[] =
                    "The category image folder cannot be read.";
            }
        }

        /*
         * Browser uploads are temporary files, so compare SHA-256
         * against files already present in the proper category folder.
         */
        if (empty($errors)) {

            $uploadedHash =
                @hash_file(
                    "sha256",
                    $file["tmp_name"]
                );

            if ($uploadedHash === false) {

                $errors[] =
                    "Unable to verify the selected image.";
            } else {

                $selectedExistingImage = "";

                $directoryFiles =
                    scandir(
                        $categoryImageDirectory
                    );

                if ($directoryFiles === false) {

                    $errors[] =
                        "Unable to read the category image folder.";
                } else {

                    foreach (
                        $directoryFiles
                        as $existingFileName
                    ) {

                        if (
                            $existingFileName === "." ||
                            $existingFileName === ".."
                        ) {
                            continue;
                        }

                        $existingFullPath =
                            $categoryImageDirectory
                            . DIRECTORY_SEPARATOR
                            . $existingFileName;

                        if (!is_file($existingFullPath)) {
                            continue;
                        }

                        $existingMime =
                            @mime_content_type(
                                $existingFullPath
                            );

                        if (
                            $existingMime !== $mimeType
                        ) {
                            continue;
                        }

                        $existingHash =
                            @hash_file(
                                "sha256",
                                $existingFullPath
                            );

                        if (
                            $existingHash !== false &&
                            hash_equals(
                                $existingHash,
                                $uploadedHash
                            )
                        ) {
                            $selectedExistingImage =
                                $existingFileName;
                            break;
                        }
                    }

                    if (
                        $selectedExistingImage === ""
                    ) {

                        $errors[] =
                            "The selected category image was not found in "
                            . $categoryImageRelativeDirectory
                            . ". Please choose an image that already exists in that folder.";
                    } else {

                        $newImagePath =
                            $categoryImageRelativeDirectory
                            . "/"
                            . $selectedExistingImage;
                    }
                }
            }
        }
    }

    /* =====================================================
       NO IMAGE CHANGE
    ===================================================== */

    /*
     * If the category name changes and the slug changes, we do not
     * silently rewrite the existing image path into a folder that
     * does not exist. The existing image remains unchanged.
     *
     * The slug is the stable folder key used by add_dish.php.
     */
    if (empty($errors)) {

        $updateStmt = $conn->prepare(
            "UPDATE categories
             SET name = ?, image = ?
             WHERE id = ?
             LIMIT 1"
        );

        if (!$updateStmt) {

            $errors[] =
                "Failed to prepare category update.";
        } else {

            $updateStmt->bind_param(
                "ssi",
                $name,
                $newImagePath,
                $categoryId
            );

            if (!$updateStmt->execute()) {

                $errors[] =
                    "Failed to update category.";

                $updateStmt->close();
            } else {

                $updateStmt->close();

                header(
                    "Location: categories.php?updated=1"
                );
                exit;
            }
        }
    }
}

/* =========================================================
   CURRENT IMAGE URL
========================================================= */

$currentImageUrl = "";

if ($currentImage !== "") {

    if (
        preg_match(
            "#^https?://#i",
            $currentImage
        )
    ) {

        $currentImageUrl =
            $currentImage;
    } elseif (
        str_starts_with(
            $currentImage,
            "//"
        )
    ) {

        $currentImageUrl =
            "https:" . $currentImage;
    } else {

        $currentImageUrl =
            "../../" .
            ltrim(
                $currentImage,
                "/"
            );
    }
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Edit category for RoKo Foodies Admin">

    <title>
        Edit Category - RoKo Foodies Admin
    </title>


    <!-- COMMON CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/common.css">


    <!-- ADMIN CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/admin.css">


    <!-- CATEGORY CSS -->

    <link
        rel="stylesheet"
        href="../../assets/css/edit_category.css">


    <!-- FONT AWESOME -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/responsive.css">


</head>


<body>


    <!-- =====================================================
         ADMIN HEADER
    ====================================================== -->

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


    <!-- =====================================================
         MAIN
    ====================================================== -->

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

                <h1>
                    Edit Category
                </h1>

                <p>
                    Update the information for this food category.
                </p>

            </div>


            <!-- =================================================
                 ERROR MESSAGES
            ================================================== -->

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


            <!-- =================================================
                 EDIT CATEGORY FORM
            ================================================== -->

            <section class="category-form-card">

                <form
                    action="edit_category.php?id=<?= $categoryId ?>"
                    method="POST"
                    enctype="multipart/form-data"
                    class="category-form">


                    <!-- =========================================
                         CATEGORY INFORMATION
                    ========================================== -->

                    <div class="form-section">

                        <div class="form-section-header">

                            <h2>

                                <i class="fa-solid fa-layer-group"></i>

                                <span>
                                    Category Information
                                </span>

                            </h2>

                            <p>
                                Update the basic information for this category.
                            </p>

                        </div>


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


                    <!-- =========================================
                         CATEGORY IMAGE
                    ========================================== -->

                    <div class="form-section">

                        <div class="form-section-header">

                            <h2>

                                <i class="fa-solid fa-image"></i>

                                <span>
                                    Category Image
                                </span>

                            </h2>

                            <p>
                                Replace the current image if required.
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
                                    Choose a new category image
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
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">


                            <!-- CURRENT IMAGE -->

                            <?php if ($currentImageUrl !== ""): ?>

                                <div class="current-image">

                                    <div class="current-image-header">

                                        <span>
                                            Current Image
                                        </span>

                                    </div>


                                    <img
                                        src="<?= htmlspecialchars(
                                                    $currentImageUrl,
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                        alt="<?= htmlspecialchars(
                                                    $name,
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>"
                                        loading="lazy">

                                </div>

                            <?php endif; ?>


                            <!-- NEW IMAGE PREVIEW -->

                            <div
                                id="image-preview"
                                class="image-preview">
                            </div>

                        </div>

                    </div>


                    <!-- =========================================
                         FORM ACTIONS
                    ========================================== -->

                    <div class="form-actions">

                        <a
                            href="categories.php"
                            class="cancel-btn">

                            <i class="fa-solid fa-xmark"></i>

                            <span>
                                Cancel
                            </span>

                        </a>


                        <button
                            type="submit"
                            class="save-dish-btn">

                            <i class="fa-solid fa-floppy-disk"></i>

                            <span>
                                Update Category
                            </span>

                        </button>

                    </div>

                </form>

            </section>

        </div>

    </main>


    <!-- =====================================================
         FOOTER
    ====================================================== -->

    <footer>

        <div class="footer-bottom">

            <p>
                © 2026 RoKo Foodies. All Rights Reserved.
            </p>

        </div>

    </footer>


    <!-- =====================================================
         IMAGE PREVIEW
    ====================================================== -->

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


                    const file =
                        this.files[0];


                    if (!file) {
                        return;
                    }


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


                    if (
                        file.size >
                        5 * 1024 * 1024
                    ) {

                        return;
                    }


                    const image =
                        document.createElement(
                            "img"
                        );


                    image.src =
                        URL.createObjectURL(
                            file
                        );


                    image.alt =
                        "New category image preview";


                    imagePreview.appendChild(
                        image
                    );

                }
            );
        }
    </script>



<script src="../../assets/js/common.js" defer></script>
</body>

</html>