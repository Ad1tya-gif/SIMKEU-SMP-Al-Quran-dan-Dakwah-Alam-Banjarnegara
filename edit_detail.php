<?php
include 'config/auth.php';
include 'config/koneksi.php';

if(isset($_POST['submit'])) {
    $id_detail = (int)$_POST['id_detail'];
    $id_rab = (int)$_POST['id_rab'];
    $uraian = mysqli_real_escape_string($conn, $_POST['uraian']);
    $volume_jumlah = (float)$_POST['volume_jumlah'];
    $volume_satuan = mysqli_real_escape_string($conn, $_POST['volume_satuan']);
    $harga_satuan = (float)$_POST['harga_satuan'];
    $biaya = $volume_jumlah * $harga_satuan;
    
    $query = "UPDATE detail_rab SET 
              uraian = '$uraian',
              volume_jumlah = '$volume_jumlah',
              volume_satuan = '$volume_satuan',
              harga_satuan = '$harga_satuan',
              biaya = '$biaya'
              WHERE id_detail = $id_detail AND id_rab = $id_rab";
    
    if(mysqli_query($conn, $query)) {
        // Update total anggaran di tabel rab
        $update_total = "UPDATE rab SET total_anggaran = (SELECT COALESCE(SUM(biaya), 0) FROM detail_rab WHERE id_rab = $id_rab) WHERE id_rab = $id_rab";
        mysqli_query($conn, $update_total);
        
        $_SESSION['success'] = "Item berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Gagal mengupdate item: " . mysqli_error($conn);
    }
    
    header("Location: detail_rab.php?id=$id_rab");
    exit();
}
?>