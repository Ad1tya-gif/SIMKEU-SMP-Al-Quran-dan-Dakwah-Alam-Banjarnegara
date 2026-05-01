<?php
include '../config/koneksi.php';
session_start();

header('Content-Type: application/json');

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit();
}

$id_siswa = $_POST['id_siswa'];
$bulan = mysqli_real_escape_string($conn, $_POST['bulan']);
$tahun = (int)$_POST['tahun'];
$nominal = (float)$_POST['nominal'];
$metode = mysqli_real_escape_string($conn, $_POST['metode']);
$keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
$tanggal_bayar = date('Y-m-d');

if(empty($bulan)) {
    echo json_encode(['success' => false, 'message' => 'Bulan tidak boleh kosong']);
    exit();
}

// Proses bayar massal atau per siswa
$id_list = explode(',', $id_siswa);
$success_count = 0;
$error_count = 0;

foreach($id_list as $id) {
    $id = (int)$id;
    
    // Cek apakah sudah lunas
    $check = mysqli_query($conn, "SELECT id_pembayaran FROM pembayaran_spp 
                                  WHERE id_siswa=$id AND bulan='$bulan' AND tahun=$tahun AND status='lunas'");
    
    if(mysqli_num_rows($check) > 0) {
        $error_count++;
        continue;
    }
    
    // Insert atau update pembayaran
    $query = "INSERT INTO pembayaran_spp (id_siswa, bulan, tahun, nominal, status, tanggal_bayar, keterangan) 
              VALUES ($id, '$bulan', $tahun, $nominal, 'lunas', '$tanggal_bayar', '$keterangan')
              ON DUPLICATE KEY UPDATE 
              status='lunas', tanggal_bayar='$tanggal_bayar', nominal=$nominal, keterangan='$keterangan'";
    
    if(mysqli_query($conn, $query)) {
        $success_count++;
        
        // Catat ke jurnal transaksi (opsional)
        $query_jurnal = "INSERT INTO transaksi (tanggal, id_akun, debit, kredit, keterangan, id_siswa, bulan_spp, tahun_spp) 
                         VALUES ('$tanggal_bayar', 2, $nominal, 0, 'Pembayaran SPP bulan $bulan $tahun - $metode', $id, '$bulan', $tahun)";
        mysqli_query($conn, $query_jurnal);
    } else {
        $error_count++;
    }
}

if($success_count > 0) {
    echo json_encode(['success' => true, 'message' => "$success_count siswa berhasil dibayar"]);
} else {
    echo json_encode(['success' => false, 'message' => "Gagal memproses pembayaran"]);
}

mysqli_close($conn);
?>