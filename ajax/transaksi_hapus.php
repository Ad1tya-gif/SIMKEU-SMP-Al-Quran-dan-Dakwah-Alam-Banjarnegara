<?php
include '../config/koneksi.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        $response['message'] = 'ID transaksi tidak valid';
        echo json_encode($response);
        exit;
    }
    
    // Check if transaction exists
    $check_query = "SELECT id_transaksi FROM transaksi WHERE id_transaksi = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    
    if (mysqli_stmt_num_rows($check_stmt) == 0) {
        $response['message'] = 'Data tidak ditemukan';
        echo json_encode($response);
        exit;
    }
    mysqli_stmt_close($check_stmt);
    
    // Delete transaction
    $query = "DELETE FROM transaksi WHERE id_transaksi = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    
    if (mysqli_stmt_execute($stmt)) {
        $response['success'] = true;
        $response['message'] = 'Data berhasil dihapus';
    } else {
        throw new Exception('Gagal menghapus data: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

mysqli_close($conn);
echo json_encode($response);
?>