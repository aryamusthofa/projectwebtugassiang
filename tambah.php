<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$errors = [];
$old = [
    'nisn' => '',
    'nama' => '',
    'jenis_kelamin' => 'L',
    'tanggal_lahir' => '',
    'alamat' => '',
    'kelas' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nisn = trim($_POST['nisn'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? 'L';
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
    $alamat = trim($_POST['alamat'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');

    $old = [
        'nisn' => $nisn,
        'nama' => $nama,
        'jenis_kelamin' => $jenis_kelamin,
        'tanggal_lahir' => $tanggal_lahir,
        'alamat' => $alamat,
        'kelas' => $kelas
    ];

    if (empty($nisn)) $errors[] = 'NISN wajib diisi.';
    if (empty($nama)) $errors[] = 'Nama wajib diisi.';
    if (!in_array($jenis_kelamin, ['L', 'P'])) $errors[] = 'Jenis kelamin tidak valid.';
    if (empty($tanggal_lahir)) $errors[] = 'Tanggal lahir wajib diisi.';
    if (empty($kelas)) $errors[] = 'Kelas wajib diisi.';

    if (empty($errors)) {
        $conn = getConnection();

        $stmt = $conn->prepare("SELECT id FROM siswa WHERE nisn = ?");
        $stmt->bind_param("s", $nisn);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'NISN sudah terdaftar. Gunakan NISN yang unik.';
        } else {
            $stmt = $conn->prepare("INSERT INTO siswa (nisn, nama, jenis_kelamin, tanggal_lahir, alamat, kelas) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $nisn, $nama, $jenis_kelamin, $tanggal_lahir, $alamat, $kelas);

            if ($stmt->execute()) {
                $conn->close();
                header('Location: index.php?sukses=tambah');
                exit;
            } else {
                $errors[] = 'Gagal menyimpan data: ' . $stmt->error;
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Siswa - Project D7</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Courier+New:wght@400;700&family=Georgia:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">← Kembali ke Daftar</a>

        <header class="header">
            <h1>➕ Tambah Data Siswa</h1>
            <p>Isi formulir dengan benar</p>
            <div class="theme-switcher">
                <label for="theme-select">Theme:</label>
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

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?php echo htmlspecialchars($e); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nisn">NISN *</label>
                    <input type="text" id="nisn" name="nisn" required
                           value="<?php echo htmlspecialchars($old['nisn']); ?>"
                           maxlength="20" placeholder="Contoh: 1234567890">
                </div>
                <div class="form-group">
                    <label for="nama">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" required
                           value="<?php echo htmlspecialchars($old['nama']); ?>"
                           maxlength="100" placeholder="Nama siswa">
                </div>
                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="L" <?php echo $old['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="P" <?php echo $old['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tanggal_lahir">Tanggal Lahir *</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required
                           value="<?php echo htmlspecialchars($old['tanggal_lahir']); ?>">
                </div>
                <div class="form-group">
                    <label for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" placeholder="Alamat lengkap"><?php echo htmlspecialchars($old['alamat']); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="kelas">Kelas *</label>
                    <input type="text" id="kelas" name="kelas" required
                           value="<?php echo htmlspecialchars($old['kelas']); ?>"
                           maxlength="20" placeholder="Contoh: 10-A, 11 IPA 1">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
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
