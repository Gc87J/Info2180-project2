

<?php
require 'db.php';



// --- Handle login POST ---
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

// Already logged in? Go straight to dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dolphin CRM – Login</title>
</head>
<body>
    <h1>Login</h1>
    <form id="login-form">
        <input type="email" name="email" placeholder="Email address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
        <p id="error" style="color:red;"></p>
    </form>

    <script>
    document.getElementById('login-form').onsubmit = async (e) => {
        e.preventDefault();
        const errorBox = document.getElementById('error');
        errorBox.textContent = '';

        const res = await fetch('login.php', {
            method: 'POST',
            body: new FormData(e.target)
        });
        const data = await res.json();

        if (data.success) {
            window.location.href = 'index.php';
        } else {
            errorBox.textContent = data.error;
        }
    };
    </script>
</body>
</html>