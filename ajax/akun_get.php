<?php
include '../config/koneksi.php';

header('Content-Type: application/json');

$response = ['success' => false, 'data' => null, 'message' => ''];

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "SELECT * FROM akun WHERE id_akun = $id";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $response['success'] = true;
        $response['data'] = mysqli_fetch_assoc($result);
    } else {
        $response['message'] = 'Data tidak ditemukan';
    }
}

echo json_encode($response);
?>