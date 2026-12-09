<?php
// Database connection settings
$host = "localhost";
$dbname = "skill_exchange";
$dbuser = "root";
$dbpass = "";   // default XAMPP MySQL password is empty

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
