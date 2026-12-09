<?php
require "config/auth_check.php";
require "config/db.php";

$user_id = $_SESSION['user_id'];
$error   = "";
$success = "";

// -----------------------------------------------------------------------
// Build the "Give Feedback To" dropdown.
// Priority: users the current user has had an Accepted request with.
// Fallback: all other users (if no accepted requests exist yet).
// -----------------------------------------------------------------------

// Fetch users connected via an Accepted exchange request
// (current user could be the sender OR the receiver of the request)
$interacted = $conn->prepare("
    SELECT DISTINCT u.user_id, u.name
    FROM exchange_requests er
    JOIN users u
      ON (er.sender_id   = :uid1 AND u.user_id = er.receiver_id)
      OR (er.receiver_id = :uid2 AND u.user_id = er.sender_id)
    WHERE er.status = 'Accepted'
    ORDER BY u.name ASC
");
$interacted->execute(["uid1" => $user_id, "uid2" => $user_id]);
$dropdownUsers = $interacted->fetchAll(PDO::FETCH_ASSOC);

// Fallback: if the current user has no accepted requests yet, show all other users
if (count($dropdownUsers) === 0) {
    $all = $conn->prepare("
        SELECT user_id, name
        FROM users
        WHERE user_id != :uid
        ORDER BY name ASC
    ");
    $all->execute(["uid" => $user_id]);
    $dropdownUsers = $all->fetchAll(PDO::FETCH_ASSOC);
}

// -----------------------------------------------------------------------
// Handle form submission
// -----------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_feedback'])) {
    $rating     = intval($_POST['rating']);
    $comment    = trim($_POST['comment']);
    $to_user_id = intval($_POST['to_user_id'] ?? 0);

    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating between 1 and 5.";

    // Validate recipient
    } elseif ($to_user_id <= 0) {
        $error = "Please select a user to give feedback to.";

    // Prevent self-feedback
    } elseif ($to_user_id === $user_id) {
        $error = "You cannot give feedback to yourself.";

    } else {
        $stmt = $conn->prepare("
            INSERT INTO feedback (user_id, to_user_id, rating, comment)
            VALUES (:uid, :to_uid, :rating, :comment)
        ");
        $stmt->execute([
            "uid"     => $user_id,
            "to_uid"  => $to_user_id,
            "rating"  => $rating,
            "comment" => $comment,
        ]);
        $success = "Thank you! Your feedback has been submitted.";
    }
}

// -----------------------------------------------------------------------
// Fetch all feedback for the table below.
// Joins twice on users: once for the giver (from_u), once for recipient (to_u).
// to_user_id can be NULL for old rows submitted before this update.
// -----------------------------------------------------------------------
$stmt = $conn->prepare("
    SELECT
        f.rating,
        f.comment,
        f.created_at,
        from_u.name  AS from_name,
        to_u.name    AS to_name
    FROM feedback f
    JOIN  users from_u ON f.user_id    = from_u.user_id
    LEFT JOIN users to_u   ON f.to_user_id = to_u.user_id
    ORDER BY f.created_at DESC
");
$stmt->execute();
$allFeedback = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Feedback - Skill Exchange</title>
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
        <a href="requests.php">Requests</a>
        <a href="feedback.php" class="active">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Reputation &amp; Reviews</span>
    <h2>Leave Feedback</h2>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST" action="feedback.php">

        <!-- ── Recipient dropdown ── -->
        <label>Give Feedback To</label>
        <select name="to_user_id" required>
            <option value="">-- Select a User --</option>
            <?php foreach ($dropdownUsers as $u): ?>
                <option value="<?= intval($u['user_id']) ?>"
                    <?= (isset($_POST['to_user_id']) && intval($_POST['to_user_id']) === intval($u['user_id'])) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <!-- ── Rating dropdown ── -->
        <label>Rating</label>
        <select name="rating" required>
            <option value="">-- Select Rating --</option>
            <option value="5" <?= (isset($_POST['rating']) && $_POST['rating'] == '5') ? 'selected' : '' ?>>5 - Excellent</option>
            <option value="4" <?= (isset($_POST['rating']) && $_POST['rating'] == '4') ? 'selected' : '' ?>>4 - Good</option>
            <option value="3" <?= (isset($_POST['rating']) && $_POST['rating'] == '3') ? 'selected' : '' ?>>3 - Average</option>
            <option value="2" <?= (isset($_POST['rating']) && $_POST['rating'] == '2') ? 'selected' : '' ?>>2 - Poor</option>
            <option value="1" <?= (isset($_POST['rating']) && $_POST['rating'] == '1') ? 'selected' : '' ?>>1 - Very Poor</option>
        </select>

        <!-- ── Comment ── -->
        <textarea name="comment" rows="4" placeholder="Write your feedback comment..."><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>

        <button type="submit" name="submit_feedback">Submit Feedback</button>
    </form>

    <!-- ── All Feedback table ── -->
    <h2 style="margin-top:30px;">All Feedback</h2>
    <table>
        <tr>
            <th>Given By</th>
            <th>Given To</th>
            <th>Rating</th>
            <th>Comment</th>
            <th>Date</th>
        </tr>
        <?php if (count($allFeedback) == 0): ?>
            <tr><td colspan="5">No feedback yet.</td></tr>
        <?php else: ?>
            <?php foreach ($allFeedback as $f): ?>
                <tr>
                    <td><?= htmlspecialchars($f['from_name']) ?></td>
                    <!-- to_name can be NULL for rows submitted before this update -->
                    <td><?= $f['to_name'] ? htmlspecialchars($f['to_name']) : '<em style="color:#aaa;">—</em>' ?></td>
                    <td><?= str_repeat("⭐", intval($f['rating'])) ?></td>
                    <td><?= htmlspecialchars($f['comment']) ?></td>
                    <td><?= htmlspecialchars($f['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
