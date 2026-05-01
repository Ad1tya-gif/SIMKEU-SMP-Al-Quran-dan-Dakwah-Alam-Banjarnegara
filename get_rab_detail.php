<?php
include 'config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID RAB tidak ditemukan']);
    exit();
}

$id_rab = mysqli_real_escape_string($conn, $_GET['id']);
$with_realisasi = isset($_GET['with_realisasi']) ? true : false;

// Ambil data RAB
$query_rab = "SELECT r.*, a.nama_akun, a.kode_akun 
              FROM rab r 
              LEFT JOIN akun a ON r.id_akun = a.id_akun 
              WHERE r.id_rab = '$id_rab'";
$result_rab = mysqli_query($conn, $query_rab);
$rab = mysqli_fetch_assoc($result_rab);

if (!$rab) {
    echo json_encode(['error' => 'Data RAB tidak ditemukan']);
    exit();
}

// Ambil detail komponen
$query_detail = "SELECT * FROM rab_detail WHERE id_rab = '$id_rab' ORDER BY id_rab_detail";
$result_detail = mysqli_query($conn, $query_detail);
$detail = [];
while ($row = mysqli_fetch_assoc($result_detail)) {
    $detail[] = $row;
}

$response = [
    'rab' => $rab,
    'detail' => $detail
];

// Jika diperlukan data realisasi
if ($with_realisasi) {
    // Hitung total realisasi dari transaksi yang disetujui
    $query_realisasi = "SELECT SUM(jumlah) as total_realisasi 
                        FROM transaksi 
                        WHERE id_rab = '$id_rab' AND status = 'disetujui'";
    $result_realisasi = mysqli_query($conn, $query_realisasi);
    $realisasi_data = mysqli_fetch_assoc($result_realisasi);
    $realisasi = $realisasi_data['total_realisasi'] ?? 0;
    $sisa = $rab['total_anggaran'] - $realisasi;
    
    $response['realisasi'] = $realisasi;
    $response['sisa'] = $sisa;
    
    // Ambil daftar transaksi terkait
    $query_transaksi = "SELECT * FROM transaksi WHERE id_rab = '$id_rab' ORDER BY tanggal DESC";
    $result_transaksi = mysqli_query($conn, $query_transaksi);
    $transaksi = [];
    while ($row = mysqli_fetch_assoc($result_transaksi)) {
        $transaksi[] = $row;
    }
    $response['transaksi'] = $transaksi;
}

echo json_encode($response);
?>