<?php
include '../config/koneksi.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    
    // Langsung hapus tanpa pengecekan
    $query = "DELETE FROM akun WHERE id_akun = $id";
    
    if (mysqli_query($conn, $query)) {
        if (mysqli_affected_rows($conn) > 0) {
            $response['success'] = true;
            $response['message'] = 'Akun berhasil dihapus';
        } else {
            $response['message'] = 'Data akun tidak ditemukan';
        }
    } else {
        $response['message'] = 'Gagal menghapus data: ' . mysqli_error($conn);
    }
} else {
    $response['message'] = 'Invalid request';
}

echo json_encode($response);
?>