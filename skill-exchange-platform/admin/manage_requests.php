<?php
require "admin_auth_check.php";
require "../config/db.php";

// Delete a request record
if (isset($_GET['delete'])) {
    $rid = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM exchange_requests WHERE request_id = :rid");
    $stmt->execute(["rid" => $rid]);
    header("Location: manage_requests.php");
    exit();
}

$requests = $conn->query("
    SELECT er.request_id, er.status, er.created_at,
           s.name AS sender_name, r.name AS receiver_name
    FROM exchange_requests er
    JOIN users s ON er.sender_id = s.user_id
    JOIN users r ON er.receiver_id = r.user_id
    ORDER BY er.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Requests - Admin</title>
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
    <h2>Exchange Requests</h2>
    <table>
        <tr>
            <th>ID</th><th>Sender</th><th>Receiver</th><th>Status</th><th>Date</th><th>Action</th>
        </tr>
        <?php if (count($requests) == 0): ?>
            <tr><td colspan="6">No exchange requests found.</td></tr>
        <?php else: ?>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= $r['request_id'] ?></td>
                    <td><?= htmlspecialchars($r['sender_name']) ?></td>
                    <td><?= htmlspecialchars($r['receiver_name']) ?></td>
                    <td><?= htmlspecialchars($r['status']) ?></td>
                    <td><?= htmlspecialchars($r['created_at']) ?></td>
                    <td>
                        <a class="btn-small btn-delete" href="manage_requests.php?delete=<?= $r['request_id'] ?>"
                           onclick="return confirm('Delete this request record?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
