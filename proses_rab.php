<?php
include 'config/koneksi.php';
header('Content-Type: application/json');

$action = isset($_POST['action']) ? $_POST['action'] : '';

if($action == 'hapus') {
    $id_rab = (int)$_POST['id_rab'];
    
    $query = "DELETE FROM rab WHERE id_rab = $id_rab";
    
    if(mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'RAB berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus RAB: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal']);
}
?>