<?php
require "config/auth_check.php";
require "config/db.php";

$results = [];
$searched = false;

if (isset($_GET['q']) || isset($_GET['category'])) {
    $searched = true;
    $q = trim($_GET['q'] ?? '');
    $category = trim($_GET['category'] ?? '');

    // NOTE: skill_id and user_id are fetched so the "Send Request" button can
    //       pass them to send_request.php.
    $sql = "
        SELECT u.user_id, u.name, u.email, u.phone, s.skill_id, s.skill_name, s.category,
               us.payment_type, us.price, us.payment_methods, us.bkash_number, us.nagad_number
        FROM user_skills us
        JOIN users u ON us.user_id = u.user_id
        JOIN skills s ON us.skill_id = s.skill_id
        WHERE u.user_id != :current_user
    ";
    $params = ["current_user" => $_SESSION['user_id']];

    if (!empty($q)) {
        $sql .= " AND s.skill_name LIKE :q";
        $params["q"] = "%$q%";
    }
    if (!empty($category)) {
        $sql .= " AND s.category = :category";
        $params["category"] = $category;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Read flash messages set by send_request.php via redirect
$msg_success = isset($_GET['msg_success']) ? htmlspecialchars($_GET['msg_success']) : '';
$msg_error   = isset($_GET['msg_error'])   ? htmlspecialchars($_GET['msg_error'])   : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Search Skills - Skill Exchange</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="skills.php">My Skills</a>
        <a href="search.php" class="active">Search Skills</a>
        <a href="requests.php">Requests</a>
        <a href="feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Community Directory</span>
    <h2>Search Skills</h2>

    <?php if ($msg_success): ?>
        <div class="alert alert-success"><?= $msg_success ?></div>
    <?php endif; ?>
    <?php if ($msg_error): ?>
        <div class="alert alert-error"><?= $msg_error ?></div>
    <?php endif; ?>

    <form method="GET" action="search.php">
        <input type="text" name="q" placeholder="Search by skill name..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        <select name="category">
            <option value="">-- All Categories --</option>
            <option value="Programming"        <?= (($_GET['category'] ?? '') === 'Programming')        ? 'selected' : '' ?>>Programming</option>
            <option value="Graphic Design"     <?= (($_GET['category'] ?? '') === 'Graphic Design')     ? 'selected' : '' ?>>Graphic Design</option>
            <option value="Photography"        <?= (($_GET['category'] ?? '') === 'Photography')        ? 'selected' : '' ?>>Photography</option>
            <option value="Language Learning"  <?= (($_GET['category'] ?? '') === 'Language Learning')  ? 'selected' : '' ?>>Language Learning</option>
            <option value="Content Creation"   <?= (($_GET['category'] ?? '') === 'Content Creation')   ? 'selected' : '' ?>>Content Creation</option>
            <option value="Music"              <?= (($_GET['category'] ?? '') === 'Music')              ? 'selected' : '' ?>>Music</option>
            <option value="Cooking"            <?= (($_GET['category'] ?? '') === 'Cooking')            ? 'selected' : '' ?>>Cooking</option>
            <option value="Writing"            <?= (($_GET['category'] ?? '') === 'Writing')            ? 'selected' : '' ?>>Writing</option>
            <option value="Marketing"          <?= (($_GET['category'] ?? '') === 'Marketing')          ? 'selected' : '' ?>>Marketing</option>
            <option value="Video Editing"      <?= (($_GET['category'] ?? '') === 'Video Editing')      ? 'selected' : '' ?>>Video Editing</option>
            <option value="Fitness &amp; Sports"   <?= (($_GET['category'] ?? '') === 'Fitness & Sports')   ? 'selected' : '' ?>>Fitness &amp; Sports</option>
            <option value="Business &amp; Finance" <?= (($_GET['category'] ?? '') === 'Business & Finance') ? 'selected' : '' ?>>Business &amp; Finance</option>
            <option value="Public Speaking"    <?= (($_GET['category'] ?? '') === 'Public Speaking')    ? 'selected' : '' ?>>Public Speaking</option>
            <option value="Data Science"       <?= (($_GET['category'] ?? '') === 'Data Science')       ? 'selected' : '' ?>>Data Science</option>
        </select>
        <button type="submit">Search</button>
    </form>

    <?php if ($searched): ?>
        <h2 style="margin-top:30px;">Results</h2>
        <table>
            <tr>
                <th>Provider Name</th>
                <th>Skill</th>
                <th>Category</th>
                <th>Pricing &amp; Payment</th>
                <th>Contact</th>
                <th>Action</th>
            </tr>
            <?php if (count($results) == 0): ?>
                <tr><td colspan="6">No matching skills found.</td></tr>
            <?php else: ?>
                <?php foreach ($results as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['name']) ?></td>
                        <td><?= htmlspecialchars($r['skill_name']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($r['category']) ?></span></td>
                        <td>
                            <?php if ($r['payment_type'] === 'free'): ?>
                                <span class="badge badge-free">FREE</span>
                            <?php else: ?>
                                <span class="badge badge-paid">PAID: ৳<?= htmlspecialchars($r['price']) ?></span>
                                <div style="font-size:12px; margin-top:4px; color:#94a3b8;">
                                    <b>Methods:</b> <?= htmlspecialchars($r['payment_methods']) ?>
                                    <?php if ($r['bkash_number']): ?><br><b>bKash:</b> <?= htmlspecialchars($r['bkash_number']) ?><?php endif; ?>
                                    <?php if ($r['nagad_number']): ?><br><b>Nagad:</b> <?= htmlspecialchars($r['nagad_number']) ?><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($r['email']) ?>
                            <?php if (!empty($r['phone'])): ?>
                                <br><span style="font-size:12px; color:#94a3b8;">📞 <?= htmlspecialchars($r['phone']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- Inline form so each button POSTs only its own provider_id + skill_id -->
                            <form method="POST" action="send_request.php">
                                <input type="hidden" name="provider_id" value="<?= intval($r['user_id']) ?>">
                                <input type="hidden" name="skill_id"    value="<?= intval($r['skill_id']) ?>">
                                <!-- Preserve current search params so we can redirect back to same results -->
                                <input type="hidden" name="redirect_q"        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                                <input type="hidden" name="redirect_category"  value="<?= htmlspecialchars($_GET['category'] ?? '') ?>">
                                <button type="submit" class="btn-small">Send Request</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
