//<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
echo "Logged in as " . htmlspecialchars($_SESSION['name']) . " (role: " . htmlspecialchars($_SESSION['role']) . ")";



// This is a placeholder for the dashboard file

