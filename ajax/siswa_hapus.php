<?php
include '../config/koneksi.php';
header('Content-Type: application/json');

if(isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $query = "DELETE FROM siswa WHERE id_siswa = $id";
    
    if(mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message' => 'Data berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus data']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
}
?>