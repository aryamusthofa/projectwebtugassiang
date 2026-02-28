<?php
session_start();
require_once 'config.php';

// Cek sesi login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Cek role admin
if (($_SESSION['role'] ?? 'user') !== 'admin') {
    echo "<script>alert('Anda tidak memiliki izin!'); window.location.href='galeri.php';</script>";
    exit();
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn = getConnection();
    
    // Ambil nama file sebelum dihapus
    $stmt = $conn->prepare("SELECT filename FROM galeri WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $filename = $row['filename'];
        $filePath = __DIR__ . '/uploads/galeri/' . $filename;
        $thumbPath = __DIR__ . '/uploads/galeri/thumbs/' . $filename;

        // Hapus data dari database
        $deleteStmt = $conn->prepare("DELETE FROM galeri WHERE id = ?");
        $deleteStmt->bind_param("i", $id);
        
        if ($deleteStmt->execute()) {
            // Hapus file fisik jika ada
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            // Hapus thumbnail jika ada
            if (file_exists($thumbPath)) {
                unlink($thumbPath);
            }
            header("Location: galeri.php");
        } else {
            echo "Gagal menghapus data base.";
        }
    } else {
        echo "Gambar tidak ditemukan.";
    }
    
    $conn->close();
} else {
    header("Location: galeri.php");
}
?>
