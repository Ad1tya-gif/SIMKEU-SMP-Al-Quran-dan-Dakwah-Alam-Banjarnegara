<?php
include 'config/koneksi.php';
header('Content-Type: application/json');

// Langsung ambil id_rab tanpa perlu pengecekan action
$id_rab = isset($_POST['id_rab']) ? (int)$_POST['id_rab'] : 0;

if($id_rab > 0) {
    $query = "DELETE FROM rab WHERE id_rab = $id_rab";
    
    if(mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'RAB berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus RAB: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID RAB tidak valid']);
}
?>