<?php
require "config/auth_check.php";
require "config/db.php";

$user_id = $_SESSION['user_id'];
$error = "";
$success = isset($_GET['msg_success']) ? $_GET['msg_success'] : "";

// ---- Edit a skill link loader ----
$edit_mode = false;
$edit_skill = null;

if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("
        SELECT us.*, s.skill_name, s.category 
        FROM user_skills us 
        JOIN skills s ON us.skill_id = s.skill_id 
        WHERE us.user_skill_id = :id AND us.user_id = :uid
    ");
    $stmt->execute(["id" => $edit_id, "uid" => $user_id]);
    $edit_skill = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($edit_skill) {
        $edit_mode = true;
    }
}

// ---- Add or Edit form handler ----
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_skill']) || isset($_POST['edit_skill'])) {
        $is_edit = isset($_POST['edit_skill']);
        $skill_name = trim($_POST['skill_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $payment_type = $_POST['payment_type'] ?? 'free';
        
        $price = null;
        $payment_methods_str = null;
        $bkash_number = null;
        $nagad_number = null;

        if ($payment_type === 'paid') {
            $price = floatval($_POST['price'] ?? 0);
            if ($price <= 0) {
                $error = "Please specify a valid price (greater than 0) for your paid skill.";
            }
            
            $methods = $_POST['payment_methods'] ?? [];
            if (empty($methods)) {
                $error = "Please select at least one payment method for paid skill.";
            } else {
                $payment_methods_str = implode(',', $methods);
                if (in_array('bKash', $methods)) {
                    $bkash_number = trim($_POST['bkash_number'] ?? '');
                    if (empty($bkash_number)) {
                        $error = "Please enter your bKash number.";
                    }
                }
                if (in_array('Nagad', $methods)) {
                    $nagad_number = trim($_POST['nagad_number'] ?? '');
                    if (empty($nagad_number)) {
                        $error = "Please enter your Nagad number.";
                    }
                }
            }
        }

        if (empty($error)) {
            // Find or create general skill
            $check = $conn->prepare("SELECT skill_id FROM skills WHERE skill_name = :name AND category = :cat");
            $check->execute(["name" => $skill_name, "cat" => $category]);
            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $skill_id = $existing['skill_id'];
            } else {
                $insert = $conn->prepare("INSERT INTO skills (skill_name, category) VALUES (:name, :cat)");
                $insert->execute(["name" => $skill_name, "cat" => $category]);
                $skill_id = $conn->lastInsertId();
            }

            if ($is_edit) {
                $user_skill_id = intval($_POST['user_skill_id']);

                // Prevent duplicate linking (except for the current row we are editing)
                $dupCheck = $conn->prepare("
                    SELECT user_skill_id FROM user_skills 
                    WHERE user_id = :uid AND skill_id = :sid AND user_skill_id != :id
                ");
                $dupCheck->execute(["uid" => $user_id, "sid" => $skill_id, "id" => $user_skill_id]);

                if ($dupCheck->rowCount() > 0) {
                    $error = "You have already added this skill.";
                } else {
                    $stmt = $conn->prepare("
                        UPDATE user_skills 
                        SET skill_id = :sid, payment_type = :pt, price = :price, payment_methods = :pm, bkash_number = :bkash, nagad_number = :nagad 
                        WHERE user_skill_id = :id AND user_id = :uid
                    ");
                    $stmt->execute([
                        "sid" => $skill_id,
                        "pt" => $payment_type,
                        "price" => $price,
                        "pm" => $payment_methods_str,
                        "bkash" => $bkash_number,
                        "nagad" => $nagad_number,
                        "id" => $user_skill_id,
                        "uid" => $user_id
                    ]);
                    header("Location: skills.php?msg_success=" . urlencode("Skill updated successfully."));
                    exit();
                }
            } else {
                // Prevent duplicate linking of same skill to same user
                $dupCheck = $conn->prepare("SELECT user_skill_id FROM user_skills WHERE user_id = :uid AND skill_id = :sid");
                $dupCheck->execute(["uid" => $user_id, "sid" => $skill_id]);

                if ($dupCheck->rowCount() > 0) {
                    $error = "You have already added this skill.";
                } else {
                    $link = $conn->prepare("
                        INSERT INTO user_skills (user_id, skill_id, payment_type, price, payment_methods, bkash_number, nagad_number) 
                        VALUES (:uid, :sid, :pt, :price, :pm, :bkash, :nagad)
                    ");
                    $link->execute([
                        "uid" => $user_id,
                        "sid" => $skill_id,
                        "pt" => $payment_type,
                        "price" => $price,
                        "pm" => $payment_methods_str,
                        "bkash" => $bkash_number,
                        "nagad" => $nagad_number
                    ]);
                    $success = "Skill added successfully.";
                }
            }
        }
    }
}

// ---- Delete a skill link ----
if (isset($_GET['delete'])) {
    $user_skill_id = intval($_GET['delete']);
    $del = $conn->prepare("DELETE FROM user_skills WHERE user_skill_id = :id AND user_id = :uid");
    $del->execute(["id" => $user_skill_id, "uid" => $user_id]);
    header("Location: skills.php");
    exit();
}

// ---- Fetch this user's skills ----
$stmt = $conn->prepare("
    SELECT us.user_skill_id, us.payment_type, us.price, us.payment_methods, us.bkash_number, us.nagad_number, s.skill_name, s.category
    FROM user_skills us
    JOIN skills s ON us.skill_id = s.skill_id
    WHERE us.user_id = :uid
");
$stmt->execute(["uid" => $user_id]);
$mySkills = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Skills - Skill Exchange</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">Profile</a>
        <a href="skills.php" class="active">My Skills</a>
        <a href="search.php">Search Skills</a>
        <a href="requests.php">Requests</a>
        <a href="feedback.php">Feedback</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <span class="eyebrow">Skill Inventory</span>
    <h2><?= $edit_mode ? 'Edit My Skill' : 'Manage My Skills' ?></h2>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST" action="skills.php">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="user_skill_id" value="<?= intval($edit_skill['user_skill_id']) ?>">
        <?php endif; ?>

        <label>Skill Name</label>
        <input type="text" name="skill_name" id="skillNameInput" list="skillSuggestions" placeholder="Skill Name (e.g. Web Development)" required value="<?= htmlspecialchars($edit_skill['skill_name'] ?? '') ?>">
        <datalist id="skillSuggestions"></datalist>
        
        <label>Category</label>
        <select name="category" id="categorySelect" required onchange="updateSkillSuggestions(this.value)">
            <option value="">-- Select Category --</option>
            <option value="Programming" <?= (($edit_skill['category'] ?? '') === 'Programming') ? 'selected' : '' ?>>Programming</option>
            <option value="Graphic Design" <?= (($edit_skill['category'] ?? '') === 'Graphic Design') ? 'selected' : '' ?>>Graphic Design</option>
            <option value="Photography" <?= (($edit_skill['category'] ?? '') === 'Photography') ? 'selected' : '' ?>>Photography</option>
            <option value="Language Learning" <?= (($edit_skill['category'] ?? '') === 'Language Learning') ? 'selected' : '' ?>>Language Learning</option>
            <option value="Content Creation" <?= (($edit_skill['category'] ?? '') === 'Content Creation') ? 'selected' : '' ?>>Content Creation</option>
            <option value="Music" <?= (($edit_skill['category'] ?? '') === 'Music') ? 'selected' : '' ?>>Music</option>
            <option value="Cooking" <?= (($edit_skill['category'] ?? '') === 'Cooking') ? 'selected' : '' ?>>Cooking</option>
            <option value="Writing" <?= (($edit_skill['category'] ?? '') === 'Writing') ? 'selected' : '' ?>>Writing</option>
            <option value="Marketing" <?= (($edit_skill['category'] ?? '') === 'Marketing') ? 'selected' : '' ?>>Marketing</option>
            <option value="Video Editing" <?= (($edit_skill['category'] ?? '') === 'Video Editing') ? 'selected' : '' ?>>Video Editing</option>
            <option value="Fitness &amp; Sports" <?= (($edit_skill['category'] ?? '') === 'Fitness & Sports') ? 'selected' : '' ?>>Fitness &amp; Sports</option>
            <option value="Business &amp; Finance" <?= (($edit_skill['category'] ?? '') === 'Business & Finance') ? 'selected' : '' ?>>Business &amp; Finance</option>
            <option value="Public Speaking" <?= (($edit_skill['category'] ?? '') === 'Public Speaking') ? 'selected' : '' ?>>Public Speaking</option>
            <option value="Data Science" <?= (($edit_skill['category'] ?? '') === 'Data Science') ? 'selected' : '' ?>>Data Science</option>
        </select>

        <label>Pricing Model</label>
        <div class="radio-group">
            <label class="radio-label">
                <input type="radio" name="payment_type" value="free" <?= (($edit_skill['payment_type'] ?? 'free') === 'free') ? 'checked' : '' ?> onclick="togglePaymentFields(false)">
                Free
            </label>
            <label class="radio-label">
                <input type="radio" name="payment_type" value="paid" <?= (($edit_skill['payment_type'] ?? 'free') === 'paid') ? 'checked' : '' ?> onclick="togglePaymentFields(true)">
                Paid
            </label>
        </div>

        <div id="payment-details-container" class="payment-details-container" style="display: <?= (($edit_skill['payment_type'] ?? 'free') === 'paid') ? 'block' : 'none' ?>;">
            <label>Price (BDT)</label>
            <input type="number" name="price" step="0.01" min="0" placeholder="Enter amount in BDT" value="<?= htmlspecialchars($edit_skill['price'] ?? '') ?>">

            <label>Accepted Payment Methods</label>
            <?php 
            $methods = explode(',', $edit_skill['payment_methods'] ?? '');
            ?>
            <div class="checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="payment_methods[]" value="bKash" <?= in_array('bKash', $methods) ? 'checked' : '' ?> onclick="toggleMethodNumber('bkash', this.checked)">
                    bKash
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="payment_methods[]" value="Nagad" <?= in_array('Nagad', $methods) ? 'checked' : '' ?> onclick="toggleMethodNumber('nagad', this.checked)">
                    Nagad
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="payment_methods[]" value="Cash" <?= in_array('Cash', $methods) ? 'checked' : '' ?>>
                    Cash
                </label>
            </div>

            <div id="bkash-number-container" class="payment-method-fields" style="display: <?= in_array('bKash', $methods) ? 'block' : 'none' ?>;">
                <label>bKash Mobile Number</label>
                <input type="text" name="bkash_number" placeholder="017xxxxxxxx" value="<?= htmlspecialchars($edit_skill['bkash_number'] ?? '') ?>">
            </div>

            <div id="nagad-number-container" class="payment-method-fields" style="display: <?= in_array('Nagad', $methods) ? 'block' : 'none' ?>;">
                <label>Nagad Mobile Number</label>
                <input type="text" name="nagad_number" placeholder="017xxxxxxxx" value="<?= htmlspecialchars($edit_skill['nagad_number'] ?? '') ?>">
            </div>
        </div>

        <button type="submit" name="<?= $edit_mode ? 'edit_skill' : 'add_skill' ?>"><?= $edit_mode ? 'Save Changes' : 'Add Skill' ?></button>
        <?php if ($edit_mode): ?>
            <a href="skills.php" style="display:block; text-align:center; margin-top:15px; color:#94a3b8; font-weight:600; text-decoration:none;">Cancel Edit</a>
        <?php endif; ?>
    </form>

    <h2 style="margin-top:30px;">My Skill List</h2>
    <table>
        <tr>
            <th>Skill Name</th>
            <th>Category</th>
            <th>Pricing & Payment</th>
            <th>Action</th>
        </tr>
        <?php if (count($mySkills) == 0): ?>
            <tr><td colspan="4">You haven't added any skills yet.</td></tr>
        <?php else: ?>
            <?php foreach ($mySkills as $skill): ?>
                <tr>
                    <td><?= htmlspecialchars($skill['skill_name']) ?></td>
                    <td><span class="badge"><?= htmlspecialchars($skill['category']) ?></span></td>
                    <td>
                        <?php if ($skill['payment_type'] === 'free'): ?>
                            <span class="badge badge-free">FREE</span>
                        <?php else: ?>
                            <span class="badge badge-paid">PAID: ৳<?= htmlspecialchars($skill['price']) ?></span>
                            <div style="font-size:12px; margin-top:4px; color:#94a3b8;">
                                <b>Methods:</b> <?= htmlspecialchars($skill['payment_methods']) ?>
                                <?php if ($skill['bkash_number']): ?><br><b>bKash:</b> <?= htmlspecialchars($skill['bkash_number']) ?><?php endif; ?>
                                <?php if ($skill['nagad_number']): ?><br><b>Nagad:</b> <?= htmlspecialchars($skill['nagad_number']) ?><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a class="btn-small btn-edit" style="margin-right:5px;" href="skills.php?edit=<?= $skill['user_skill_id'] ?>">Edit</a>
                        <a class="btn-small btn-delete" href="skills.php?delete=<?= $skill['user_skill_id'] ?>"
                           onclick="return confirm('Remove this skill?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
</div>

<script>
function togglePaymentFields(show) {
    var container = document.getElementById('payment-details-container');
    if (show) {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}

function toggleMethodNumber(method, show) {
    var container = document.getElementById(method + '-number-container');
    if (show) {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}

// Skill name suggestions per category (5-6 per category)
var skillSuggestions = {
    'Programming':         ['Web Development', 'Python Programming', 'JavaScript Development', 'Mobile App Development', 'Database Management', 'C++ Programming'],
    'Graphic Design':      ['Logo Design', 'UI/UX Design', 'Photoshop Editing', 'Illustrator Design', 'Poster & Flyer Design', 'Brand Identity Design'],
    'Photography':         ['Portrait Photography', 'Product Photography', 'Wedding Photography', 'Photo Editing & Retouching', 'Street Photography', 'Event Photography'],
    'Language Learning':   ['English Speaking', 'IELTS Preparation', 'Spoken Bangla', 'Arabic Language', 'French Language', 'Japanese Language'],
    'Content Creation':    ['Blog Content Writing', 'Social Media Content', 'YouTube Script Writing', 'Copywriting', 'Podcast Production', 'Newsletter Writing'],
    'Music':               ['Guitar Lessons', 'Vocal Training & Singing', 'Music Production', 'Piano Lessons', 'Music Theory', 'Beat Making'],
    'Cooking':             ['Bengali Home Cooking', 'Baking & Pastry', 'Continental Cooking', 'Healthy Meal Prep', 'Street Food Recipes', 'Dessert Making'],
    'Writing':             ['Creative Writing', 'Academic Essay Writing', 'Blog Writing', 'Proofreading & Editing', 'Storytelling', 'Report Writing'],
    'Marketing':           ['Digital Marketing', 'Social Media Marketing', 'SEO (Search Engine Optimization)', 'Email Marketing', 'Content Marketing', 'Facebook Ads'],
    'Video Editing':       ['Premiere Pro Editing', 'After Effects Motion Graphics', 'CapCut Editing', 'YouTube Video Editing', 'Color Grading', 'Short-form Video (Reels/TikTok)'],
    'Fitness & Sports':    ['Yoga Training', 'Gym & Strength Training', 'Football Coaching', 'Home Workout Plans', 'Nutrition & Diet Planning', 'Badminton Coaching'],
    'Business & Finance':  ['Accounting Basics', 'Excel for Business', 'Stock Market Basics', 'Business Plan Writing', 'Financial Planning', 'Entrepreneurship Mentoring'],
    'Public Speaking':     ['Presentation Skills', 'Debate Coaching', 'Voice & Delivery Training', 'Storytelling for Business', 'Confidence Building', 'Interview Preparation'],
    'Data Science':        ['Data Analysis with Python', 'Excel Data Analysis', 'Machine Learning Basics', 'Data Visualization', 'SQL for Data Analysis', 'Statistics for Data Science']
};

function updateSkillSuggestions(category) {
    // Clear existing datalist options
    var datalist = document.getElementById('skillSuggestions');
    datalist.innerHTML = '';

    // Populate with suggestions for the selected category (if any)
    var suggestions = skillSuggestions[category] || [];
    for (var i = 0; i < suggestions.length; i++) {
        var option = document.createElement('option');
        option.value = suggestions[i];
        datalist.appendChild(option);
    }
}

// On page load: if a category is already selected (edit mode), pre-populate suggestions
(function() {
    var categorySelect = document.getElementById('categorySelect');
    if (categorySelect && categorySelect.value) {
        updateSkillSuggestions(categorySelect.value);
    }
})();
</script>

</body>
</html>
