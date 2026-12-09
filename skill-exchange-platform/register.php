<?php
session_start();
require "config/db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);

    // ---- Validation ----
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Name, email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter (A-Z).";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter (a-z).";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number (0-9).";
    } elseif (!preg_match('/[@#$%&*!^()\-_+=<>?.\/]/', $password)) {
        $error = "Password must contain at least one special symbol (e.g. @, #, $, %, &, *, !).";
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = :email");
        $check->execute(["email" => $email]);

        if ($check->rowCount() > 0) {
            $error = "This email is already registered.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone) VALUES (:name, :email, :password, :phone)");
            $stmt->execute([
                "name" => $name,
                "email" => $email,
                "password" => $hashedPassword,
                "phone" => $phone
            ]);
            $success = "Registration successful! You can now log in.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Skill Exchange</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="index.php">Home</a>
        <a href="login.php">Login</a>
    </div>
</nav>

<div class="container container-sm">
    <span class="eyebrow">Join the Community</span>
    <h2>Create an Account</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?> <a href="login.php">Login here</a></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <input type="text" name="name" placeholder="Full Name" value="<?= isset($name) ? htmlspecialchars($name) : '' ?>" required>
        <input type="email" name="email" placeholder="Email Address" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
        <input type="password" name="password" placeholder="Password" required>
        <small class="password-hint">
            Password must be at least 8 characters and include: an uppercase letter (A-Z),
            a lowercase letter (a-z), a number (0-9), and a special symbol (@, #, $, %, &amp;, *, !).
        </small>
        <input type="text" name="phone" placeholder="Phone Number">
        <button type="submit">Register</button>
    </form>
</div>

</body>
</html>
