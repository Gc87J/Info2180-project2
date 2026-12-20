<?php
require 'users_model.php';

if (empty($_SESSION['user_id'])) { json(['success' => false, 'error' => 'Not logged in'], 401); }
if ($_SESSION['role'] !== 'Admin') { json(['success' => false, 'error' => 'Admin only'], 403); }

json(['success' => true, 'users' => getAllUsers($pdo)]);