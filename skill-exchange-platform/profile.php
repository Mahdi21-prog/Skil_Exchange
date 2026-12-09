<?php
require "config/auth_check.php";
require "config/db.php";

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);

    if (empty($name)) {
        $error = "Name cannot be empty.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name = :name, phone = :phone WHERE user_id = :uid");
        $stmt->execute(["name" => $name, "phone" => $phone, "uid" => $user_id]);
        $_SESSION['name'] = $name;
        $success = "Profile updated successfully.";
    }
}

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = :uid");
$stmt->execute(["uid" => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile - Skill Exchange</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="skills.php">My Skills</a>
        <a href="search.php">Search Skills</a>
        <a href="requests.php">Requests</a>
        <a href="feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Account Settings</span>
    <h2>My Profile</h2>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST" action="profile.php">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label>Email (cannot be changed)</label>
        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">

        <button type="submit">Update Profile</button>
    </form>
</div>

</body>
</html>
