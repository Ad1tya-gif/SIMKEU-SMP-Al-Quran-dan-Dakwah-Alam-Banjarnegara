<?php
include '../config/koneksi.php';
header('Content-Type: application/json');

// Validasi input
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

$id_siswa = isset($_POST['id_siswa']) ? (int)$_POST['id_siswa'] : 0;
$nis = mysqli_real_escape_string($conn, trim($_POST['nis']));
$nama_siswa = mysqli_real_escape_string($conn, trim($_POST['nama_siswa']));
$angkatan = (int)$_POST['angkatan'];
$kelas_saat_ini = mysqli_real_escape_string($conn, $_POST['kelas_saat_ini']);
$status_aktif = mysqli_real_escape_string($conn, $_POST['status_aktif']);
$no_telepon = mysqli_real_escape_string($conn, trim($_POST['no_telepon']));

// Validasi required fields
if(empty($nis) || empty($nama_siswa) || empty($angkatan) || empty($kelas_saat_ini)) {
    echo json_encode(['success' => false, 'message' => 'Field wajib tidak boleh kosong']);
    exit;
}

// Cek duplikat NIS (kecuali untuk update data sendiri)
if($id_siswa > 0) {
    // Update: cek NIS sudah digunakan oleh siswa lain
    $check = mysqli_query($conn, "SELECT id_siswa FROM siswa WHERE nis = '$nis' AND id_siswa != $id_siswa");
} else {
    // Insert: cek NIS sudah ada
    $check = mysqli_query($conn, "SELECT id_siswa FROM siswa WHERE nis = '$nis'");
}

if(mysqli_num_rows($check) > 0) {
    echo json_encode(['success' => false, 'message' => 'NIS sudah terdaftar!']);
    exit;
}

if($id_siswa > 0) {
    // Update - HAPUS field alamat karena tidak ada di form
    $query = "UPDATE siswa SET 
              nis = '$nis',
              nama_siswa = '$nama_siswa',
              angkatan = $angkatan,
              kelas_saat_ini = '$kelas_saat_ini',
              status_aktif = '$status_aktif',
              no_telepon = " . ($no_telepon ? "'$no_telepon'" : "NULL") . "
              WHERE id_siswa = $id_siswa";
} else {
    // Insert - HAPUS field alamat
    $query = "INSERT INTO siswa (nis, nama_siswa, angkatan, kelas_saat_ini, status_aktif, no_telepon) 
              VALUES ('$nis', '$nama_siswa', $angkatan, '$kelas_saat_ini', '$status_aktif', " . ($no_telepon ? "'$no_telepon'" : "NULL") . ")";
}

if(mysqli_query($conn, $query)) {
    echo json_encode(['success' => true, 'message' => 'Data berhasil disimpan']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>