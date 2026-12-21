<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        json(['success' => false, 'error' => 'Email and password are required.'], 422);
    }

    $stmt = $pdo->prepare('SELECT * FROM Users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        json(['success' => false, 'error' => 'Invalid email or password.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['name']    = $user['firstname'] . ' ' . $user['lastname'];

    json(['success' => true]);
}

if (!empty($_SESSION['user_id'])) {
    header('Location: DashBoard.html ');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dolphin CRM – Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body class="login-page">

    <header class="topbar">🐬 Dolphin CRM</header>

    <main class="login-container">
        <h1>Login</h1>
        <form id="login-form">
            <div class="form-group">
                <input type="email" name="email" placeholder="Email address" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn-primary">Login</button>
            <p id="error" class="error-message" hidden></p>
        </form>
    </main>

    <script>
    document.getElementById('login-form').onsubmit = async (e) => {
        e.preventDefault();
        const errorBox = document.getElementById('error');
        errorBox.textContent = '';
        errorBox.hidden = true;

        const res = await fetch('login.php', {
            method: 'POST',
            body: new FormData(e.target)
        });
        const data = await res.json();

        if (data.success) {
            window.location.href = 'DashBoard.html';
        } else {
            errorBox.textContent = data.error;
            errorBox.hidden = false;
        }
    };
    </script>
</body>
</html>