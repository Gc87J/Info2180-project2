<?php
session_start();
require_once 'database.php';   // must create a $conn connection

// TEMP until real login is merged: delete this line later
$_SESSION['user_id'] = $_SESSION['user_id'] ?? 1;

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT id, title, firstname, lastname, email, company, type FROM contacts";
$params = [];

if ($filter === 'sales') {
    $sql .= " WHERE type = ?";
    $params[] = 'Sales Lead';
} elseif ($filter === 'support') {
    $sql .= " WHERE type = ?";
    $params[] = 'Support';
} elseif ($filter === 'mine') {
    $sql .= " WHERE assigned_to = ?";
    $params[] = $_SESSION['user_id'];
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);

header('Content-Type: application/json');
echo json_encode($stmt->fetchAll());
