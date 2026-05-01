<?php
include 'config/koneksi.php';
header('Content-Type: application/json');

$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y') - 1;

// Ambil data RAB untuk tahun yang diminta, join dengan akun
$query = mysqli_query($conn, "SELECT r.*, a.kode_akun, a.nama_akun, a.jenis 
                              FROM rab r 
                              LEFT JOIN akun a ON r.id_akun = a.id_akun 
                              WHERE r.tahun = $tahun
                              ORDER BY a.kode_akun ASC");

$data = [];
while($row = mysqli_fetch_assoc($query)) {
    $data[$row['id_akun']] = [
        'total_anggaran' => $row['total_anggaran'],
        'kode_akun' => $row['kode_akun'],
        'nama_akun' => $row['nama_akun'],
        'jenis' => $row['jenis']
    ];
}

echo json_encode(['success' => true, 'data' => $data]);
?>