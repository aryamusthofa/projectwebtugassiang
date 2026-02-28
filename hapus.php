<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php?error=id_invalid');
    exit;
}

$conn = getConnection();
$stmt = $conn->prepare("DELETE FROM siswa WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $conn->close();
    header('Location: index.php?sukses=hapus');
    exit;
}

$conn->close();
header('Location: index.php?error=hapus_gagal');
exit;
