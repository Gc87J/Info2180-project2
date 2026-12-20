<?php
session_start();

require_once 'database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// Reads the JSON body that fetch() sends.
function readJsonBody() {
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

// Set to true as soon as the login feature stores $_SESSION['user_id'].
// While false, a missing session falls back to user 1 so you can test without login.
define('REQUIRE_LOGIN', false);

// Id of the logged-in user. When REQUIRE_LOGIN is true, anonymous visitors are rejected.
function currentUserId() {
    if (!empty($_SESSION['user_id'])) {
        return (int) $_SESSION['user_id'];
    }
    if (REQUIRE_LOGIN) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in first.']);
        exit;
    }
    return 1;
}

// Sanitize free text before it is saved: trim, and strip control characters
// (keeps normal line breaks). SQL escaping is handled by prepared statements,
// and the page escapes output by writing it with textContent.
function cleanText($value) {
    $value = trim((string) $value);
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
}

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

// ===== CONTACT DETAILS + NOTES (added) =====

// Load one contact with the names of the creator and the assigned user.
elseif ($action === 'get_contact') {
    try {
        currentUserId(); // login check
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact.']);
            exit;
        }

        $stmt = $conn->prepare(
            "SELECT c.*,
                    CONCAT(a.firstname, ' ', a.lastname)   AS assigned_name,
                    CONCAT(cb.firstname, ' ', cb.lastname) AS created_by_name
             FROM contacts c
             LEFT JOIN users a  ON a.id  = c.assigned_to
             LEFT JOIN users cb ON cb.id = c.created_by
             WHERE c.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $contact = $stmt->fetch();

        if (!$contact) {
            echo json_encode(['success' => false, 'message' => 'Contact not found.']);
            exit;
        }

        echo json_encode(['success' => true, 'contact' => $contact]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to load contact.']);
    }
}

// List the notes for one contact, oldest first.
elseif ($action === 'get_notes') {
    try {
        currentUserId(); // login check
        $contactId = filter_var($_GET['contact_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact.']);
            exit;
        }

        $stmt = $conn->prepare(
            "SELECT n.id, n.comment, n.created_at,
                    CONCAT(u.firstname, ' ', u.lastname) AS author
             FROM notes n
             JOIN users u ON u.id = n.created_by
             WHERE n.contact_id = :contact_id
             ORDER BY n.created_at ASC"
        );
        $stmt->execute([':contact_id' => $contactId]);

        echo json_encode(['success' => true, 'notes' => $stmt->fetchAll()]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to load notes.']);
    }
}

// "Assign to me" button.
elseif ($action === 'assign_to_me' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = readJsonBody();
        $contactId = filter_var($data['contact_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact.']);
            exit;
        }

        $stmt = $conn->prepare(
            "UPDATE contacts SET assigned_to = :user_id, updated_at = NOW() WHERE id = :id"
        );
        $stmt->execute([':user_id' => currentUserId(), ':id' => $contactId]);

        echo json_encode(['success' => true, 'message' => 'Contact assigned to you.']);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to assign contact.']);
    }
}

// "Switch to Sales Lead / Support" button.
elseif ($action === 'switch_type' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        currentUserId(); // login check
        $data = readJsonBody();
        $contactId = filter_var($data['contact_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact.']);
            exit;
        }

        $stmt = $conn->prepare("SELECT type FROM contacts WHERE id = :id");
        $stmt->execute([':id' => $contactId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            echo json_encode(['success' => false, 'message' => 'Contact not found.']);
            exit;
        }

        // NOTE: the strings must match what the New Contact form saves.
        $newType = ($current === 'Support') ? 'Sales Lead' : 'Support';

        $stmt = $conn->prepare(
            "UPDATE contacts SET type = :type, updated_at = NOW() WHERE id = :id"
        );
        $stmt->execute([':type' => $newType, ':id' => $contactId]);

        echo json_encode([
            'success' => true,
            'message' => 'Contact type changed to ' . $newType . '.'
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to change contact type.']);
    }
}

// Add a note to a contact (also bumps the contact's updated_at).
elseif ($action === 'add_note' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = readJsonBody();
        $contactId = filter_var($data['contact_id'] ?? null, FILTER_VALIDATE_INT);
        $comment = cleanText($data['comment'] ?? '');

        if (!$contactId) {
            echo json_encode(['success' => false, 'message' => 'Invalid contact.']);
            exit;
        }
        if ($comment === '') {
            echo json_encode(['success' => false, 'message' => 'Please enter a note before saving.']);
            exit;
        }
        if (mb_strlen($comment) > 5000) {
            echo json_encode(['success' => false, 'message' => 'Note is too long (max 5000 characters).']);
            exit;
        }

        $check = $conn->prepare("SELECT id FROM contacts WHERE id = :id");
        $check->execute([':id' => $contactId]);
        if (!$check->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Contact not found.']);
            exit;
        }

        $conn->beginTransaction();

        $stmt = $conn->prepare(
            "INSERT INTO notes (contact_id, comment, created_by, created_at)
             VALUES (:contact_id, :comment, :user_id, NOW())"
        );
        $stmt->execute([
            ':contact_id' => $contactId,
            ':comment'    => $comment,
            ':user_id'    => currentUserId()
        ]);

        $stmt = $conn->prepare("UPDATE contacts SET updated_at = NOW() WHERE id = :id");
        $stmt->execute([':id' => $contactId]);

        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Note added successfully.']);

    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Unable to save note.']);
    }
}