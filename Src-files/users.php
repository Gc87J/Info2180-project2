<?php
require 'db.php';

if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if ($_SESSION['role'] !== 'Admin') { header('Location: DashBoard.html'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dolphin CRM – Users</title>
    <link rel="stylesheet" href="users.css">
</head>
<body class="users-page">

    <header class="topbar">
        🐬 Dolphin CRM
        <small><?= htmlspecialchars($_SESSION['name']) ?> (<?= htmlspecialchars($_SESSION['role']) ?>)</small>
    </header>

    <div class="layout">
        <aside class="sidebar">
            <a href="DashBoard.html">Home</a>
            <a href="users.php" class="active">Users</a>
            <a href="#" id="logout-link">Logout</a>
        </aside>

        <main class="content">
            <div class="page-header">
                <h1>Users</h1>
                <button class="btn-primary" id="toggle-add-user">+ Add User</button>
            </div>

            <section id="add-user-panel" class="card" hidden>
                <h2>New User</h2>
                <form id="add-user-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="firstname" placeholder="Jane" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="lastname" placeholder="Doe" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="something@example.com" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" required>
                            <small>Min 8 chars, 1 uppercase, 1 lowercase, 1 number.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="Member">Member</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Save</button>
                    </div>
                    <p id="feedback"></p>
                </form>
            </section>

            <table class="users-table">
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>
                </thead>
                <tbody id="users-tbody">
                    <tr><td colspan="4">Loading…</td></tr>
                </tbody>
            </table>
        </main>
    </div>

    <script>
    const tbody = document.getElementById('users-tbody');
    const panel = document.getElementById('add-user-panel');
    const toggleBtn = document.getElementById('toggle-add-user');
    const form = document.getElementById('add-user-form');
    const feedback = document.getElementById('feedback');

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function loadUsers() {
        tbody.innerHTML = '<tr><td colspan="4">Loading…</td></tr>';
        try {
            const res = await fetch('get_user.php');
            const data = await res.json();

            if (!data.success || data.users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No users found.</td></tr>';
                return;
            }

            tbody.innerHTML = data.users.map(u => `
                <tr>
                    <td>${escapeHtml(u.firstname + ' ' + u.lastname)}</td>
                    <td>${escapeHtml(u.email)}</td>
                    <td>${escapeHtml(u.role)}</td>
                    <td>${escapeHtml(u.created_at)}</td>
                </tr>
            `).join('');
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="4">Failed to load users.</td></tr>';
        }
    }

    toggleBtn.onclick = () => {
        panel.hidden = !panel.hidden;
        if (!panel.hidden) {
            form.reset();
            feedback.textContent = '';
            if (form.firstname) form.firstname.focus();
        }
    };

    form.onsubmit = async (e) => {
        e.preventDefault();
        feedback.textContent = '';

        const res = await fetch('add_user.php', {
            method: 'POST',
            body: new FormData(form)
        });
        const data = await res.json();

        if (data.success) {
            feedback.style.color = 'green';
            feedback.textContent = data.message;
            form.reset();
            await loadUsers();
        } else {
            feedback.style.color = 'red';
            feedback.textContent = data.errors
                ? Object.values(data.errors).join(' ')
                : (data.error || 'Something went wrong.');
        }
    };

    document.getElementById('logout-link').onclick = async (e) => {
        e.preventDefault();
        await fetch('logout.php');
        window.location.href = 'login.php';
    };

    loadUsers();
    </script>
</body>
</html>


