<?php
require_once 'config.php';

$conn = getConnection();

// ====== TABEL USERS (dengan role) ======
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sql) === TRUE) {
    echo "✅ Tabel 'users' berhasil dibuat atau sudah ada.<br>";
} else {
    echo "❌ Error membuat tabel users: " . $conn->error . "<br>";
}

// Tambah kolom role jika belum ada (untuk update tabel lama)
$checkRole = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
if ($checkRole->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER password");
    echo "✅ Kolom 'role' ditambahkan ke tabel users.<br>";
}

// Insert default admin
$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$checkSql = "SELECT id FROM users WHERE username = ?";
$stmt = $conn->prepare($checkSql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $insertSql = "INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')";
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("ss", $username, $hashed_password);
    
    if ($insertStmt->execute()) {
        echo "✅ User admin berhasil ditambahkan (admin/admin123, role: admin).<br>";
    }
} else {
    // Update role existing admin to 'admin'
    $conn->query("UPDATE users SET role='admin' WHERE username='admin'");
    echo "✅ User admin sudah ada, role diset ke 'admin'.<br>";
}

// ====== TABEL GALERI ======
$sqlGaleri = "CREATE TABLE IF NOT EXISTS galeri (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) DEFAULT NULL,
    filename VARCHAR(255) NOT NULL,
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sqlGaleri) === TRUE) {
    echo "✅ Tabel 'galeri' berhasil dibuat atau sudah ada.<br>";
} else {
    echo "❌ Error membuat tabel galeri: " . $conn->error . "<br>";
}

// ====== TABEL KOMENTAR ======
$sqlKomentar = "CREATE TABLE IF NOT EXISTS komentar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    pesan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sqlKomentar) === TRUE) {
    echo "✅ Tabel 'komentar' berhasil dibuat atau sudah ada.<br>";
} else {
    echo "❌ Error membuat tabel komentar: " . $conn->error . "<br>";
}

// ====== BUAT FOLDER UPLOADS ======
$uploadDir = __DIR__ . '/uploads/galeri';
if (!is_dir($uploadDir)) {
    if (mkdir($uploadDir, 0755, true)) {
        echo "✅ Folder 'uploads/galeri/' berhasil dibuat.<br>";
    } else {
        echo "❌ Gagal membuat folder uploads/galeri/<br>";
    }
} else {
    echo "✅ Folder 'uploads/galeri/' sudah ada.<br>";
}

echo "<br><b>Setup selesai!</b> <a href='login.php'>Ke halaman Login</a>";

$conn->close();
?>
