<?php
session_start();
require_once 'config.php';

// Cek Session
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'] ?? 'user';

$conn = getConnection();

// Konfigurasi Pagination
$limit = 5; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Pencarian
$search = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$where = '';
$params = [];
$types = '';

if (!empty($search)) {
    $where = "WHERE nama LIKE ? OR nisn LIKE ?";
    $searchParam = "%{$search}%";
    $params = [$searchParam, $searchParam];
    $types = "ss";
}

// Hitung Total Data (untuk pagination)
$countSql = "SELECT COUNT(*) as total FROM siswa {$where}";
$stmtCount = $conn->prepare($countSql);
if (!empty($params)) {
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$resultCount = $stmtCount->get_result();
$row = $resultCount->fetch_assoc();
$total_data = $row['total'];
$total_pages = ceil($total_data / $limit);

// Query Data dengan Limit & Offset
$sql = "SELECT * FROM siswa {$where} ORDER BY nama ASC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    // Tambahkan parameter limit dan offset
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();
$siswa_list = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Siswa - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Courier+New:wght@400;700&family=Georgia:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 2rem;
            gap: 0.5rem;
        }
        .pagination a {
            padding: 0.5rem 1rem;
            border: 1px solid var(--border-color);
            background-color: var(--card-bg);
            color: var(--text-color);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.2s;
        }
        .pagination a:hover {
            background-color: var(--hover-bg);
            border-color: var(--primary-color);
        }
        .pagination a.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        .pagination a.disabled {
            pointer-events: none;
            opacity: 0.5;
        }
        
        /* Logout Button */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .btn-logout {
            background-color: #dc2626;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.875rem;
        }
        .btn-logout:hover {
            background-color: #b91c1c;
        }

        .btn-export {
            background-color: #059669;
            color: white;
            white-space: nowrap;
        }
        .btn-export:hover {
            background-color: #047857;
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div>
                <h1>📚 Manajemen Data Siswa</h1>
                <p>Project D7 - Halo, <b><?= htmlspecialchars($_SESSION['username']) ?></b>!</p>
            </div>
            <div class="header-actions">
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
                <a href="pengaturan.php" class="btn btn-secondary btn-sm" style="white-space: nowrap;">⚙️ Pengaturan</a>
                <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin logout?')">Logout</a>
            </div>
        </header>

        <?php if (isset($_GET['sukses'])): ?>
            <div class="alert alert-success">
                <?php
                if ($_GET['sukses'] === 'tambah') echo 'Data siswa berhasil ditambahkan.';
                elseif ($_GET['sukses'] === 'edit') echo 'Data siswa berhasil diubah.';
                elseif ($_GET['sukses'] === 'hapus') echo 'Data siswa berhasil dihapus.';
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?php
                if ($_GET['error'] === 'nisn_duplikat') echo 'NISN sudah terdaftar. Gunakan NISN yang unik.';
                else echo htmlspecialchars($_GET['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="actions-bar" style="margin-bottom: 0.5rem;">
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="todo.php" class="btn btn-secondary">📝 To-Do List</a>
                <a href="galeri.php" class="btn btn-secondary">🖼️ Galeri</a>
                <a href="komentar.php" class="btn btn-secondary">💬 Komentar</a>
            </div>
        </div>

        <div class="actions-bar">
            <form class="search-form" method="GET" action="">
                <input type="text" name="cari" placeholder="Cari nama atau NISN..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-secondary">Cari</button>
            </form>
            <div style="display: flex; gap: 0.5rem;">
                <!-- Tombol Export -->
                <a href="export.php?cari=<?= urlencode($search) ?>" class="btn btn-export">Export CSV</a>
                <a href="tambah.php" class="btn btn-primary">+ Tambah Siswa</a>
            </div>
        </div>

        <div class="table-wrapper">
            <?php if (empty($siswa_list)): ?>
                <div class="empty-state">
                    <p><?= empty($search) ? 'Belum ada data siswa.' : 'Tidak ada hasil untuk "' . htmlspecialchars($search) . '"' ?></p>
                    <?php if (empty($search)): ?>
                        <a href="tambah.php" class="btn btn-primary">Tambah Siswa Pertama</a>
                    <?php else: ?>
                        <a href="index.php" class="btn btn-secondary">Tampilkan Semua</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>Jenis Kelamin</th>
                            <th>Tanggal Lahir</th>
                            <th>Kelas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswa_list as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['nisn']) ?></td>
                            <td><?= htmlspecialchars($s['nama']) ?></td>
                            <td><?= $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                            <td><?= date('d/m/Y', strtotime($s['tanggal_lahir'])) ?></td>
                            <td><?= htmlspecialchars($s['kelas']) ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="edit.php?id=<?= $s['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <?php if ($role === 'admin'): ?>
                                    <a href="hapus.php?id=<?= $s['id'] ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Yakin hapus data siswa ini?')">Hapus</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination Controls -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <!-- Prev Button -->
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&cari=<?= urlencode($search) ?>">&laquo; Prev</a>
                    <?php else: ?>
                        <a class="disabled">&laquo; Prev</a>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?>&cari=<?= urlencode($search) ?>" 
                           class="<?= $i == $page ? 'active' : '' ?>">
                           <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <!-- Next Button -->
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&cari=<?= urlencode($search) ?>">Next &raquo;</a>
                    <?php else: ?>
                        <a class="disabled">Next &raquo;</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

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
            if (themeSelect) {
                themeSelect.value = theme;
            }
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
