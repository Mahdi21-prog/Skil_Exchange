<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Skill Exchange Platform</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<nav>
    <div class="brand">Skill Exchange</div>
    <div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
            <a href="admin/login.php">Admin</a>
        <?php endif; ?>
    </div>
</nav>

<!-- ── Hero ───────────────────────────────────────────── -->
<div class="hero">
    <div class="hero-icon">🤝</div>
    <h1>Learn a Skill.<br>Teach a Skill.</h1>
    <p>Connect with people who want to share and learn skills —<br>no money involved, just knowledge exchange.</p>
    <div class="hero-actions">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="register.php" class="btn-primary">Get Started →</a>
            <a href="login.php"    class="btn-outline">Login</a>
        <?php else: ?>
            <a href="dashboard.php" class="btn-primary">Go to Dashboard →</a>
        <?php endif; ?>
    </div>
</div>

<!-- ── How It Works ───────────────────────────────────── -->
<section class="how-it-works">
    <h2 class="section-title">How It Works</h2>
    <p class="section-subtitle">Three simple steps to start exchanging skills with your community.</p>
    <div class="steps-grid">
        <div class="step-card">
            <div class="step-icon">👤</div>
            <div class="step-number">Step 1</div>
            <h3>Create Your Profile</h3>
            <p>Sign up and set up your profile. Tell the community who you are and what you're passionate about.</p>
        </div>
        <div class="step-card">
            <div class="step-icon">📋</div>
            <div class="step-number">Step 2</div>
            <h3>List Your Skills</h3>
            <p>Add the skills you can teach and the skills you want to learn. Be as specific as you like.</p>
        </div>
        <div class="step-card">
            <div class="step-icon">🔗</div>
            <div class="step-number">Step 3</div>
            <h3>Connect &amp; Exchange</h3>
            <p>Browse matches, send requests, and start exchanging knowledge — completely free, always.</p>
        </div>
    </div>
</section>

<!-- ── Footer ─────────────────────────────────────────── -->
<footer class="site-footer">
    <p>© 2026 Skill Exchange Platform &nbsp;|&nbsp; CSE 224 – DBMS Lab Project</p>
    <p class="footer-names">Nabil Abdullah Chowdhury &nbsp;&amp;&nbsp; Shahidul Islam Kamran</p>
</footer>

</body>
</html>
