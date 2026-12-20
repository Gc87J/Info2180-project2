<?php
session_start();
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

// Save a new contact to the database.
elseif ($action === 'add_contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Check whether a user is logged in.
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'You must be logged in to add a contact.'
            ]);
            exit;
        }
        $data = json_decode(file_get_contents('php://input'), true);

        $stmt = $conn->prepare(
            "INSERT INTO contacts (
                title, firstname, lastname, email, telephone,
                company, type, assigned_to, created_by
            ) VALUES (
                :title, :firstname, :lastname, :email, :telephone,
                :company, :type, :assigned_to, :created_by
            )"
        );

        $stmt->execute([
            ':title' => $data['title'],
            ':firstname' => $data['firstname'],
            ':lastname' => $data['lastname'],
            ':email' => $data['email'],
            ':telephone' => $data['telephone'],
            ':company' => $data['company'],
            ':type' => $data['type'],
            ':assigned_to' => $data['assigned_to'],
            ':created_by' => $_SESSION['user_id']
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Contact added successfully.'
        ]);

    } catch (PDOException $e) {
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to save contact.'
        ]);
    }
}   
?>
