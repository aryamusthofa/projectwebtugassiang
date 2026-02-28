<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: komentar.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: komentar.php');
    exit;
}

$conn = getConnection();
$stmt = $conn->prepare("DELETE FROM komentar WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$conn->close();

header('Location: komentar.php');
exit;
?>
