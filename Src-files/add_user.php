<?php
require 'users_model.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json(['success' => false, 'error' => 'Invalid method'], 405);
}

if (empty($_SESSION['user_id'])) { json(['success' => false, 'error' => 'Not logged in'], 401); }
if ($_SESSION['role'] !== 'Admin') { json(['success' => false, 'error' => 'Admin only'], 403); }

$result = addUser($pdo, $_POST);
json($result, $result['success'] ? 200 : 422);