<?php
session_start();
require_once "../../backend/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../../index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dishes.php");
    exit;
}

$dishId = filter_input(INPUT_POST, "dish_id", FILTER_VALIDATE_INT);

if (!$dishId || $dishId <= 0) {
    $_SESSION["dish_message"] = [
        "type" => "error",
        "text" => "Invalid dish ID."
    ];
    header("Location: dishes.php");
    exit;
}

$selectSql = "SELECT id, name, image FROM dishes WHERE id = ? LIMIT 1";
$selectStmt = $conn->prepare($selectSql);

if (!$selectStmt) {
    $_SESSION["dish_message"] = [
        "type" => "error",
        "text" => "Unable to process the request."
    ];
    header("Location: dishes.php");
    exit;
}

$selectStmt->bind_param("i", $dishId);
$selectStmt->execute();
$result = $selectStmt->get_result();
$dish = $result->fetch_assoc();
$selectStmt->close();

if (!$dish) {
    $_SESSION["dish_message"] = [
        "type" => "error",
        "text" => "Dish not found."
    ];
    header("Location: dishes.php");
    exit;
}

$deleteSql = "DELETE FROM dishes WHERE id = ? LIMIT 1";
$deleteStmt = $conn->prepare($deleteSql);

if (!$deleteStmt) {
    $_SESSION["dish_message"] = [
        "type" => "error",
        "text" => "Unable to delete the dish."
    ];
    header("Location: dishes.php");
    exit;
}

$deleteStmt->bind_param("i", $dishId);

if ($deleteStmt->execute()) {
    $imagePath = $dish["image"] ?? "";

    if ($imagePath !== "") {
        $normalizedPath = str_replace("\\", "/", $imagePath);
        $normalizedPath = ltrim($normalizedPath, "/");

        if (str_starts_with($normalizedPath, "assets/images/")) {
            $filePath = "../../" . $normalizedPath;

            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }

    $_SESSION["dish_message"] = [
        "type" => "success",
        "text" => 'Dish "' . $dish["name"] . '" was deleted successfully.'
    ];
} else {
    $_SESSION["dish_message"] = [
        "type" => "error",
        "text" => "The dish could not be deleted. It may be used by another record."
    ];
}

$deleteStmt->close();
header("Location: dishes.php");
exit;
