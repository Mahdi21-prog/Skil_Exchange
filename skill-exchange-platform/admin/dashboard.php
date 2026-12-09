<?php
require "admin_auth_check.php";
require "../config/db.php";

$userCount = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$skillCount = $conn->query("SELECT COUNT(*) FROM skills")->fetchColumn();
$requestCount = $conn->query("SELECT COUNT(*) FROM exchange_requests")->fetchColumn();
$feedbackCount = $conn->query("SELECT COUNT(*) FROM feedback")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - Skill Exchange</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange - Admin</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_skills.php">Skills</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?></h2>
    <table>
        <tr><th>Total Users</th><td><?= $userCount ?></td></tr>
        <tr><th>Total Skills Listed</th><td><?= $skillCount ?></td></tr>
        <tr><th>Total Exchange Requests</th><td><?= $requestCount ?></td></tr>
        <tr><th>Total Feedback Entries</th><td><?= $feedbackCount ?></td></tr>
    </table>
</div>

</body>
</html>
