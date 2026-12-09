<?php
// ============================================================
// send_request.php
// Handles the "Request পাঠাও" form submission from search.php.
// Inserts a new row into exchange_requests and redirects back.
// ============================================================

require "config/auth_check.php";
require "config/db.php";

// ------------------------------------------------------------------
// 1. Only accept POST requests
// ------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: search.php");
    exit();
}

// ------------------------------------------------------------------
// 2. Sanitize & validate incoming POST values
// ------------------------------------------------------------------
$requester_id = intval($_SESSION['user_id']);      // logged-in user
$provider_id  = intval($_POST['provider_id'] ?? 0); // skill owner
$skill_id     = intval($_POST['skill_id']    ?? 0); // the skill being requested

// Preserve search params so the redirect puts the user back on the same results page
$redirect_q        = urlencode(trim($_POST['redirect_q']       ?? ''));
$redirect_category = urlencode(trim($_POST['redirect_category'] ?? ''));

// Build the redirect URL (back to search.php with same query)
$redirect_base = "search.php?q={$redirect_q}&category={$redirect_category}";

// ------------------------------------------------------------------
// 3. Basic validation: provider and skill must be provided
// ------------------------------------------------------------------
if ($provider_id <= 0 || $skill_id <= 0) {
    header("Location: {$redirect_base}&msg_error=" . urlencode("Invalid request. Please try again."));
    exit();
}

// ------------------------------------------------------------------
// 4. Prevent a user from sending a request to their own skill listing
// ------------------------------------------------------------------
if ($requester_id === $provider_id) {
    header("Location: {$redirect_base}&msg_error=" . urlencode("You cannot send a request to your own skill listing."));
    exit();
}

// ------------------------------------------------------------------
// 5. Check for an existing pending request (same requester + provider + skill)
// ------------------------------------------------------------------
$check = $conn->prepare("
    SELECT request_id
    FROM exchange_requests
    WHERE sender_id   = :requester_id
      AND receiver_id = :provider_id
      AND skill_id    = :skill_id
      AND status      = 'Pending'
");
$check->execute([
    "requester_id" => $requester_id,
    "provider_id"  => $provider_id,
    "skill_id"     => $skill_id,
]);

if ($check->rowCount() > 0) {
    header("Location: {$redirect_base}&msg_error=" . urlencode("You already have a pending request for this skill from this provider."));
    exit();
}

// ------------------------------------------------------------------
// 6. Insert the new request
// ------------------------------------------------------------------
$insert = $conn->prepare("
    INSERT INTO exchange_requests (sender_id, receiver_id, skill_id, status, created_at)
    VALUES (:requester_id, :provider_id, :skill_id, 'Pending', NOW())
");
$insert->execute([
    "requester_id" => $requester_id,
    "provider_id"  => $provider_id,
    "skill_id"     => $skill_id,
]);

// ------------------------------------------------------------------
// 7. Redirect back to search.php with a success message
// ------------------------------------------------------------------
header("Location: {$redirect_base}&msg_success=" . urlencode("Request sent successfully!"));
exit();
?>
