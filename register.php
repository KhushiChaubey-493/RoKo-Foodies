<?php

session_start();

require_once "backend/database.php";

$success = "";
$error = "";

$name = "";
$email = "";
$phone = "";

// Generate CSRF token for secure form submission.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token before processing registration.
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {

        $error = "Invalid form submission. Please refresh the page and try again.";
    } else {

        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $phone = trim($_POST["phone"] ?? "");
        $terms = $_POST["terms"] ?? "";

        // Basic validation
        if (empty($name) || empty($email) || empty($password)) {

            $error = "Please fill all required fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {

            $error = "Password must be at least 6 characters long.";
        } elseif ($terms !== "accepted") {

            $error = "Please accept the Terms & Conditions.";
        } else {

            // Check whether email already exists
            $check_sql = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $conn->prepare($check_sql);

            if (!$check_stmt) {

                $error = "Database error. Please try again later.";
            } else {

                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();

                $result = $check_stmt->get_result();

                if ($result->num_rows > 0) {

                    $error = "Email already registered.";
                } else {

                    // Hash password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Insert user
                    $sql = "INSERT INTO users (name, email, password_hash, phone)
                            VALUES (?, ?, ?, ?)";

                    $stmt = $conn->prepare($sql);

                    if (!$stmt) {

                        $error = "Database error. Please try again later.";
                    } else {

                        $stmt->bind_param(
                            "ssss",
                            $name,
                            $email,
                            $password_hash,
                            $phone
                        );

                        if ($stmt->execute()) {

                            $success = "Registration successful! You can now login.";

                            // Clear form fields
                            $name = "";
                            $email = "";
                            $phone = "";

                            // Generate a fresh CSRF token.
                            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                        } else {

                            $error = "Registration failed. Please try again.";
                        }

                        $stmt->close();
                    }
                }

                $check_stmt->close();
            }
        }
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | RoKo Foodies</title>

    <link rel="stylesheet" href="assets/css/common.css">

    <link rel="stylesheet" href="assets/css/register.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css">

    <link rel="stylesheet" href="assets/css/responsive.css">

</head>

<body class="register-body">

    <main>

        <!-- Register Hero Section -->
        <section class="register-hero">

            <!-- Register Image -->
            <div class="register-image">

                <img
                    src="assets/images/hero-img-for-register-page.png"
                    alt="Delicious food from RoKo Foodies">

                <div class="image-overlay">

                    <p>
                        Create your account and discover delicious
                        food delivered right to your doorstep.
                    </p>

                </div>

            </div>

            <!-- Register card -->
            <div class="register-card">

                <div class="register-header">

                    <div class="register-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>

                    <h1>
                        Create Your <span>Account</span>
                    </h1>

                    <p>
                        Join RoKo Foodies and start ordering your
                        favourite food today.
                    </p>

                </div>

                <!-- SUCCESS MESSAGE -->
                <?php if (!empty($success)): ?>

                    <div class="message success">

                        <i class="fa-solid fa-circle-check"></i>

                        <span>
                            <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                    </div>

                <?php endif; ?>

                <!-- ERROR MESSAGE -->
                <?php if (!empty($error)): ?>

                    <div class="message error">

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <span>
                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                    </div>

                <?php endif; ?>

                <!-- FORM -->
                <form
                    action="register.php"
                    method="POST">

                    <!-- CSRF Protection Token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                    <!-- NAME -->
                    <div class="form-group">

                        <label for="name">
                            Full Name
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-user"></i>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Enter your full name"
                                value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                    </div>

                    <!-- EMAIL -->
                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                    </div>

                    <!-- PHONE -->
                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                            <span class="optional">(Optional)</span>
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-phone"></i>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="Enter your phone number"
                                value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">

                        </div>

                    </div>

                    <!-- PASSWORD -->
                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-wrapper">

                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Create a password"
                                required>

                        </div>

                        <small>
                            <i class="fa-solid fa-shield-halved"></i>
                            Password must contain at least 6 characters.
                        </small>

                    </div>

                    <!-- TERMS -->
                    <div class="terms">

                        <input
                            type="checkbox"
                            id="terms"
                            name="terms"
                            value="accepted"
                            required>

                        <label for="terms">
                            I agree to the
                            <span>Terms & Conditions</span>
                        </label>

                    </div>

                    <!-- BUTTON -->
                    <button
                        type="submit"
                        class="register-btn">

                        <i class="fa-solid fa-user-plus"></i>

                        Create Account

                    </button>

                </form>

                <!-- LOGIN -->
                <div class="login-link">

                    <p>
                        Already have an account?
                        <a href="login.php">
                            Login here
                        </a>
                    </p>

                </div>

                <!-- PRIVACY -->
                <div class="privacy">

                    <i class="fa-solid fa-shield-halved"></i>

                    <p>
                        Your information is safe and secure.
                    </p>

                </div>

            </div>

        </section>

        <!-- Features Section -->
        <section class="register-features">

            <div class="feature">

                <i class="fa-solid fa-bolt"></i>

                <div>

                    <h4>Fast Delivery</h4>

                    <p>
                        Fresh food delivered quickly.
                    </p>

                </div>

            </div>

            <div class="feature">

                <i class="fa-solid fa-tags"></i>

                <div>

                    <h4>Best Offers</h4>

                    <p>
                        Delicious food at great prices.
                    </p>

                </div>

            </div>

            <div class="feature">

                <i class="fa-solid fa-heart"></i>

                <div>

                    <h4>Food You'll Love</h4>

                    <p>
                        Your favourites, just a click away.
                    </p>

                </div>

            </div>

        </section>

    </main>

</body>

</html>