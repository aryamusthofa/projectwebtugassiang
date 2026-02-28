<?php
session_start();
require_once 'config.php';

// Cek Session
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getConnection();

// Pencarian (sama seperti index.php tapi tanpa pagination)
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

$sql = "SELECT nisn, nama, jenis_kelamin, tanggal_lahir, alamat, kelas FROM siswa {$where} ORDER BY nama ASC";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$siswa_list = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();

// Set Header untuk Download CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="data_siswa.csv"');

// Buat File CSV
$output = fopen('php://output', 'w');

// Header Kolom
fputcsv($output, ['NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Tanggal Lahir', 'Alamat', 'Kelas']);

// Data Baris
foreach ($siswa_list as $s) {
    fputcsv($output, [
        $s['nisn'],
        $s['nama'],
        $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
        $s['tanggal_lahir'],
        $s['alamat'],
        $s['kelas']
    ]);
}

fclose($output);
exit();
?>
