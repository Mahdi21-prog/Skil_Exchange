# 🔄 Skill Exchange Platform

![Status](https://img.shields.io/badge/status-complete-brightgreen)
![PHP](https://img.shields.io/badge/PHP-8.2-777bb4)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1)
![License](https://img.shields.io/badge/course-CSE%20224%20DBMS%20Lab-blue)

A full-stack web platform where users can share and learn skills from one another — with the option to offer skills for free or for a fee, chosen entirely by the skill provider.

**Course:** CSE 224 — Database Management System Lab
**Institution:** Metropolitan University, Sylhet
**Submitted by:** Nabil Abdullah Chowdhury (242-115-158) & Shahidul Islam Kamran (242-115-178)

---

## 📌 Overview

The Skill Exchange Platform connects people who want to teach a skill with people who want to learn one. Users create profiles, list their skills (free or paid), search for others' skills, send exchange requests, and leave feedback after a completed exchange. An admin panel oversees the whole platform.

## ✨ Features

| Module | Description |
|---|---|
| 🔐 Authentication | Secure registration & login with hashed passwords and session management |
| 👤 Profile Management | View and update personal profile details |
| 🛠️ Skill Management | Add, view, and delete skills — mark as Free or Paid |
| 🔍 Skill Search | Search skills by name or category, view Free/Paid status |
| 🔁 Exchange Requests | Send, accept, reject requests with Pending / Accepted / Rejected status |
| ⭐ Feedback & Rating | Submit and view ratings/comments after an exchange |
| 🛡️ Admin Panel | Separate admin login to manage users, skills, requests, and feedback |

## 💼 Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Tools:** XAMPP, phpMyAdmin, VS Code

## 🗄️ Database Design

6 tables: `users`, `skills`, `user_skills`, `exchange_requests`, `feedback`, `admin` — linked with foreign keys and cascading deletes.

## 🚀 Getting Started (XAMPP)

1.Start **Apache** and **MySQL** in the XAMPP Control Panel.

2.Windows path: C:\xampp\htdocs\skill-exchange-platform-main\

3.Mac path: /Applications/XAMPP/htdocs/skill-exchange-platform-main/

4.Setup Admin link: http://localhost/skill-exchange-platform-main/setup_admin.php

5.Main site link: http://localhost/skill-exchange-platform-main/

6.Admin panel link: http://localhost/skill-exchange-platform-main/admin/login.php

## 📁 Folder Structure

    skill_exchange/
    ├── config/
    │   ├── db.php
    │   └── auth_check.php
    ├── admin/
    │   ├── login.php
    │   ├── logout.php
    │   ├── admin_auth_check.php
    │   ├── dashboard.php
    │   ├── manage_users.php
    │   ├── manage_skills.php
    │   ├── manage_requests.php
    │   └── manage_feedback.php
    ├── css/
    │   └── style.css
    ├── index.php
    ├── register.php
    ├── login.php
    ├── logout.php
    ├── dashboard.php
    ├── profile.php
    ├── skills.php              (Skill management: add/view/delete)
    ├── search.php              (Skill search)
    ├── requests.php            (Exchange request module)
    ├── feedback.php            (Feedback & rating module)
    ├── setup_admin.php
    └── database.sql            (Database schema)

## 🔒 Security Measures

- Passwords hashed with `password_hash()`
- PDO prepared statements throughout (SQL injection prevention)
- Server-side input & email validation
- Session-based authentication

## 🧪 Testing Tip

Register at least 2 different user accounts (use 2 different browsers or incognito mode) so you can test sending/accepting exchange requests between them.

## 📄 License

This project was created as part of a university course assignment and is intended for educational purposes.
