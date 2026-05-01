<?php
include 'config/koneksi.php';
header('Content-Type: application/json');

$tahun = mysqli_real_escape_string($conn, $_POST['tahun']);
$id_akun_array = $_POST['id_akun'];
$perkiraan_array = $_POST['perkiraan'];
$total_anggaran_array = $_POST['total_anggaran'];

if(empty($tahun) || empty($id_akun_array)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

$success_count = 0;
$update_count = 0;
$insert_count = 0;

// Mulai transaksi
mysqli_begin_transaction($conn);

try {
    for($i = 0; $i < count($id_akun_array); $i++) {
        $id_akun = (int)$id_akun_array[$i];
        $perkiraan = mysqli_real_escape_string($conn, $perkiraan_array[$i]);
        $total_anggaran = str_replace('.', '', $total_anggaran_array[$i]);
        $total_anggaran = (int)$total_anggaran;
        
        // Skip jika anggaran 0 - hapus jika ada data lama
        if($total_anggaran == 0) {
            $cek = mysqli_query($conn, "SELECT id_rab FROM rab WHERE tahun = '$tahun' AND id_akun = $id_akun");
            if(mysqli_num_rows($cek) > 0) {
                mysqli_query($conn, "DELETE FROM rab WHERE tahun = '$tahun' AND id_akun = $id_akun");
                $success_count++;
            }
            continue;
        }
        
        // Cek apakah sudah ada
        $cek = mysqli_query($conn, "SELECT id_rab FROM rab WHERE tahun = '$tahun' AND id_akun = $id_akun");
        
        if(mysqli_num_rows($cek) > 0) {
            // Update - menggunakan struktur tabel dari rab.php (tanpa status)
            $query = "UPDATE rab SET 
                      total_anggaran = '$total_anggaran'
                      WHERE tahun = '$tahun' AND id_akun = $id_akun";
            $update_count++;
        } else {
            // Insert - menggunakan struktur tabel dari rab.php
            $created_at = date('Y-m-d H:i:s');
            $query = "INSERT INTO rab (tahun, id_akun, total_anggaran, created_at) 
                      VALUES ('$tahun', $id_akun, '$total_anggaran', '$created_at')";
            $insert_count++;
        }
        
        if(!mysqli_query($conn, $query)) {
            throw new Exception("Gagal menyimpan data: " . mysqli_error($conn));
        }
        $success_count++;
    }
    
    mysqli_commit($conn);
    
    $query_total = mysqli_query($conn, "SELECT SUM(total_anggaran) as total FROM rab WHERE tahun = '$tahun'");
    $total = mysqli_fetch_assoc($query_total);
    
    $message = "Berhasil menyimpan $success_count data RAB untuk tahun $tahun. ";
    $message .= "($insert_count data baru, $update_count data diupdate). ";
    $message .= "Total anggaran: Rp " . number_format($total['total'] ?? 0, 0, ',', '.');
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'total_anggaran' => $total['total'] ?? 0
    ]);
    
} catch(Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>