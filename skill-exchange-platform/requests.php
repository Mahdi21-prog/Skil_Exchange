<?php
require "config/auth_check.php";
require "config/db.php";

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// ---- Send a new exchange request ----
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_request'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $skill_id = intval($_POST['skill_id']);

    if ($receiver_id == $user_id) {
        $error = "You cannot send a request to yourself.";
    } elseif ($skill_id <= 0) {
        $error = "Please select a valid skill.";
    } else {
        // Prevent duplicate pending requests to the same person for the same skill
        $check = $conn->prepare("SELECT request_id FROM exchange_requests 
                                  WHERE sender_id = :sid AND receiver_id = :rid AND skill_id = :skill_id AND status = 'Pending'");
        $check->execute(["sid" => $user_id, "rid" => $receiver_id, "skill_id" => $skill_id]);

        if ($check->rowCount() > 0) {
            $error = "You already have a pending request for this skill with this user.";
        } else {
            $stmt = $conn->prepare("INSERT INTO exchange_requests (sender_id, receiver_id, skill_id, status) 
                                     VALUES (:sid, :rid, :skill_id, 'Pending')");
            $stmt->execute(["sid" => $user_id, "rid" => $receiver_id, "skill_id" => $skill_id]);
            $success = "Exchange request sent successfully.";
        }
    }
}

// ---- Accept / Reject a request (only receiver can act) ----
if (isset($_GET['action']) && isset($_GET['id'])) {
    $request_id = intval($_GET['id']);
    $action = $_GET['action'];
    $newStatus = ($action === 'accept') ? 'Accepted' : (($action === 'reject') ? 'Rejected' : null);

    if ($newStatus) {
        $stmt = $conn->prepare("UPDATE exchange_requests SET status = :status 
                                 WHERE request_id = :id AND receiver_id = :uid");
        $stmt->execute(["status" => $newStatus, "id" => $request_id, "uid" => $user_id]);
        header("Location: requests.php");
        exit();
    }
}

// ---- Fetch list of other users (to send request to) ----
$users = $conn->prepare("SELECT user_id, name, email FROM users WHERE user_id != :uid");
$users->execute(["uid" => $user_id]);
$otherUsers = $users->fetchAll(PDO::FETCH_ASSOC);

// ---- Fetch all skills of other users for dynamic filtering ----
$userSkillsQuery = $conn->prepare("
    SELECT us.user_id, us.skill_id, s.skill_name 
    FROM user_skills us
    JOIN skills s ON us.skill_id = s.skill_id
    WHERE us.user_id != :uid
");
$userSkillsQuery->execute(["uid" => $user_id]);
$userSkillsList = $userSkillsQuery->fetchAll(PDO::FETCH_ASSOC);

$skillsByUserId = [];
foreach ($userSkillsList as $us) {
    $skillsByUserId[$us['user_id']][] = [
        'skill_id' => $us['skill_id'],
        'skill_name' => $us['skill_name']
    ];
}

// ---- Requests I sent ----
$sent = $conn->prepare("
    SELECT er.request_id, er.status, er.created_at, u.name AS receiver_name, u.email AS receiver_email, s.skill_name
    FROM exchange_requests er
    JOIN users u ON er.receiver_id = u.user_id
    LEFT JOIN skills s ON er.skill_id = s.skill_id
    WHERE er.sender_id = :uid
    ORDER BY er.created_at DESC
");
$sent->execute(["uid" => $user_id]);
$sentRequests = $sent->fetchAll(PDO::FETCH_ASSOC);

// ---- Requests I received ----
$received = $conn->prepare("
    SELECT er.request_id, er.status, er.created_at, u.name AS sender_name, u.email AS sender_email, s.skill_name
    FROM exchange_requests er
    JOIN users u ON er.sender_id = u.user_id
    LEFT JOIN skills s ON er.skill_id = s.skill_id
    WHERE er.receiver_id = :uid
    ORDER BY er.created_at DESC
");
$received->execute(["uid" => $user_id]);
$receivedRequests = $received->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Exchange Requests - Skill Exchange</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="skills.php">My Skills</a>
        <a href="search.php">Search Skills</a>
        <a href="requests.php" class="active">Requests</a>
        <a href="feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Exchange Inbox</span>
    <h2>Send a New Exchange Request</h2>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST" action="requests.php">
        <select name="receiver_id" id="receiver_select" required>
            <option value="">-- Select a user --</option>
            <?php foreach ($otherUsers as $u): ?>
                <option value="<?= $u['user_id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)</option>
            <?php endforeach; ?>
        </select>
        
        <select name="skill_id" id="skill_select" required>
            <option value="">-- Select a skill --</option>
        </select>
        
        <button type="submit" name="send_request">Send Request</button>
    </form>

    <h2 style="margin-top:30px;">Requests I Received</h2>
    <table>
        <tr>
            <th>From</th>
            <th>Skill</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
        <?php if (count($receivedRequests) == 0): ?>
            <tr><td colspan="5">No requests received yet.</td></tr>
        <?php else: ?>
            <?php foreach ($receivedRequests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['sender_name']) ?> (<?= htmlspecialchars($r['sender_email']) ?>)</td>
                    <td><?= htmlspecialchars($r['skill_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($r['status']) ?></td>
                    <td><?= htmlspecialchars($r['created_at']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'Pending'): ?>
                            <a class="btn-small btn-accept" href="requests.php?action=accept&id=<?= $r['request_id'] ?>">Accept</a>
                            <a class="btn-small btn-delete" href="requests.php?action=reject&id=<?= $r['request_id'] ?>">Reject</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>

    <h2 style="margin-top:30px;">Requests I Sent</h2>
    <table>
        <tr>
            <th>To</th>
            <th>Skill</th>
            <th>Status</th>
            <th>Date</th>
        </tr>
        <?php if (count($sentRequests) == 0): ?>
            <tr><td colspan="4">You haven't sent any requests yet.</td></tr>
        <?php else: ?>
            <?php foreach ($sentRequests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['receiver_name']) ?> (<?= htmlspecialchars($r['receiver_email']) ?>)</td>
                    <td><?= htmlspecialchars($r['skill_name'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($r['status']) ?></td>
                    <td><?= htmlspecialchars($r['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

<script>
const userSkills = <?= json_encode($skillsByUserId) ?>;
document.getElementById('receiver_select').addEventListener('change', function() {
    const userId = this.value;
    const skillSelect = document.getElementById('skill_select');
    skillSelect.innerHTML = '<option value="">-- Select a skill --</option>';
    
    if (userId && userSkills[userId]) {
        userSkills[userId].forEach(skill => {
            const option = document.createElement('option');
            option.value = skill.skill_id;
            option.textContent = skill.skill_name;
            skillSelect.appendChild(option);
        });
    }
});
</script>

</body>
</html>
