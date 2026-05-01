<?php
session_start();
include '../config/koneksi.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

$id_transaksi = $_POST['id_transaksi'] ?? '';
$tanggal = $_POST['tanggal'] ?? '';
$jenis_transaksi = $_POST['jenis_transaksi'] ?? '';
$id_akun = $_POST['id_akun'] ?? '';
$id_siswa = $_POST['id_siswa'] ?? null;
$id_rab = $_POST['id_rab'] ?? null;
$keterangan = $_POST['keterangan'] ?? '';
$debit = $_POST['debit'] ?? 0;
$kredit = $_POST['kredit'] ?? 0;
$tahun_spp = $_POST['tahun_spp'] ?? null;
$bulan_terpilih = $_POST['bulan_terpilih'] ?? '[]';

// Validasi dasar
if (!$tanggal || !$jenis_transaksi || !$id_akun) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

// Validasi debit/kredit
if ($jenis_transaksi == 'pemasukan' && $debit <= 0) {
    echo json_encode(['success' => false, 'message' => 'Jumlah pemasukan harus lebih dari 0']);
    exit;
}

if ($jenis_transaksi == 'pengeluaran' && $kredit <= 0) {
    echo json_encode(['success' => false, 'message' => 'Jumlah pengeluaran harus lebih dari 0']);
    exit;
}

// Cek apakah akun SPP
$cek_akun = mysqli_query($conn, "SELECT nama_akun FROM akun WHERE id_akun = '$id_akun'");
if (!$cek_akun) {
    echo json_encode(['success' => false, 'message' => 'Error query akun: ' . mysqli_error($conn)]);
    exit;
}
$akun_data = mysqli_fetch_assoc($cek_akun);
$is_spp = $akun_data && stripos($akun_data['nama_akun'], 'spp') !== false;

// Proses keterangan untuk SPP
if ($is_spp && $jenis_transaksi == 'pemasukan') {
    if (!$id_siswa) {
        echo json_encode(['success' => false, 'message' => 'Siswa harus dipilih untuk pembayaran SPP']);
        exit;
    }
    
    $bulan_array = json_decode($bulan_terpilih, true);
    if (empty($bulan_array)) {
        echo json_encode(['success' => false, 'message' => 'Pilih minimal 1 bulan untuk pembayaran SPP']);
        exit;
    }
    
    if (!$tahun_spp) {
        echo json_encode(['success' => false, 'message' => 'Tahun SPP harus diisi']);
        exit;
    }
    
    // Format keterangan SPP sesuai permintaan
    if (count($bulan_array) == 1) {
        $keterangan = "Pembayaran SPP Bulan " . $bulan_array[0] . " " . $tahun_spp;
    } else {
        $bulan_list = implode(', ', $bulan_array);
        $keterangan = "Pembayaran SPP Bulan " . $bulan_list . " " . $tahun_spp . " (" . count($bulan_array) . " bulan)";
    }
}

// Siapkan nilai debit/kredit
$debit_value = ($jenis_transaksi == 'pemasukan') ? $debit : 0;
$kredit_value = ($jenis_transaksi == 'pengeluaran') ? $kredit : 0;

// Simpan ke database
if ($id_transaksi) {
    // Update
    $query = "UPDATE transaksi SET 
              tanggal = '$tanggal',
              id_akun = '$id_akun',
              id_siswa = " . ($id_siswa ? "'$id_siswa'" : "NULL") . ",
              id_rab = " . ($id_rab ? "'$id_rab'" : "NULL") . ",
              keterangan = '" . mysqli_real_escape_string($conn, $keterangan) . "',
              debit = '$debit_value',
              kredit = '$kredit_value'
              WHERE id_transaksi = '$id_transaksi'";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'Transaksi berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal update: ' . mysqli_error($conn)]);
    }
} else {
    // Insert
    $query = "INSERT INTO transaksi (tanggal, id_akun, id_siswa, id_rab, keterangan, debit, kredit, created_at) 
              VALUES ('$tanggal', '$id_akun', " . ($id_siswa ? "'$id_siswa'" : "NULL") . ", " . 
              ($id_rab ? "'$id_rab'" : "NULL") . ", '" . mysqli_real_escape_string($conn, $keterangan) . "', 
              '$debit_value', '$kredit_value', NOW())";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'Transaksi berhasil disimpan']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal simpan: ' . mysqli_error($conn)]);
    }
}

mysqli_close($conn);
?>