<?php
require 'db.php';

function getAllUsers(PDO $pdo): array {
    return $pdo->query(
        'SELECT firstname, lastname, email, role, created_at
         FROM Users
         ORDER BY created_at DESC'
    )->fetchAll();
}

function addUser(PDO $pdo, array $data): array {
    $fn = trim($data['firstname'] ?? '');
    $ln = trim($data['lastname'] ?? '');
    $em = trim($data['email'] ?? '');
    $pw = $data['password'] ?? '';
    $ro = $data['role'] ?? 'Member';

    $errors = [];

    if ($fn === '') $errors['firstname'] = 'First name is required.';
    if ($ln === '') $errors['lastname'] = 'Last name is required.';

    if ($em === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format.';
    }

    if ($pw === '') {
        $errors['password'] = 'Password is required.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $pw)) {
        $errors['password'] = 'Password must be at least 8 characters and include one uppercase letter, one lowercase letter, and one number.';
    }

    if (!in_array($ro, ['Admin', 'Member'], true)) {
        $errors['role'] = 'Invalid role.';
    }

    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    $check = $pdo->prepare('SELECT id FROM Users WHERE email = ?');
    $check->execute([$em]);
    if ($check->fetch()) {
        return ['success' => false, 'errors' => ['email' => 'Email is already registered.']];
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO Users (firstname, lastname, password, email, role, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$fn, $ln, password_hash($pw, PASSWORD_DEFAULT), $em, $ro]);

        return ['success' => true, 'message' => 'User added successfully.'];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => 'Could not add user.'];
    }
}