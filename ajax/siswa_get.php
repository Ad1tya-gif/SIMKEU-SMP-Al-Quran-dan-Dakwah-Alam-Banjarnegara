<?php
include '../config/koneksi.php';
header('Content-Type: application/json');

// Cek apakah request method adalah GET
if($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

// Validasi parameter id
if(!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

// Validasi bahwa id adalah angka
$id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if($id === false || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID harus berupa angka positif']);
    exit;
}

// Gunakan prepared statement untuk keamanan
$query = "SELECT id_siswa, nis, nama_siswa, angkatan, kelas_saat_ini, status_aktif, no_telepon FROM siswa WHERE id_siswa = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>