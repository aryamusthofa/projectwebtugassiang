<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getConnection();
$error = '';
$success = '';
$activeTab = 'username'; // default tab

// Handle Ubah Username
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_username') {
        $activeTab = 'username';
        $new_username = trim($_POST['new_username']);
        $confirm_password = trim($_POST['confirm_password']);

        if (empty($new_username) || empty($confirm_password)) {
            $error = "Semua kolom wajib diisi!";
        } else {
            // Verifikasi password
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if (!password_verify($confirm_password, $user['password'])) {
                $error = "Password konfirmasi salah!";
            } else {
                // Cek username unik
                $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $checkStmt->bind_param("si", $new_username, $_SESSION['user_id']);
                $checkStmt->execute();
                $checkStmt->store_result();

                if ($checkStmt->num_rows > 0) {
                    $error = "Username sudah digunakan!";
                } else {
                    $updateStmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
                    $updateStmt->bind_param("si", $new_username, $_SESSION['user_id']);
                    if ($updateStmt->execute()) {
                        $_SESSION['username'] = $new_username;
                        $success = "Username berhasil diubah menjadi '$new_username'!";
                    } else {
                        $error = "Gagal mengubah username.";
                    }
                }
            }
        }
    }

    if ($_POST['action'] === 'change_password') {
        $activeTab = 'password';
        $current_password = trim($_POST['current_password']);
        $new_password = trim($_POST['new_password']);
        $confirm_new_password = trim($_POST['confirm_new_password']);

        if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
            $error = "Semua kolom wajib diisi!";
        } elseif ($new_password !== $confirm_new_password) {
            $error = "Password baru dan konfirmasi tidak cocok!";
        } else {
            // Verifikasi password lama
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if (!password_verify($current_password, $user['password'])) {
                $error = "Password lama salah!";
            } else {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updateStmt->bind_param("si", $hashed, $_SESSION['user_id']);
                if ($updateStmt->execute()) {
                    $success = "Password berhasil diubah!";
                } else {
                    $error = "Gagal mengubah password.";
                }
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Courier+New:wght@400;700&family=Georgia:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .tabs {
            display: flex;
            gap: 0;
            margin: 1.5rem 0 0;
            border-bottom: 2px solid var(--border);
        }
        .tab-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            background: none;
            color: var(--text-muted);
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        .tab-btn:hover {
            color: var(--text-main);
        }
        .tab-btn.active {
            color: var(--accent);
            border-bottom-color: var(--accent);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .settings-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin: 1.5rem 0;
            box-shadow: var(--shadow);
        }
        .password-wrapper {
            position: relative;
        }
        .password-wrapper input {
            padding-right: 3rem;
        }
        .toggle-password {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.1rem;
            padding: 0;
            line-height: 1;
        }
        .toggle-password:hover {
            color: var(--accent);
        }
        .user-info {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem 1.5rem;
            margin: 1.5rem 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
        }
        .user-info span {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .user-info strong {
            color: var(--accent);
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Daftar</a>

        <header class="header">
            <h1>⚙️ Pengaturan Akun</h1>
            <p>Ubah username atau password</p>
            <div class="theme-switcher">
                <select id="theme-select">
                    <option value="minimalist">Minimalist</option>
                    <option value="dark">Dark</option>
                    <option value="cyberpunk">Cyberpunk</option>
                    <option value="light">Light</option>
                    <option value="rgb">RGB</option>
                    <option value="vintage">Vintage</option>
                    <option value="specialforyou">Special For You</option>
                </select>
            </div>
        </header>

        <div class="user-info">
            <span>Login sebagai: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
            <span>Role: <strong><?= htmlspecialchars($_SESSION['role'] ?? 'user') ?></strong></span>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-btn <?= $activeTab === 'username' ? 'active' : '' ?>" onclick="switchTab('username')">Ubah Username</button>
            <button class="tab-btn <?= $activeTab === 'password' ? 'active' : '' ?>" onclick="switchTab('password')">Ubah Password</button>
        </div>

        <!-- Tab: Ubah Username -->
        <div id="tab-username" class="tab-content <?= $activeTab === 'username' ? 'active' : '' ?>">
            <div class="settings-card">
                <h3 style="margin-bottom: 1rem;">Ubah Username</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="change_username">
                    <div class="form-group">
                        <label for="new_username">Username Baru</label>
                        <input type="text" id="new_username" name="new_username" 
                               value="<?= htmlspecialchars($_SESSION['username']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password_u">Konfirmasi Password (untuk verifikasi)</label>
                        <div class="password-wrapper">
                            <input type="password" id="confirm_password_u" name="confirm_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password_u', this)">👁️</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Username</button>
                </form>
            </div>
        </div>

        <!-- Tab: Ubah Password -->
        <div id="tab-password" class="tab-content <?= $activeTab === 'password' ? 'active' : '' ?>">
            <div class="settings-card">
                <h3 style="margin-bottom: 1rem;">Ubah Password</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label for="current_password">Password Lama</label>
                        <div class="password-wrapper">
                            <input type="password" id="current_password" name="current_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('current_password', this)">👁️</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="new_password">Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" id="new_password" name="new_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('new_password', this)">👁️</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_new_password">Konfirmasi Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" id="confirm_new_password" name="confirm_new_password" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_new_password', this)">👁️</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                </form>
            </div>
        </div>
    </div>

    <script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = '🙈';
        } else {
            input.type = 'password';
            btn.textContent = '👁️';
        }
    }

    function switchTab(tab) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
        document.getElementById('tab-' + tab).classList.add('active');
        event.target.classList.add('active');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const themeSelect = document.getElementById('theme-select');

        function setCookie(name, value, days) {
            let expires = "";
            if (days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + (value || "")  + expires + "; path=/";
        }

        function getCookie(name) {
            const nameEQ = name + "=";
            const ca = document.cookie.split(';');
            for(let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0)==' ') c = c.substring(1,c.length);
                if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
            }
            return null;
        }

        function applyTheme(theme) {
            document.body.setAttribute('data-theme', theme);
            if (themeSelect) themeSelect.value = theme;
        }

        const currentTheme = getCookie('theme') || 'minimalist';
        applyTheme(currentTheme);

        if (themeSelect) {
            themeSelect.addEventListener('change', function () {
                const selectedTheme = themeSelect.value;
                setCookie('theme', selectedTheme, 365);
                applyTheme(selectedTheme);
            });
        }
    });
    </script>
</body>
</html>
