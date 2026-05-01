<?php
// File: ajax/transaksi_get.php
include '../config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID tidak ditemukan']);
    exit;
}

$id = (int)$_GET['id'];

$query = "SELECT t.*, a.nama_akun 
          FROM transaksi t 
          LEFT JOIN akun a ON t.id_akun = a.id_akun 
          WHERE t.id_transaksi = $id";

$result = mysqli_query($conn, $query);

if ($row = mysqli_fetch_assoc($result)) {
    echo json_encode([
        'success' => true,
        'data' => $row
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Data tidak ditemukan'
    ]);
}
?>