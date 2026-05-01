<?php
include '../config/koneksi.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_akun = isset($_POST['id_akun']) ? (int)$_POST['id_akun'] : 0;
    $kode_akun = mysqli_real_escape_string($conn, trim($_POST['kode_akun']));
    $nama_akun = mysqli_real_escape_string($conn, trim($_POST['nama_akun']));
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    
    // Validasi
    if (empty($kode_akun)) {
        $response['message'] = 'Kode akun wajib diisi';
        echo json_encode($response);
        exit;
    }
    
    if (empty($nama_akun)) {
        $response['message'] = 'Nama akun wajib diisi';
        echo json_encode($response);
        exit;
    }
    
    if (empty($jenis) || !in_array($jenis, ['pemasukan', 'pengeluaran'])) {
        $response['message'] = 'Jenis akun tidak valid. Pilih pemasukan atau pengeluaran';
        echo json_encode($response);
        exit;
    }
    
    // Cek duplikasi kode akun
    if ($id_akun == 0) {
        $check = mysqli_query($conn, "SELECT id_akun FROM akun WHERE kode_akun = '$kode_akun'");
        if ($check && mysqli_num_rows($check) > 0) {
            $response['message'] = 'Kode akun sudah digunakan';
            echo json_encode($response);
            exit;
        }
        $query = "INSERT INTO akun (kode_akun, nama_akun, jenis) VALUES ('$kode_akun', '$nama_akun', '$jenis')";
        $response['message'] = 'Akun berhasil ditambahkan';
    } else {
        $check = mysqli_query($conn, "SELECT id_akun FROM akun WHERE kode_akun = '$kode_akun' AND id_akun != $id_akun");
        if ($check && mysqli_num_rows($check) > 0) {
            $response['message'] = 'Kode akun sudah digunakan';
            echo json_encode($response);
            exit;
        }
        $query = "UPDATE akun SET kode_akun='$kode_akun', nama_akun='$nama_akun', jenis='$jenis' WHERE id_akun=$id_akun";
        $response['message'] = 'Akun berhasil diperbarui';
    }
    
    if (mysqli_query($conn, $query)) {
        $response['success'] = true;
    } else {
        $response['message'] = 'Gagal menyimpan data: ' . mysqli_error($conn);
    }
}

echo json_encode($response);
?>