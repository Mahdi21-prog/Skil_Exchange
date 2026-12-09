<?php
require "admin_auth_check.php";
require "../config/db.php";

// Delete a feedback entry
if (isset($_GET['delete'])) {
    $fid = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM feedback WHERE feedback_id = :fid");
    $stmt->execute(["fid" => $fid]);
    header("Location: manage_feedback.php");
    exit();
}

$feedback = $conn->query("
    SELECT f.feedback_id, f.rating, f.comment, f.created_at, u.name
    FROM feedback f
    JOIN users u ON f.user_id = u.user_id
    ORDER BY f.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Feedback - Admin</title>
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
    <h2>Manage Feedback</h2>
    <table>
        <tr>
            <th>ID</th><th>User</th><th>Rating</th><th>Comment</th><th>Date</th><th>Action</th>
        </tr>
        <?php if (count($feedback) == 0): ?>
            <tr><td colspan="6">No feedback found.</td></tr>
        <?php else: ?>
            <?php foreach ($feedback as $f): ?>
                <tr>
                    <td><?= $f['feedback_id'] ?></td>
                    <td><?= htmlspecialchars($f['name']) ?></td>
                    <td><?= str_repeat("⭐", $f['rating']) ?></td>
                    <td><?= htmlspecialchars($f['comment']) ?></td>
                    <td><?= htmlspecialchars($f['created_at']) ?></td>
                    <td>
                        <a class="btn-small btn-delete" href="manage_feedback.php?delete=<?= $f['feedback_id'] ?>"
                           onclick="return confirm('Delete this feedback entry?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
