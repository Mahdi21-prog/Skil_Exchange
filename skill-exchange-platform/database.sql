-- ===================================================
-- Skill Exchange Platform - Database Schema
-- Course: CSE 224 (Database Management System Lab)
-- ===================================================

CREATE DATABASE IF NOT EXISTS skill_exchange;
USE skill_exchange;

-- ---------------------------------------------------
-- Table 1: Users
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------
-- Table 2: Skills
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS skills (
    skill_id INT AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL
);

-- ---------------------------------------------------
-- Table 3: User_Skills (mapping table)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS user_skills (
    user_skill_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skill_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE CASCADE
);

-- ---------------------------------------------------
-- Table 4: Exchange_Requests
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS exchange_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    skill_id INT DEFAULT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(skill_id) ON DELETE SET NULL
);

-- ---------------------------------------------------
-- Table 5: Feedback
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS feedback (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ---------------------------------------------------
-- Table 6: Admin
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- NOTE: Admin account is created by running setup_admin.php once
-- (this safely hashes the password using PHP's password_hash function)

-- Sample skills for testing/demo
INSERT INTO skills (skill_name, category) VALUES
('Web Development', 'Programming'),
('Python Programming', 'Programming'),
('Logo Design', 'Graphic Design'),
('Photo Editing', 'Photography'),
('English Speaking', 'Language Learning'),
('Video Editing', 'Content Creation');
