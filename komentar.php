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
$role = $_SESSION['role'] ?? 'user';

// Handle submit komentar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if (empty($nama) || empty($pesan)) {
        $error = "Nama dan pesan wajib diisi!";
    } else {
        $stmt = $conn->prepare("INSERT INTO komentar (nama, pesan) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama, $pesan);
        if ($stmt->execute()) {
            $success = "Komentar berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan komentar.";
        }
    }
}

// Ambil semua komentar
$result = $conn->query("SELECT * FROM komentar ORDER BY created_at DESC");
$komentar_list = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komentar - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Courier+New:wght@400;700&family=Georgia:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .comment-form {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            margin: 1.5rem 0;
            box-shadow: var(--shadow);
        }
        .comment-list {
            margin-top: 1.5rem;
        }
        .comment-item {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
            position: relative;
            transition: transform 0.2s ease;
        }
        .comment-item:hover {
            transform: translateX(4px);
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .comment-name {
            font-weight: 600;
            color: var(--accent);
        }
        .comment-time {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .comment-body {
            line-height: 1.6;
            color: var(--text-main);
        }
        .comment-delete {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            font-size: 0.7rem;
            cursor: pointer;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Daftar</a>

        <header class="header">
            <h1>💬 Halaman Komentar</h1>
            <p>Tulis dan lihat komentar</p>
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

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Form Komentar -->
        <div class="comment-form">
            <h3 style="margin-bottom: 1rem;">Tulis Komentar</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nama">Nama</label>
                    <input type="text" id="nama" name="nama" placeholder="Nama Anda..." required
                           value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="pesan">Pesan</label>
                    <textarea id="pesan" name="pesan" placeholder="Tulis pesan Anda..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Kirim Komentar</button>
            </form>
        </div>

        <!-- Daftar Komentar -->
        <div class="comment-list">
            <h3 style="margin-bottom: 1rem;">Semua Komentar (<?= count($komentar_list) ?>)</h3>
            <?php if (empty($komentar_list)): ?>
                <div class="empty-state">
                    <p>Belum ada komentar. Jadilah yang pertama!</p>
                </div>
            <?php else: ?>
                <?php foreach ($komentar_list as $k): ?>
                <div class="comment-item">
                    <?php if ($role === 'admin'): ?>
                    <a href="hapus_komentar.php?id=<?= $k['id'] ?>" class="comment-delete"
                       onclick="return confirm('Hapus komentar ini?')">Hapus</a>
                    <?php endif; ?>
                    <div class="comment-header">
                        <span class="comment-name"><?= htmlspecialchars($k['nama']) ?></span>
                        <span class="comment-time"><?= date('d/m/Y H:i', strtotime($k['created_at'])) ?></span>
                    </div>
                    <div class="comment-body">
                        <?= nl2br(htmlspecialchars($k['pesan'])) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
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
