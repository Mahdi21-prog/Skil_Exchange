<?php
require "admin_auth_check.php";
require "../config/db.php";

// Delete a user
if (isset($_GET['delete'])) {
    $uid = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = :uid");
    $stmt->execute(["uid" => $uid]);
    header("Location: manage_users.php");
    exit();
}

$users = $conn->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users - Admin</title>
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
    <h2>Manage Users</h2>
    <table>
        <tr>
            <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Action</th>
        </tr>
        <?php if (count($users) == 0): ?>
            <tr><td colspan="6">No users found.</td></tr>
        <?php else: ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['user_id'] ?></td>
                    <td><?= htmlspecialchars($u['name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['phone']) ?></td>
                    <td><?= htmlspecialchars($u['created_at']) ?></td>
                    <td>
                        <a class="btn-small btn-delete" href="manage_users.php?delete=<?= $u['user_id'] ?>"
                           onclick="return confirm('Delete this user? This also removes their skills, requests, and feedback.');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
