<?php
session_start();
require_once "../../backend/database.php";

// Admin Login Check
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$name = "";
$description = "";
$price = "";
$rating = "";
$categoryId = "";
$isAvailable = 1;
$errors = [];
$categories = [];

// Load categories with their DB-driven slugs.
$categoryStmt = $conn->prepare("SELECT id, name, slug FROM categories ORDER BY id ASC");
if (!$categoryStmt) {
    die("Failed to prepare categories query.");
}

$categoryStmt->execute();
$categoryResult = $categoryStmt->get_result();

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

$categoryStmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $rating = trim($_POST["rating"] ?? "");
    $categoryId = (int)($_POST["category_id"] ?? 0);
    $isAvailable = isset($_POST["is_available"]) ? 1 : 0;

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

    $selectedCategory = null;
    $categorySlug = "";

    if ($categoryId <= 0) {
        $errors[] = "Please select a category.";
    } else {
        // Get the category slug directly from the database.
        $categoryCheckStmt = $conn->prepare(
            "SELECT id, name, slug FROM categories WHERE id = ? LIMIT 1"
        );

        if (!$categoryCheckStmt) {
            $errors[] = "Failed to validate category.";
        } else {
            $categoryCheckStmt->bind_param("i", $categoryId);
            $categoryCheckStmt->execute();
            $categoryCheckResult = $categoryCheckStmt->get_result();

            if ($categoryCheckResult->num_rows === 0) {
                $errors[] = "Selected category does not exist.";
            } else {
                $selectedCategory = $categoryCheckResult->fetch_assoc();
                $categorySlug = trim((string)$selectedCategory["slug"]);

                if ($categorySlug === "" || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $categorySlug)) {
                    $errors[] = "Selected category has an invalid image folder slug.";
                }
            }

            $categoryCheckStmt->close();
        }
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

    $image = null;
    $imageInfo = null;
    $targetFile = "";
    $imagePath = "";
    $imageWasSaved = false;

    if (!isset($_FILES["image"]) || $_FILES["image"]["error"] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Dish image is required.";
    } else {
        $image = $_FILES["image"];

        if ($image["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "There was a problem uploading the image.";
        } else {
            $maxFileSize = 5 * 1024 * 1024;

            if ($image["size"] > $maxFileSize) {
                $errors[] = "Image size must not exceed 5 MB.";
            }

            $imageInfo = @getimagesize($image["tmp_name"]);

            if ($imageInfo === false) {
                $errors[] = "Uploaded file must be a valid image.";
            } else {
                $allowedMimeTypes = [
                    "image/jpeg",
                    "image/png",
                    "image/webp"
                ];

                if (!in_array($imageInfo["mime"], $allowedMimeTypes, true)) {
                    $errors[] = "Only JPG, PNG and WebP images are allowed.";
                }
            }
        }
    }

    if (empty($errors)) {
        /*
         * Category image folder is derived entirely from the category slug
         * stored in the database.
         *
         * Example:
         *   slug = italian-food
         *   folder = ../../assets/images/italian-food/
         */
        $uploadDirectory = "../../assets/images/" . $categorySlug . DIRECTORY_SEPARATOR;

        /*
         * The dish name controls the preferred image filename.
         * Example:
         *   Cheese Garlic Bread -> cheese-garlic-bread.jpg
         */
        $safeDishName = preg_replace("/[^a-zA-Z0-9]+/", "-", $name);
        $safeDishName = trim($safeDishName, "-");
        $safeDishName = strtolower($safeDishName);

        if ($safeDishName === "") {
            $errors[] = "Dish name cannot be used to create an image filename.";
        }
    }

    if (empty($errors)) {
        /*
         * If the uploaded image already exists in the selected category
         * folder by content/hash, reuse that existing file.
         *
         * This avoids duplicate images even when the browser uploads the
         * same image with a different temporary filename.
         */
        $uploadedImageHash = @hash_file("sha256", $image["tmp_name"]);
        $existingImage = "";

        if ($uploadedImageHash !== false && is_dir($uploadDirectory) && is_readable($uploadDirectory)) {
            $existingFiles = scandir($uploadDirectory);

            if ($existingFiles !== false) {
                foreach ($existingFiles as $existingFileName) {
                    if ($existingFileName === "." || $existingFileName === "..") {
                        continue;
                    }

                    $existingFullPath = $uploadDirectory . $existingFileName;

                    if (!is_file($existingFullPath) || !is_readable($existingFullPath)) {
                        continue;
                    }

                    $existingMime = @mime_content_type($existingFullPath);

                    if (!in_array($existingMime, ["image/jpeg", "image/png", "image/webp"], true)) {
                        continue;
                    }

                    $existingHash = @hash_file("sha256", $existingFullPath);

                    if ($existingHash !== false && hash_equals($uploadedImageHash, $existingHash)) {
                        $existingImage = $existingFullPath;
                        break;
                    }
                }
            }
        }

        if ($existingImage !== "") {
            // Reuse the existing image. No new file is created.
            $imagePath = "assets/images/" . $categorySlug . "/" . basename($existingImage);
        } else {
            /*
             * No matching image exists. A new dish image requires the
             * category folder to exist; create it only when needed.
             */
            if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
                $errors[] = "Failed to create the selected category image folder.";
            }

            if (empty($errors)) {
                $extensionMap = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $extension = $extensionMap[$imageInfo["mime"]] ?? "";

                if ($extension === "") {
                    $errors[] = "Unable to determine the uploaded image type.";
                } else {
                    $fileName = $safeDishName . "." . $extension;
                    $targetFile = $uploadDirectory . $fileName;
                    $imagePath = "assets/images/" . $categorySlug . "/" . $fileName;

                    /*
                     * Same dish filename already exists but contains different
                     * image content. Do not silently overwrite it.
                     */
                    if (is_file($targetFile)) {
                        $errors[] = "An image with this dish name already exists in the selected category folder.";
                    } elseif (!move_uploaded_file($image["tmp_name"], $targetFile)) {
                        $errors[] = "Failed to save the uploaded image.";
                    } else {
                        $imageWasSaved = true;
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        $insertSql = "
            INSERT INTO dishes
            (
                category_id,
                name,
                description,
                price,
                image,
                rating,
                is_available
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        $insertStmt = $conn->prepare($insertSql);

        if (!$insertStmt) {
            if ($imageWasSaved && $targetFile !== "" && is_file($targetFile)) {
                unlink($targetFile);
            }

            $errors[] = "Failed to prepare dish insert query.";
        } else {
            $priceValue = (float)$price;
            $ratingValue = (float)$rating;

            $insertStmt->bind_param(
                "issdsdi",
                $categoryId,
                $name,
                $description,
                $priceValue,
                $imagePath,
                $ratingValue,
                $isAvailable
            );

            if (!$insertStmt->execute()) {
                if ($imageWasSaved && $targetFile !== "" && is_file($targetFile)) {
                    unlink($targetFile);
                }

                $errors[] = "Failed to add dish: " . $insertStmt->error;
                $insertStmt->close();
            } else {
                $newDishId = $insertStmt->insert_id;
                $insertStmt->close();

                $_SESSION["dish_message"] = [
                    "type" => "success",
                    "text" => "Dish \"" . $name . "\" was added successfully."
                ];

                header("Location: dishes.php?added=1&id=" . (int)$newDishId);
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
    <title>Add Dish - RoKo Foodies Admin</title>
    <link rel="stylesheet" href="../../assets/css/common.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/add_dish.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">
<link rel="stylesheet" href="../../assets/css/responsive.css">

</head>

<body>
    <header>
        <a href="index.php" class="logo">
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

    <main class="add-dish-main">
        <div class="add-dish-container">
            <a href="dishes.php" class="add-dish-back">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Dishes
            </a>

            <div class="add-dish-header">
                <h1>Add New Dish</h1>
                <p>Add a new dish to the restaurant menu.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="form-alert form-alert-error" role="alert">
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

            <section class="add-dish-card">
                <form action="add_dish.php" method="POST" enctype="multipart/form-data" class="add-dish-form">
                    <div class="form-section">
                        <div class="form-section-header">
                            <h2>
                                <i class="fa-solid fa-utensils"></i>
                                Dish Information
                            </h2>
                            <p>Enter the basic information for the dish.</p>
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
                            <p>Upload a clear image of the dish.</p>
                        </div>

                        <div class="image-upload-box">
                            <label for="image" class="image-upload-label">
                                <div class="image-upload-icon">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                </div>
                                <strong>Choose Dish Image</strong>
                                <span>JPG, PNG or WebP</span>
                                <span>Maximum 5 MB</span>
                            </label>

                            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>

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
                                <small>The dish will appear on the customer menu.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <a href="dishes.php" class="cancel-btn">Cancel</a>
                        <button type="submit" class="colored-btn save-dish-btn">
                            <i class="fa-solid fa-plus"></i>
                            Add Dish
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <footer>
        <div class="footer-bottom">
            <p>© 2026 RoKo Foodies. All Rights Reserved</p>
        </div>
    </footer>

    <script>
        const imageInput = document.getElementById("image");
        const imagePreview = document.getElementById("image-preview");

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
                img.alt = "Dish image preview";
                imagePreview.appendChild(img);
            };

            reader.readAsDataURL(file);
        });
    </script>

<script src="../../assets/js/common.js" defer></script>
</body>

</html>