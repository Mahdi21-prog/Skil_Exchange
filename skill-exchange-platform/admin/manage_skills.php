<?php
require "admin_auth_check.php";
require "../config/db.php";

// Delete a skill (also removes it from any user's list via FK cascade)
if (isset($_GET['delete'])) {
    $sid = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM skills WHERE skill_id = :sid");
    $stmt->execute(["sid" => $sid]);
    header("Location: manage_skills.php");
    exit();
}

$skills = $conn->query("
    SELECT s.skill_id, s.skill_name, s.category, COUNT(us.user_skill_id) AS user_count
    FROM skills s
    LEFT JOIN user_skills us ON s.skill_id = us.skill_id
    GROUP BY s.skill_id
    ORDER BY s.skill_id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Skills - Admin</title>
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
    <h2>Manage Skills</h2>
    <table>
        <tr>
            <th>ID</th><th>Skill Name</th><th>Category</th><th># of Users Offering</th><th>Action</th>
        </tr>
        <?php if (count($skills) == 0): ?>
            <tr><td colspan="5">No skills found.</td></tr>
        <?php else: ?>
            <?php foreach ($skills as $s): ?>
                <tr>
                    <td><?= $s['skill_id'] ?></td>
                    <td><?= htmlspecialchars($s['skill_name']) ?></td>
                    <td><?= htmlspecialchars($s['category']) ?></td>
                    <td><?= $s['user_count'] ?></td>
                    <td>
                        <a class="btn-small btn-delete" href="manage_skills.php?delete=<?= $s['skill_id'] ?>"
                           onclick="return confirm('Delete this skill entirely from the platform?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
