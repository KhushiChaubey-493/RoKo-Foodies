<?php

session_start();
require_once "../../backend/database.php";

/* =========================================================
   ADMIN ACCESS
========================================================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../../index.php");
    exit;
}

/* =========================================================
   DISH ID
========================================================= */

$dishId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$dishId) {
    header("Location: dishes.php");
    exit;
}

$name = "";
$description = "";
$price = "";
$rating = "";
$categoryId = 0;
$isAvailable = 1;
$currentImage = "";
$errors = [];

/* =========================================================
   GET DISH
========================================================= */

$dishStmt = $conn->prepare(
    "SELECT id, category_id, name, description, price, image, rating, is_available
     FROM dishes
     WHERE id = ?
     LIMIT 1"
);

if (!$dishStmt) {
    http_response_code(500);
    exit("Failed to prepare dish query.");
}

$dishStmt->bind_param("i", $dishId);

if (!$dishStmt->execute()) {
    $dishStmt->close();
    http_response_code(500);
    exit("Failed to retrieve dish.");
}

$dishResult = $dishStmt->get_result();

if (!$dishResult || $dishResult->num_rows === 0) {
    $dishStmt->close();
    header("Location: dishes.php");
    exit;
}

$dish = $dishResult->fetch_assoc();
$dishStmt->close();

$name = trim((string)($dish["name"] ?? ""));
$description = trim((string)($dish["description"] ?? ""));
$price = $dish["price"] ?? "";
$rating = $dish["rating"] ?? "";
$categoryId = (int)($dish["category_id"] ?? 0);
$currentImage = trim((string)($dish["image"] ?? ""));
$isAvailable = (int)($dish["is_available"] ?? 0);

/* =========================================================
   GET CATEGORIES
========================================================= */

$categories = [];

$categoryStmt = $conn->prepare(
    "SELECT id, name, slug
     FROM categories
     ORDER BY id ASC"
);

if (!$categoryStmt) {
    http_response_code(500);
    exit("Failed to prepare categories query.");
}

if (!$categoryStmt->execute()) {
    $categoryStmt->close();
    http_response_code(500);
    exit("Failed to retrieve categories.");
}

$categoryResult = $categoryStmt->get_result();

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

$categoryStmt->close();

/* =========================================================
   HELPERS
========================================================= */

function getSafeDishFileName(string $dishName, int $dishId, string $extension): string
{
    $base = preg_replace('/[^a-zA-Z0-9]+/', '-', trim($dishName));
    $base = trim((string)$base, '-');
    $base = strtolower($base);

    if ($base === '') {
        $base = "dish-" . $dishId;
    }

    return $base . "." . $extension;
}

function deleteDishImageIfUnused(mysqli $conn, string $relativePath, int $dishId): void
{
    $relativePath = ltrim(str_replace("\\", "/", $relativePath), "/");

    if (!str_starts_with($relativePath, "assets/images/")) {
        return;
    }

    $projectRoot = dirname(__DIR__, 2);
    $fullPath = $projectRoot . DIRECTORY_SEPARATOR .
        str_replace("/", DIRECTORY_SEPARATOR, $relativePath);

    if (!is_file($fullPath)) {
        return;
    }

    /* Do not delete a file used by another dish. */
    $dishUsageStmt = $conn->prepare(
        "SELECT COUNT(*) AS usage_count
         FROM dishes
         WHERE image = ? AND id != ?"
    );

    if (!$dishUsageStmt) {
        return;
    }

    $dishUsageStmt->bind_param("si", $relativePath, $dishId);

    if (!$dishUsageStmt->execute()) {
        $dishUsageStmt->close();
        return;
    }

    $usageResult = $dishUsageStmt->get_result();
    $usageRow = $usageResult ? $usageResult->fetch_assoc() : null;
    $dishUsageStmt->close();

    if ((int)($usageRow["usage_count"] ?? 0) > 0) {
        return;
    }

    /* Protect category images because a dish image may also be a category image. */
    $categoryUsageStmt = $conn->prepare(
        "SELECT COUNT(*) AS usage_count
         FROM categories
         WHERE image = ?"
    );

    if (!$categoryUsageStmt) {
        return;
    }

    $categoryUsageStmt->bind_param("s", $relativePath);

    if (!$categoryUsageStmt->execute()) {
        $categoryUsageStmt->close();
        return;
    }

    $categoryUsageResult = $categoryUsageStmt->get_result();
    $categoryUsageRow = $categoryUsageResult
        ? $categoryUsageResult->fetch_assoc()
        : null;
    $categoryUsageStmt->close();

    if ((int)($categoryUsageRow["usage_count"] ?? 0) > 0) {
        return;
    }

    @unlink($fullPath);
}

/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $postedDishId = filter_input(
        INPUT_POST,
        "dish_id",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (!$postedDishId || $postedDishId !== $dishId) {
        $errors[] = "Invalid dish request.";
    }

    $name = trim((string)($_POST["name"] ?? ""));
    $description = trim((string)($_POST["description"] ?? ""));
    $price = trim((string)($_POST["price"] ?? ""));
    $rating = trim((string)($_POST["rating"] ?? ""));
    $categoryId = (int)($_POST["category_id"] ?? 0);
    $isAvailable = isset($_POST["is_available"]) ? 1 : 0;

    /* ---------------- Basic validation ---------------- */

    if ($name === "") {
        $errors[] = "Dish name is required.";
    } elseif (mb_strlen($name) < 2) {
        $errors[] = "Dish name must contain at least 2 characters.";
    } elseif (mb_strlen($name) > 100) {
        $errors[] = "Dish name must not exceed 100 characters.";
    }

    if ($description === "") {
        $errors[] = "Dish description is required.";
    } elseif (mb_strlen($description) > 500) {
        $errors[] = "Dish description must not exceed 500 characters.";
    }

    if ($price === "") {
        $errors[] = "Price is required.";
    } elseif (!is_numeric($price)) {
        $errors[] = "Price must be a valid number.";
    } elseif ((float)$price <= 0) {
        $errors[] = "Price must be greater than 0.";
    } elseif ((float)$price > 999999.99) {
        $errors[] = "Price is too large.";
    }

    if ($rating === "") {
        $errors[] = "Rating is required.";
    } elseif (!is_numeric($rating)) {
        $errors[] = "Rating must be a valid number.";
    } elseif ((float)$rating < 0 || (float)$rating > 5) {
        $errors[] = "Rating must be between 0 and 5.";
    }

    /* ---------------- Category validation ---------------- */

    $selectedCategoryName = "";
    $selectedCategorySlug = "";

    if (empty($errors)) {
        $selectedCategoryStmt = $conn->prepare(
            "SELECT id, name, slug
             FROM categories
             WHERE id = ?
             LIMIT 1"
        );

        if (!$selectedCategoryStmt) {
            $errors[] = "Failed to validate the selected category.";
        } else {
            $selectedCategoryStmt->bind_param("i", $categoryId);

            if (!$selectedCategoryStmt->execute()) {
                $errors[] = "Failed to validate the selected category.";
            } else {
                $selectedCategoryResult = $selectedCategoryStmt->get_result();

                if (!$selectedCategoryResult || $selectedCategoryResult->num_rows === 0) {
                    $errors[] = "Selected category does not exist.";
                } else {
                    $selectedCategory = $selectedCategoryResult->fetch_assoc();
                    $selectedCategoryName = trim(
                        (string)($selectedCategory["name"] ?? "")
                    );
                    $selectedCategorySlug = trim(
                        (string)($selectedCategory["slug"] ?? "")
                    );
                }
            }

            $selectedCategoryStmt->close();
        }
    }

    /* ---------------- Image handling ---------------- */

    $newImagePath = $currentImage;
    $newImageTarget = "";
    $newImageUploaded = false;
    $replacedCurrentImage = false;
    $currentImageBackup = "";

    $hasNewImage = isset($_FILES["image"])
        && (int)$_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE;

    /*
     * No new image:
     * keep the existing image exactly as it is.
     */
    if (empty($errors) && $hasNewImage) {
        $image = $_FILES["image"];
        $mimeType = "";

        if ((int)$image["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "There was a problem uploading the image.";
        } elseif ((int)$image["size"] > 5 * 1024 * 1024) {
            $errors[] = "Image size must not exceed 5 MB.";
        } elseif (!is_uploaded_file($image["tmp_name"])) {
            $errors[] = "Invalid image upload.";
        }

        if (empty($errors)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string)$finfo->file($image["tmp_name"]);

            if (!in_array(
                $mimeType,
                ["image/jpeg", "image/png", "image/webp"],
                true
            )) {
                $errors[] = "Only JPG, PNG and WebP images are allowed.";
            }
        }

        if (empty($errors) && @getimagesize($image["tmp_name"]) === false) {
            $errors[] = "Uploaded file must be a valid image.";
        }

        if (empty($errors) && $selectedCategorySlug === "") {
            $errors[] = "Selected category has an invalid slug.";
        }

        if (empty($errors)) {
            /*
             * The DB slug is the authoritative folder name.
             * Example:
             * Italian Food -> italian-food
             * assets/images/italian-food/
             */
            $safeCategorySlug = strtolower($selectedCategorySlug);

            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $safeCategorySlug)) {
                $errors[] = "Selected category has an invalid image folder slug.";
            }
        }

        if (empty($errors)) {
            $projectRoot = dirname(__DIR__, 2);

            $uploadDirectory = $projectRoot
                . DIRECTORY_SEPARATOR . "assets"
                . DIRECTORY_SEPARATOR . "images"
                . DIRECTORY_SEPARATOR . $safeCategorySlug;

            $uploadDirectoryRelative = "assets/images/" . $safeCategorySlug;

            /*
             * Hash comparison is used instead of trusting the browser filename.
             * If the exact image already exists in this category folder,
             * reuse that file and do not create another copy.
             */
            $uploadedHash = @hash_file("sha256", $image["tmp_name"]);
            $existingImageRelativePath = "";

            if ($uploadedHash === false) {
                $errors[] = "Unable to verify the selected image.";
            } elseif (is_dir($uploadDirectory)) {
                $directoryFiles = scandir($uploadDirectory);

                if ($directoryFiles === false) {
                    $errors[] = "Unable to read the dish image folder.";
                } else {
                    foreach ($directoryFiles as $existingFileName) {
                        if ($existingFileName === "." || $existingFileName === "..") {
                            continue;
                        }

                        $existingFullPath =
                            $uploadDirectory . DIRECTORY_SEPARATOR . $existingFileName;

                        if (!is_file($existingFullPath)) {
                            continue;
                        }

                        $existingMime = @mime_content_type($existingFullPath);

                        if ($existingMime !== $mimeType) {
                            continue;
                        }

                        $existingHash = @hash_file("sha256", $existingFullPath);

                        if (
                            $existingHash !== false
                            && hash_equals($existingHash, $uploadedHash)
                        ) {
                            $existingImageRelativePath =
                                $uploadDirectoryRelative . "/" . $existingFileName;
                            break;
                        }
                    }
                }
            }

            if (
                empty($errors)
                && $existingImageRelativePath !== ""
            ) {
                /* Existing exact image found -> reuse it. */
                $newImagePath = $existingImageRelativePath;
            }

            /*
             * No matching image exists.
             *
             * For edit_dish, the category image folder may be missing.
             * In that case create it, then save the new image using the
             * current dish name.
             */
            if (
                empty($errors)
                && $existingImageRelativePath === ""
            ) {
                if (!is_dir($uploadDirectory)) {
                    if (
                        !mkdir($uploadDirectory, 0755, true)
                        && !is_dir($uploadDirectory)
                    ) {
                        $errors[] = "Failed to create the dish image directory.";
                    }
                }
            }

            if (
                empty($errors)
                && $existingImageRelativePath === ""
            ) {
                $extensionMap = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
                    "image/webp" => "webp"
                ];

                $extension = $extensionMap[$mimeType] ?? "";

                if ($extension === "") {
                    $errors[] = "Unsupported image format.";
                } else {
                    $newFileName = getSafeDishFileName(
                        $name,
                        $dishId,
                        $extension
                    );

                    $newImageTarget =
                        $uploadDirectory . DIRECTORY_SEPARATOR . $newFileName;

                    if (is_file($newImageTarget)) {
                        /*
                         * Same filename already exists. If it is this dish's
                         * current image, allow replacement when no other dish
                         * or category references that file. This fixes the
                         * normal "edit dish + choose a new image + keep same
                         * dish name" case without creating random filenames.
                         */
                        $targetRelativePath =
                            $uploadDirectoryRelative . "/" . $newFileName;

                        $normalizedCurrentImage = ltrim(
                            str_replace("\\", "/", $currentImage),
                            "/"
                        );

                        $existingHash = @hash_file(
                            "sha256",
                            $newImageTarget
                        );

                        if (
                            $existingHash !== false
                            && hash_equals($existingHash, $uploadedHash)
                        ) {
                            $newImagePath = $targetRelativePath;
                        } elseif ($normalizedCurrentImage === $targetRelativePath) {
                            $canReplaceCurrentImage = true;

                            $dishUsageStmt = $conn->prepare(
                                "SELECT COUNT(*) AS usage_count
                                 FROM dishes
                                 WHERE image = ? AND id != ?"
                            );

                            if (!$dishUsageStmt) {
                                $canReplaceCurrentImage = false;
                            } else {
                                $dishUsageStmt->bind_param(
                                    "si",
                                    $targetRelativePath,
                                    $dishId
                                );

                                if (!$dishUsageStmt->execute()) {
                                    $canReplaceCurrentImage = false;
                                } else {
                                    $usageResult = $dishUsageStmt->get_result();
                                    $usageRow = $usageResult
                                        ? $usageResult->fetch_assoc()
                                        : null;

                                    if ((int)($usageRow["usage_count"] ?? 0) > 0) {
                                        $canReplaceCurrentImage = false;
                                    }
                                }

                                $dishUsageStmt->close();
                            }

                            if ($canReplaceCurrentImage) {
                                $categoryUsageStmt = $conn->prepare(
                                    "SELECT COUNT(*) AS usage_count
                                     FROM categories
                                     WHERE image = ?"
                                );

                                if (!$categoryUsageStmt) {
                                    $canReplaceCurrentImage = false;
                                } else {
                                    $categoryUsageStmt->bind_param(
                                        "s",
                                        $targetRelativePath
                                    );

                                    if (!$categoryUsageStmt->execute()) {
                                        $canReplaceCurrentImage = false;
                                    } else {
                                        $categoryUsageResult = $categoryUsageStmt->get_result();
                                        $categoryUsageRow = $categoryUsageResult
                                            ? $categoryUsageResult->fetch_assoc()
                                            : null;

                                        if ((int)($categoryUsageRow["usage_count"] ?? 0) > 0) {
                                            $canReplaceCurrentImage = false;
                                        }
                                    }

                                    $categoryUsageStmt->close();
                                }
                            }

                            if ($canReplaceCurrentImage) {
                                $currentImageBackup =
                                    $newImageTarget . ".backup-" . $dishId;

                                if (is_file($currentImageBackup)) {
                                    @unlink($currentImageBackup);
                                }

                                if (!@copy($newImageTarget, $currentImageBackup)) {
                                    $errors[] =
                                        "Failed to prepare the current image for replacement.";
                                } elseif (!move_uploaded_file(
                                    $image["tmp_name"],
                                    $newImageTarget
                                )) {
                                    @unlink($currentImageBackup);
                                    $currentImageBackup = "";
                                    $errors[] = "Failed to save the uploaded image.";
                                } else {
                                    $newImagePath = $targetRelativePath;
                                    $newImageUploaded = true;
                                    $replacedCurrentImage = true;
                                }
                            } else {
                                $errors[] =
                                    "The current dish image is also used elsewhere. Please choose an existing image or change the dish name before uploading a different image.";
                            }
                        } else {
                            $errors[] =
                                "An image with this dish name already exists in the selected category folder. Please rename the dish or use the existing image.";
                        }
                    } elseif (
                        !move_uploaded_file(
                            $image["tmp_name"],
                            $newImageTarget
                        )
                    ) {
                        $errors[] = "Failed to save the uploaded image.";
                    } else {
                        $newImageUploaded = true;
                        $newImagePath =
                            $uploadDirectoryRelative . "/" . $newFileName;
                    }
                }
            }
        }
    }

    /* ---------------- Update database ---------------- */

    if (empty($errors)) {
        $priceValue = (float)$price;
        $ratingValue = (float)$rating;

        $updateStmt = $conn->prepare(
            "UPDATE dishes
             SET category_id = ?,
                 name = ?,
                 description = ?,
                 price = ?,
                 image = ?,
                 rating = ?,
                 is_available = ?
             WHERE id = ?
             LIMIT 1"
        );

        if (!$updateStmt) {
            if ($replacedCurrentImage && $currentImageBackup !== "" && is_file($currentImageBackup)) {
                @unlink($newImageTarget);
                @rename($currentImageBackup, $newImageTarget);
            } elseif (
                $newImageUploaded
                && $newImageTarget !== ""
                && is_file($newImageTarget)
            ) {
                @unlink($newImageTarget);
            }

            $errors[] = "Failed to prepare dish update query.";
        } else {
            $updateStmt->bind_param(
                "issdsdii",
                $categoryId,
                $name,
                $description,
                $priceValue,
                $newImagePath,
                $ratingValue,
                $isAvailable,
                $dishId
            );

            if (!$updateStmt->execute()) {
                if ($replacedCurrentImage && $currentImageBackup !== "" && is_file($currentImageBackup)) {
                    @unlink($newImageTarget);
                    @rename($currentImageBackup, $newImageTarget);
                } elseif (
                    $newImageUploaded
                    && $newImageTarget !== ""
                    && is_file($newImageTarget)
                ) {
                    @unlink($newImageTarget);
                }

                $errors[] = "Failed to update dish: " . $updateStmt->error;
                $updateStmt->close();
            } else {
                $updateStmt->close();

                /*
                 * Only delete the old physical file when we actually created
                 * a new physical image. Reused images must never cause deletion.
                 */
                if (
                    $newImageUploaded
                    && $currentImage !== ""
                    && $currentImage !== $newImagePath
                ) {
                    deleteDishImageIfUnused(
                        $conn,
                        $currentImage,
                        $dishId
                    );
                }

                if ($replacedCurrentImage && $currentImageBackup !== "" && is_file($currentImageBackup)) {
                    @unlink($currentImageBackup);
                }

                header("Location: dishes.php?updated=1&id=" . (int)$dishId);
                exit;
            }
        }
    }
}

?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Dish - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/edit_dish.css">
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
                <li><a href="../../index.php">View Website</a></li>
                <li><a href="../../logout.php" class="colored-btn">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="edit-dish-main">
        <div class="edit-dish-container">
            <a href="dishes.php" class="edit-dish-back">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Dishes
            </a>

            <div class="edit-dish-header">
                <div>
                    <h1>Edit Dish</h1>
                    <p>Update the information and availability of this dish.</p>
                </div>
                <span class="edit-dish-id">Dish #<?= (int)$dishId ?></span>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="form-alert form-alert-error">
                    <div class="form-alert-icon">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>
                    <div>
                        <strong>Please fix the following:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <section class="edit-dish-card">
                <form action="edit_dish.php?id=<?= (int)$dishId ?>" method="POST" enctype="multipart/form-data" class="edit-dish-form">
                    <input type="hidden" name="dish_id" value="<?= (int)$dishId ?>">

                    <div class="form-section">
                        <div class="form-section-header">
                            <h2>
                                <i class="fa-solid fa-utensils"></i>
                                Dish Information
                            </h2>
                            <p>Update the basic information for this dish.</p>
                        </div>

                        <div class="form-group">
                            <label for="name">Dish Name <span class="required">*</span></label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>" placeholder="e.g. Cheese Burst Pizza" maxlength="100" required>
                            <small>Maximum 100 characters.</small>
                        </div>

                        <div class="form-group">
                            <label for="description">Description <span class="required">*</span></label>
                            <textarea id="description" name="description" rows="4" maxlength="500" placeholder="Describe the dish..." required><?= htmlspecialchars($description, ENT_QUOTES, "UTF-8") ?></textarea>
                            <small>Maximum 500 characters.</small>
                        </div>

                        <div class="form-group">
                            <label for="category_id">Category <span class="required">*</span></label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int)$category["id"] ?>" <?= (int)$categoryId === (int)$category["id"] ? "selected" : "" ?>>
                                        <?= htmlspecialchars($category["name"], ENT_QUOTES, "UTF-8") ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="price">Price <span class="required">*</span></label>
                                <div class="input-with-icon">
                                    <span class="input-prefix">₹</span>
                                    <input type="number" id="price" name="price" value="<?= htmlspecialchars($price, ENT_QUOTES, "UTF-8") ?>" placeholder="250.00" min="0.01" max="999999.99" step="0.01" required>
                                </div>
                                <small>Enter the selling price in INR.</small>
                            </div>

                            <div class="form-group">
                                <label for="rating">Rating <span class="required">*</span></label>
                                <div class="input-with-icon">
                                    <span class="input-prefix rating-prefix">
                                        <i class="fa-solid fa-star"></i>
                                    </span>
                                    <input type="number" id="rating" name="rating" value="<?= htmlspecialchars($rating, ENT_QUOTES, "UTF-8") ?>" placeholder="4.5" min="0" max="5" step="0.1" required>
                                </div>
                                <small>Rating must be between 0 and 5.</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-header">
                            <h2>
                                <i class="fa-solid fa-image"></i>
                                Dish Image
                            </h2>
                            <p>Keep the existing image or upload a new one.</p>
                        </div>

                        <?php if ($currentImage !== ""): ?>
                            <div class="current-image-box">
                                <div class="current-image-content">
                                    <img src="../../<?= htmlspecialchars($currentImage, ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>" class="current-dish-image">
                                    <div>
                                        <strong>Current Image</strong>
                                        <span>This image will remain unchanged unless you upload a new one.</span>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="image-upload-box">
                            <label for="image" class="image-upload-label">
                                <div class="image-upload-icon">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <strong>Choose New Dish Image</strong>
                                <span>JPG, PNG or WebP</span>
                                <span>Maximum 5 MB</span>
                            </label>

                            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                            <div id="image-preview" class="image-preview"></div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-header">
                            <h2>
                                <i class="fa-solid fa-toggle-on"></i>
                                Availability
                            </h2>
                            <p>Control whether customers can order this dish.</p>
                        </div>

                        <label class="availability-option">
                            <input type="checkbox" name="is_available" value="1" <?= $isAvailable === 1 ? "checked" : "" ?>>
                            <span class="availability-check">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            <span class="availability-text">
                                <strong>Available for customers</strong>
                                <small>Uncheck this if the dish should temporarily be unavailable.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <a href="dishes.php" class="cancel-btn">
                            <i class="fa-solid fa-xmark"></i>
                            Cancel
                        </a>
                        <button type="submit" class="save-dish-btn colored-btn">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Changes
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <footer>
        <div class="footer-container">
            <div class="footer-box">
                <h3>RoKo Foodies Admin</h3>
                <p>Manage restaurant dishes and menu operations.</p>
            </div>

            <div class="footer-box">
                <h3>Quick Links</h3>
                <a href="../index.php">Dashboard</a>
                <a href="../orders/orders.php">Orders</a>
                <a href="../customers/customers.php">Customers</a>
                <a href="dishes.php">Dishes</a>
            </div>

            <div class="footer-box">
                <h3>Customer Website</h3>
                <a href="../../menu.php">Menu</a>
                <a href="../../cart.php">Cart</a>
                <a href="../../orders.php">My Orders</a>
            </div>

            <div class="footer-box">
                <h3>Admin Account</h3>
                <p>
                    <i class="fa-solid fa-user-shield"></i>
                    <?= htmlspecialchars($_SESSION["user_name"] ?? "Admin", ENT_QUOTES, "UTF-8") ?>
                </p>

                <?php if (isset($_SESSION["user_email"])): ?>
                    <p>
                        <i class="fa-solid fa-envelope"></i>
                        <?= htmlspecialchars($_SESSION["user_email"], ENT_QUOTES, "UTF-8") ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        const imageInput = document.getElementById("image");
        const imagePreview = document.getElementById("image-preview");

        if (imageInput && imagePreview) {
            imageInput.addEventListener("change", function() {
                imagePreview.innerHTML = "";

                if (!this.files || !this.files[0]) {
                    return;
                }

                const file = this.files[0];
                const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

                if (!allowedTypes.includes(file.type)) {
                    alert("Please select a JPG, PNG or WebP image.");
                    this.value = "";
                    return;
                }

                const maxSize = 5 * 1024 * 1024;

                if (file.size > maxSize) {
                    alert("Image size must not exceed 5 MB.");
                    this.value = "";
                    return;
                }

                const reader = new FileReader();

                reader.onload = function(event) {
                    const img = document.createElement("img");
                    img.src = event.target.result;
                    img.alt = "New dish image preview";
                    imagePreview.appendChild(img);
                };

                reader.readAsDataURL(file);
            });
        }
    </script>

<script src="../../assets/js/common.js" defer></script>
</body>

</html>