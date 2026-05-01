<?php
include '../config/koneksi.php';

header('Content-Type: application/json');

$response = ['success' => true, 'total_debit' => 0, 'total_kredit' => 0];

$query_debit = mysqli_query($conn, "SELECT COUNT(*) as total FROM akun WHERE jenis = 'debit'");
$total_debit = mysqli_fetch_assoc($query_debit)['total'];

$query_kredit = mysqli_query($conn, "SELECT COUNT(*) as total FROM akun WHERE jenis = 'kredit'");
$total_kredit = mysqli_fetch_assoc($query_kredit)['total'];

$response['total_debit'] = $total_debit;
$response['total_kredit'] = $total_kredit;

echo json_encode($response);
?>