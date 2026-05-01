<?php
include 'config/koneksi.php';

$id_rab = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id_rab == 0) {
    die("ID RAB tidak valid!");
}

$query = "SELECT r.*, a.nama_akun 
          FROM rab r
          LEFT JOIN akun a ON r.id_akun = a.id_akun 
          WHERE r.id_rab = $id_rab";
$result = mysqli_query($conn, $query);

if(!$result || mysqli_num_rows($result) == 0) {
    die("Data RAB tidak ditemukan!");
}

$data = mysqli_fetch_assoc($result);

// Ambil sample data dari detail_rab untuk mengetahui nama kolom
$sample_query = "SELECT * FROM detail_rab WHERE id_rab = $id_rab LIMIT 1";
$sample_result = mysqli_query($conn, $sample_query);
$field_names = array();
if($sample_result && mysqli_num_rows($sample_result) > 0) {
    $sample_data = mysqli_fetch_assoc($sample_result);
    $field_names = array_keys($sample_data);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cetak RAB - <?= $data['nama_kegiatan']; ?></title>
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none; }
            .page-break { page-break-before: always; }
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .subtitle {
            font-size: 14px;
            color: #666;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .info-table td, .info-table th {
            padding: 8px;
            border: 1px solid #ddd;
        }
        .info-table td:first-child {
            font-weight: bold;
            width: 30%;
            background-color: #f5f5f5;
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 10px;
            background-color: #e0e0e0;
            padding: 8px;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .btn-print {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            margin-bottom: 20px;
            font-size: 16px;
            border-radius: 5px;
        }
        .btn-print:hover {
            background: #0056b3;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .error-msg {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="no-print" style="text-align: center; margin-bottom: 20px;">
            <button class="btn-print" onclick="window.print()">
                🖨️ Cetak / Simpan PDF
            </button>
            <button class="btn-print" onclick="window.close()" style="background: #6c757d;">
                ❌ Tutup
            </button>
        </div>
        
        <div class="header">
            <div class="title">RENCANA ANGGARAN BIAYA (RAB)</div>
            <div class="subtitle">SMP Al-Qur'an & Dakwah Alam Banjarnegara</div>
            <div class="subtitle">Tahun <?= $data['tahun']; ?></div>
        </div>

        <table class="info-table">
            <tr>
                <td>Nama Kegiatan</td>
                <td><?= htmlspecialchars($data['nama_kegiatan']); ?></td>
            </tr>
            <tr>
                <td>Akun</td>
                <td><?= htmlspecialchars($data['nama_akun'] ?? '-'); ?></td>
            </tr>
            <tr>
                <td>Total Anggaran</td>
                <td>Rp <?= number_format($data['total_anggaran'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>Status</td>
                <td><?= ucfirst($data['status']); ?></td>
            </tr>
            <tr>
                <td>Tanggal Dibuat</td>
                <td><?= date('d/m/Y H:i:s', strtotime($data['created_at'])); ?></td>
            </tr>
        </table>

        <div class="section-title">RINCIAN ANGGARAN</div>
        
        <?php
        // Query detail RAB dari tabel detail_rab
        $detail_query = "SELECT * FROM detail_rab WHERE id_rab = $id_rab";
        $detail_result = mysqli_query($conn, $detail_query);
        
        if($detail_result && mysqli_num_rows($detail_result) > 0) {
            echo '<table class="info-table">';
            echo '<tr style="background-color: #f5f5f5;">
                    <th width="5%">No</th>
                    <th width="40%">Uraian</th>
                    <th width="10%">Volume</th>
                    <th width="10%">Satuan</th>
                    <th width="20%">Harga Satuan</th>
                    <th width="15%">Jumlah</th>
                 </tr>';
            
            $no = 1;
            $total = 0;
            
            while($detail = mysqli_fetch_assoc($detail_result)) {
                // Deteksi nama kolom yang digunakan
                // Coba berbagai kemungkinan nama kolom
                $uraian = isset($detail['uraian']) ? $detail['uraian'] : (isset($detail['nama_barang']) ? $detail['nama_barang'] : (isset($detail['keterangan']) ? $detail['keterangan'] : '-'));
                
                $volume = 0;
                if(isset($detail['volume'])) $volume = $detail['volume'];
                elseif(isset($detail['qty'])) $volume = $detail['qty'];
                elseif(isset($detail['jumlah'])) $volume = $detail['jumlah'];
                elseif(isset($detail['quantity'])) $volume = $detail['quantity'];
                
                $satuan = isset($detail['satuan']) ? $detail['satuan'] : (isset($detail['unit']) ? $detail['unit'] : '-');
                
                $harga_satuan = 0;
                if(isset($detail['harga_satuan'])) $harga_satuan = $detail['harga_satuan'];
                elseif(isset($detail['harga'])) $harga_satuan = $detail['harga'];
                elseif(isset($detail['price'])) $harga_satuan = $detail['price'];
                
                $jumlah = $volume * $harga_satuan;
                $total += $jumlah;
                
                echo '<tr>
                        <td class="text-center">' . $no++ . '</td>
                        <td>' . htmlspecialchars($uraian) . '</td>
                        <td class="text-right">' . number_format($volume, 0, ',', '.') . '</td>
                        <td class="text-center">' . htmlspecialchars($satuan) . '</td>
                        <td class="text-right">Rp ' . number_format($harga_satuan, 0, ',', '.') . '</td>
                        <td class="text-right">Rp ' . number_format($jumlah, 0, ',', '.') . '</td>
                     </tr>';
            }
            
            echo '<tr style="background-color: #f0f0f0; font-weight: bold;">
                    <td colspan="5" class="text-right">TOTAL RINCIAN</td>
                    <td class="text-right">Rp ' . number_format($total, 0, ',', '.') . '</td>
                  </tr>';
            echo '</table>';
            
            // Tampilkan peringatan jika ada data yang kosong
            if($total == 0 && mysqli_num_rows($detail_result) > 0) {
                echo '<div class="error-msg">⚠️ Perhatian: Total rincian Rp 0. Pastikan data volume dan harga satuan terisi dengan benar.</div>';
            }
            
        } else {
            echo '<div class="error-msg">⚠️ Belum ada rincian anggaran untuk RAB ini.</div>';
        }
        
        // Tampilkan daftar kolom yang tersedia untuk debugging (hapus setelah jadi)
        if(!empty($field_names) && false) { // Ubah false menjadi true untuk debugging
            echo '<div class="error-msg" style="background: #e2e3e5; color: #383d41;">';
            echo '<strong>Info Debug - Nama Kolom di tabel detail_rab:</strong><br>';
            echo implode(', ', $field_names);
            echo '</div>';
        }
        ?>

        <div class="footer">
            Dicetak pada: <?= date('d/m/Y H:i:s'); ?><br>
            Sistem Informasi Keuangan (SIMKEU) - SMP Al-Qur'an & Dakwah Alam Banjarnegara
        </div>
    </div>
    
    <script>
        // Auto print (opsional, aktifkan jika ingin otomatis print)
        // setTimeout(function() { window.print(); }, 500);
    </script>
</body>
</html>