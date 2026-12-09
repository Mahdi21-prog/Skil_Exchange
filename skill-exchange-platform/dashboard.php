<?php
require "config/auth_check.php";
require "config/db.php";

$user_id = $_SESSION['user_id'];

// Count how many skills this user has added
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_skills WHERE user_id = :uid");
$stmt->execute(["uid" => $user_id]);
$skillCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Count requests sent
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM exchange_requests WHERE sender_id = :uid");
$stmt->execute(["uid" => $user_id]);
$sentCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Count requests received
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM exchange_requests WHERE receiver_id = :uid");
$stmt->execute(["uid" => $user_id]);
$receivedCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Count pending requests
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM exchange_requests WHERE receiver_id = :uid AND status = 'Pending'");
$stmt->execute(["uid" => $user_id]);
$pendingCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - Skill Exchange</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="skills.php">My Skills</a>
        <a href="search.php">Search Skills</a>
        <a href="requests.php">Requests</a>
        <a href="feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Your Account</span>
    <h2>Welcome, <?= htmlspecialchars($_SESSION['name']) ?> 👋</h2>
    
    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-label">Skills Listed</div>
            <div class="stat-number"><?= $skillCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Requests Sent</div>
            <div class="stat-number"><?= $sentCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Requests Received</div>
            <div class="stat-number"><?= $receivedCount ?></div>
        </div>
        <div class="stat-card" <?= $pendingCount > 0 ? 'style="border-color:#06b6d4;"' : '' ?>>
            <div class="stat-label" <?= $pendingCount > 0 ? 'style="color:#06b6d4;"' : '' ?>>Pending Action</div>
            <div class="stat-number" <?= $pendingCount > 0 ? 'style="color:#06b6d4;"' : '' ?>><?= $pendingCount ?></div>
        </div>
    </div>

    <br>
    <a href="skills.php" style="margin-right:15px;">➕ Manage My Skills</a>
    <a href="search.php" style="margin-right:15px;">🔍 Search for Skills</a>
    <a href="profile.php">👤 Edit Profile</a>
</div>

</body>
</html>
