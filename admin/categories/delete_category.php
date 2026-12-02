
<?php

session_start();

require_once "../../backend/database.php";

/* ADMIN LOGIN CHECK */
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../../login.php");
    exit;
}

/* REQUEST METHOD CHECK */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: categories.php");
    exit;
}

/* CSRF TOKEN VERIFICATION */
$submittedToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    http_response_code(403);
    exit("Invalid form submission. Please go back and refresh the page.");
}

/* CATEGORY ID VALIDATION */
$categoryId = filter_input(
    INPUT_POST,
    "category_id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$categoryId) {
    header("Location: categories.php");
    exit;
}

/* GET CATEGORY INFORMATION */
$sql = "
    SELECT id, name, image
    FROM categories
    WHERE id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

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

$categoryImage = trim((string)($category["image"] ?? ""));

/* CHECK LINKED DISHES */
$dishSql = "
    SELECT COUNT(*) AS total
    FROM dishes
    WHERE category_id = ?
";

$dishStmt = $conn->prepare($dishSql);

if (!$dishStmt) {
    http_response_code(500);
    exit("Failed to check category dishes.");
}

$dishStmt->bind_param("i", $categoryId);

if (!$dishStmt->execute()) {
    $dishStmt->close();
    http_response_code(500);
    exit("Failed to check category dishes.");
}

$dishResult = $dishStmt->get_result();
$dishRow = $dishResult->fetch_assoc();
$dishCount = (int)($dishRow["total"] ?? 0);

$dishStmt->close();

/* DO NOT DELETE CATEGORY IF DISHES EXIST */
if ($dishCount > 0) {
    header("Location: categories.php?error=category_has_dishes");
    exit;
}

/* DELETE CATEGORY */
$deleteSql = "
    DELETE FROM categories
    WHERE id = ?
";

$deleteStmt = $conn->prepare($deleteSql);

if (!$deleteStmt) {
    http_response_code(500);
    exit("Failed to prepare category deletion.");
}

$deleteStmt->bind_param("i", $categoryId);

if (!$deleteStmt->execute()) {
    $deleteStmt->close();
    http_response_code(500);
    exit("Failed to delete category.");
}

$affectedRows = $deleteStmt->affected_rows;
$deleteStmt->close();

if ($affectedRows !== 1) {
    http_response_code(500);
    exit("Category could not be deleted.");
}

/* DELETE LOCAL CATEGORY IMAGE */
if ($categoryImage !== "") {

    $isExternalImage = preg_match(
        '#^(https?:)?//#i',
        $categoryImage
    );

    if (!$isExternalImage) {

        $projectRoot = realpath(__DIR__ . "/../..");
        $imagePath = realpath(
            $projectRoot . "/" . ltrim($categoryImage, "/\\")
        );

        $imagesRoot = realpath($projectRoot . "/assets/images");

        // Ensure image is inside the project's images directory.
        if (
            $imagePath !== false &&
            $imagesRoot !== false &&
            is_file($imagePath) &&
            strpos(
                $imagePath,
                $imagesRoot . DIRECTORY_SEPARATOR
            ) === 0
        ) {
            unlink($imagePath);

            // Remove directory only if it is empty.
            $categoryDirectory = dirname($imagePath);

            if (
                $categoryDirectory !== $imagesRoot &&
                is_dir($categoryDirectory)
            ) {
                $items = array_diff(
                    scandir($categoryDirectory),
                    [".", ".."]
                );

                if (empty($items)) {
                    rmdir($categoryDirectory);
                }
            }
        }
    }
}

$conn->close();

/* SUCCESS REDIRECT */
header("Location: categories.php?deleted=1");
exit;
