<?php
require_once 'database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// Retrieve users for the Assigned To dropdown.
if ($action === 'get_users') {
    try {
        $stmt = $conn->prepare(
            "SELECT id, firstname, lastname FROM users ORDER BY firstname, lastname"
        );

        $stmt->execute();

        echo json_encode([
            'success' => true,
            'users' => $stmt->fetchAll()
        ]);

    } catch (PDOException $e) {
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to load users.'
        ]);
    }
}
?>
