<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Inisialisasi variabel filter
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-t');
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$jenis_filter = isset($_GET['jenis']) ? mysqli_real_escape_string($conn, $_GET['jenis']) : '';

// ==================== CEK TABEL TRANSAKSI YANG TERSEDIA ====================
$tabel_transaksi = '';
$kolom_debit = '';
$kolom_kredit = '';
$kolom_jumlah = '';

$cek_tabel_kas = mysqli_query($conn, "SHOW TABLES LIKE 'kas'");
if(mysqli_num_rows($cek_tabel_kas) > 0) {
    $tabel_transaksi = 'kas';
    $kolom_debit = 'debit';
    $kolom_kredit = 'kredit';
} else {
    $cek_tabel_transaksi = mysqli_query($conn, "SHOW TABLES LIKE 'transaksi'");
    if(mysqli_num_rows($cek_tabel_transaksi) > 0) {
        $tabel_transaksi = 'transaksi';
        $query_desc = mysqli_query($conn, "DESCRIBE transaksi");
        $columns = [];
        while($col = mysqli_fetch_assoc($query_desc)) {
            $columns[] = $col['Field'];
        }
        if(in_array('debit', $columns) && in_array('kredit', $columns)) {
            $kolom_debit = 'debit';
            $kolom_kredit = 'kredit';
        } elseif(in_array('jumlah', $columns)) {
            $kolom_jumlah = 'jumlah';
        } elseif(in_array('nominal', $columns)) {
            $kolom_jumlah = 'nominal';
        }
    }
}

// ==================== HITUNG TOTAL PEMASUKAN & PENGELUARAN ====================
$total_pemasukan = 0;
$total_pengeluaran = 0;
$total_saldo_awal = 0;
$saldo_akhir = 0;

if(!empty($tabel_transaksi)) {
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        // Saldo awal (sebelum tanggal awal)
        $query_saldo_awal = "SELECT COALESCE(SUM($kolom_debit), 0) as total_debit, COALESCE(SUM($kolom_kredit), 0) as total_kredit 
                             FROM $tabel_transaksi WHERE tanggal < '$tanggal_awal'";
        $result_saldo_awal = mysqli_query($conn, $query_saldo_awal);
        $data_saldo_awal = mysqli_fetch_assoc($result_saldo_awal);
        $total_saldo_awal = ($data_saldo_awal['total_debit'] ?? 0) - ($data_saldo_awal['total_kredit'] ?? 0);
        
        // Total pemasukan periode
        $query_pemasukan = "SELECT COALESCE(SUM($kolom_debit), 0) as total FROM $tabel_transaksi 
                            WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'";
        $result_pemasukan = mysqli_query($conn, $query_pemasukan);
        $data_pemasukan = mysqli_fetch_assoc($result_pemasukan);
        $total_pemasukan = $data_pemasukan['total'] ?? 0;
        
        // Total pengeluaran periode
        $query_pengeluaran = "SELECT COALESCE(SUM($kolom_kredit), 0) as total FROM $tabel_transaksi 
                              WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'";
        $result_pengeluaran = mysqli_query($conn, $query_pengeluaran);
        $data_pengeluaran = mysqli_fetch_assoc($result_pengeluaran);
        $total_pengeluaran = $data_pengeluaran['total'] ?? 0;
    } 
    else if(!empty($kolom_jumlah)) {
        // Saldo awal
        $query_saldo_awal_debit = "SELECT COALESCE(SUM($kolom_jumlah), 0) as total FROM $tabel_transaksi 
                                   WHERE tanggal < '$tanggal_awal'
                                   AND (jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan')";
        $query_saldo_awal_kredit = "SELECT COALESCE(SUM($kolom_jumlah), 0) as total FROM $tabel_transaksi 
                                    WHERE tanggal < '$tanggal_awal'
                                    AND (jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran')";
        $result_saldo_awal_debit = mysqli_query($conn, $query_saldo_awal_debit);
        $result_saldo_awal_kredit = mysqli_query($conn, $query_saldo_awal_kredit);
        $data_saldo_awal_debit = mysqli_fetch_assoc($result_saldo_awal_debit);
        $data_saldo_awal_kredit = mysqli_fetch_assoc($result_saldo_awal_kredit);
        $total_saldo_awal = ($data_saldo_awal_debit['total'] ?? 0) - ($data_saldo_awal_kredit['total'] ?? 0);
        
        // Total pemasukan periode
        $query_pemasukan = "SELECT COALESCE(SUM($kolom_jumlah), 0) as total FROM $tabel_transaksi 
                            WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                            AND (jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan')";
        $result_pemasukan = mysqli_query($conn, $query_pemasukan);
        $data_pemasukan = mysqli_fetch_assoc($result_pemasukan);
        $total_pemasukan = $data_pemasukan['total'] ?? 0;
        
        // Total pengeluaran periode
        $query_pengeluaran = "SELECT COALESCE(SUM($kolom_jumlah), 0) as total FROM $tabel_transaksi 
                              WHERE tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                              AND (jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran')";
        $result_pengeluaran = mysqli_query($conn, $query_pengeluaran);
        $data_pengeluaran = mysqli_fetch_assoc($result_pengeluaran);
        $total_pengeluaran = $data_pengeluaran['total'] ?? 0;
    }
}

$total_periode = $total_pemasukan - $total_pengeluaran;
$saldo_akhir = $total_saldo_awal + $total_periode;

// ==================== AMBIL DATA TRANSAKSI ====================
$where_transaksi = "t.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'";
if($search) {
    $where_transaksi .= " AND (a.nama_akun LIKE '%$search%' OR a.kode_akun LIKE '%$search%' OR t.keterangan LIKE '%$search%')";
}
if($jenis_filter == 'pemasukan') {
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        $where_transaksi .= " AND t.$kolom_debit > 0";
    } else {
        $where_transaksi .= " AND (t.jenis_transaksi = 'pemasukan' OR t.tipe = 'pemasukan' OR t.jenis = 'pemasukan')";
    }
} elseif($jenis_filter == 'pengeluaran') {
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        $where_transaksi .= " AND t.$kolom_kredit > 0";
    } else {
        $where_transaksi .= " AND (t.jenis_transaksi = 'pengeluaran' OR t.tipe = 'pengeluaran' OR t.jenis = 'pengeluaran')";
    }
}

$query_transaksi = "";
if(!empty($tabel_transaksi)) {
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        $query_transaksi = "SELECT t.*, a.nama_akun, a.kode_akun, a.jenis,
                            COALESCE(t.$kolom_debit, 0) as debit,
                            COALESCE(t.$kolom_kredit, 0) as kredit
                            FROM $tabel_transaksi t
                            LEFT JOIN akun a ON t.id_akun = a.id_akun
                            WHERE $where_transaksi
                            ORDER BY t.tanggal ASC";
    } else if(!empty($kolom_jumlah)) {
        $query_transaksi = "SELECT t.*, a.nama_akun, a.kode_akun, a.jenis,
                            CASE 
                                WHEN (t.jenis_transaksi = 'pemasukan' OR t.tipe = 'pemasukan' OR t.jenis = 'pemasukan') THEN COALESCE(t.$kolom_jumlah, 0)
                                ELSE 0
                            END as debit,
                            CASE 
                                WHEN (t.jenis_transaksi = 'pengeluaran' OR t.tipe = 'pengeluaran' OR t.jenis = 'pengeluaran') THEN COALESCE(t.$kolom_jumlah, 0)
                                ELSE 0
                            END as kredit
                            FROM $tabel_transaksi t
                            LEFT JOIN akun a ON t.id_akun = a.id_akun
                            WHERE $where_transaksi
                            ORDER BY t.tanggal ASC";
    }
}
$result_transaksi = !empty($query_transaksi) ? mysqli_query($conn, $query_transaksi) : null;

// ==================== FUNGSI FORMAT RUPIAH ====================
function formatRupiah($angka) {
    if ($angka === null || $angka === '') {
        return 'Rp 0';
    }
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function formatAngka($angka) {
    if ($angka === null || $angka === '') {
        return '0';
    }
    return number_format((float)$angka, 0, ',', '.');
}

// Nama bulan dalam bahasa Indonesia
$nama_bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tgl_awal_formatted = date('d', strtotime($tanggal_awal)) . ' ' . $nama_bulan[date('m', strtotime($tanggal_awal))] . ' ' . date('Y', strtotime($tanggal_awal));
$tgl_akhir_formatted = date('d', strtotime($tanggal_akhir)) . ' ' . $nama_bulan[date('m', strtotime($tanggal_akhir))] . ' ' . date('Y', strtotime($tanggal_akhir));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan SIMKEU</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #eef2f7 0%, #dce5ec 100%);
            min-height: 100vh;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(180deg, #0f2b3d 0%, #1a4a66 100%);
            color: white;
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-logo {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem auto;
            overflow: hidden;
        }
        
        .sidebar-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .sidebar-logo i { font-size: 2rem; color: white; }
        .sidebar-header h4 { font-size: 1.3rem; font-weight: 700; }
        .sidebar-header p { font-size: 0.7rem; opacity: 0.8; }
        .sidebar-menu { padding: 0 1rem; }
        
        .menu-item {
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
        }
        
        .menu-item i { width: 24px; }
        .menu-item span { font-size: 0.9rem; font-weight: 500; }
        .menu-item:hover, .menu-item.active { background: rgba(255, 255, 255, 0.15); color: white; }
        .sidebar-menu .collapse .menu-item { padding-left: 3rem !important; }
        
        /* Modal Konfirmasi Logout Style */
        .modal-confirm .modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        .modal-confirm .modal-header {
            border-bottom: none;
            padding: 1.5rem 1.5rem 0 1.5rem;
        }
        .modal-confirm .modal-body {
            padding: 1rem 1.5rem;
            text-align: center;
        }
        .modal-confirm .modal-body i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .modal-confirm .modal-body h5 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .modal-confirm .modal-body p {
            color: #6c757d;
            margin-bottom: 1rem;
        }
        .modal-confirm .modal-footer {
            border-top: none;
            justify-content: center;
            gap: 10px;
            padding: 0 1.5rem 1.5rem 1.5rem;
        }
        .modal-confirm .btn-yes {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .modal-confirm .btn-yes:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }
        .modal-confirm .btn-no {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .modal-confirm .btn-no:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }
        
        .main-content {
            margin-left: 280px;
            padding: 1.5rem;
        }
        
        .top-navbar {
            background: white;
            border-radius: 20px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .page-title h4 { font-size: 1.3rem; font-weight: 600; color: #1f3b4c; }
        .page-title p { font-size: 0.8rem; color: #7f8c9a; }
        
        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .filter-card {
            background: white;
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1rem;
            transition: all 0.3s;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .laporan-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        
        .laporan-table th {
            background: #1a4a66;
            color: white;
            padding: 12px 8px;
            text-align: center;
            border: 1px solid #2c6b8f;
            font-weight: 600;
        }
        
        .laporan-table td {
            padding: 10px 8px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .laporan-table tbody tr:hover {
            background-color: #f5f9fc;
        }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        
        .total-row td {
            padding: 12px 8px;
        }
        
        .btn-print, .btn-excel {
            background: linear-gradient(95deg, #28a745, #1e7e34);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .btn-print:hover, .btn-excel:hover {
            background: linear-gradient(95deg, #1e7e34, #155d27);
            color: white;
        }
        
        .badge-pemasukan {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        
        .badge-pengeluaran {
            background: #dc3545;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        
        .keterangan-text {
            max-width: 250px;
            white-space: normal;
            word-wrap: break-word;
        }
        
        .table-wrapper {
            overflow-x: auto;
            border-radius: 12px;
        }
        
        /* Summary Footer - Ukuran font disamakan dengan tabel */
        .summary-footer {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px solid #dee2e6;
        }
        
        .summary-footer table {
            width: 100%;
            max-width: 400px;
            margin-left: auto;
            font-size: 0.85rem;
            border-collapse: collapse;
        }
        
        .summary-footer td {
            padding: 6px 8px;
            border: none;
        }
        
        .summary-footer .label {
            font-weight: 600;
            text-align: right;
            color: #1f3b4c;
        }
        
        .summary-footer .value {
            text-align: right;
            font-weight: 600;
        }
        
        .summary-footer .total-row-footer {
            border-top: 1px solid #dee2e6;
            padding-top: 8px;
        }
        
        .summary-footer .total-row-footer td {
            padding-top: 10px;
        }
        
        .summary-footer .saldo-berjalan {
            background-color: #e8f4f8;
            border-radius: 8px;
        }
        
        .summary-footer .saldo-berjalan td {
            padding: 8px 8px;
        }
        
        /* ========== STYLE KHUSUS CETAK ========== */
        @media print {
            .sidebar, .top-navbar, .filter-card, .btn-print, .btn-excel, .no-print, .stat-card {
                display: none !important;
            }
            
            body {
                background: white !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            
            .table-container {
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                border-radius: 0 !important;
                background: white !important;
            }
            
            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
                padding: 20px;
                border-bottom: 2px solid #1a4a66;
            }
            
            .print-header h2 {
                font-size: 18pt;
                margin-bottom: 5px;
                color: #1a4a66;
            }
            
            .print-header h4 {
                font-size: 14pt;
                margin-bottom: 10px;
                color: #333;
            }
            
            .print-header p {
                font-size: 10pt;
                color: #666;
                margin-bottom: 5px;
            }
            
            .print-header .periode {
                font-size: 11pt;
                font-weight: bold;
                margin-top: 10px;
                color: #1a4a66;
            }
            
            .laporan-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 9pt;
            }
            
            .laporan-table th {
                background: #1a4a66 !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                padding: 8px 6px;
            }
            
            .laporan-table td {
                padding: 6px;
                border: 1px solid #ccc;
            }
            
            .summary-footer table {
                font-size: 9pt;
            }
            
            .print-footer {
                display: block !important;
                margin-top: 30px;
                text-align: center;
                font-size: 8pt;
                color: #666;
                border-top: 1px solid #ddd;
                padding-top: 10px;
            }
            
            .laporan-table {
                page-break-inside: avoid;
            }
            
            tr {
                page-break-inside: avoid;
                page-break-after: avoid;
            }
            
            thead {
                display: table-header-group;
            }
        }
        
        .print-header, .print-footer {
            display: none;
        }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .laporan-table { font-size: 0.7rem; }
            .laporan-table th, .laporan-table td { padding: 5px; }
            .keterangan-text { max-width: 150px; }
            .summary-footer table { font-size: 0.7rem; max-width: 350px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="logo.png" alt="Logo SIMKEU">
        </div>
        <h4>SIMKEU</h4>
        <p>SMP Al-Qur'an & Dakwah Alam Banjarnegara</p>
    </div>
    <div class="sidebar-menu">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        <a href="dashboard.php" class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#masterMenu">
            <i class="fas fa-database"></i>
            <span>Master Data</span>
            <i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse" id="masterMenu">
            <a href="data_siswa.php" class="menu-item"> <i class="fas fa-users"></i><span>Data Siswa</span></a>
            <a href="data_akun.php" class="menu-item"> <i class="fas fa-book"></i><span>Data Akun</span></a>
        </div>
        <a href="kas.php" class="menu-item"> <i class="fas fa-exchange-alt"></i><span>Transaksi</span></a>
        <a href="rab.php" class="menu-item"> <i class="fas fa-chart-line"></i><span>RAB</span></a>
        <a href="laporan.php" class="menu-item active"> <i class="fas fa-file-alt"></i><span>Laporan</span></a>
        <hr>
        <!-- Tombol Logout dengan modal konfirmasi -->
        <a href="#" class="menu-item" data-bs-toggle="modal" data-bs-target="#logoutModal">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<!-- Modal Konfirmasi Logout -->
<div class="modal fade modal-confirm" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <i class="fas fa-sign-out-alt text-danger"></i>
                <h5>Yakin ingin logout?</h5>
                <p>Anda akan keluar dari sistem SIMKEU.<br>Pastikan semua data sudah tersimpan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-no" data-bs-dismiss="modal">Batal</button>
                <a href="auth/logout.php" class="btn btn-yes">Ya, Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="top-navbar">
        <div class="page-title">
            <h4>Laporan Transaksi</h4>
            <p>Laporan pemasukan dan pengeluaran keuangan</p>
        
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-card no-print">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" class="form-control" value="<?= $tanggal_awal; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" class="form-control" value="<?= $tanggal_akhir; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Jenis</label>
                <select name="jenis" class="form-select">
                    <option value="">Semua</option>
                    <option value="pemasukan" <?= $jenis_filter == 'pemasukan' ? 'selected' : ''; ?>>Pemasukan</option>
                    <option value="pengeluaran" <?= $jenis_filter == 'pengeluaran' ? 'selected' : ''; ?>>Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Cari</label>
                <input type="text" name="search" class="form-control" placeholder="Akun / Keterangan..." value="<?= htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i></button>
            </div>
        </form>
    </div>

    <!-- Header untuk Cetak -->
    <div class="print-header">
        <h2>SMP AL-QUR'AN & DAKWAH ALAM BANJARNEGARA</h2>
        <h4>LAPORAN TRANSAKSI KEUANGAN</h4>
        <p>Dusun Sirempu RT 01 RW 04, Kelurahan Semampir, Kecamatan Banjarnegara</p>
        <div class="periode">
            Periode: <?= $tgl_awal_formatted; ?> s/d <?= $tgl_akhir_formatted; ?>
        </div>
        <?php if($search): ?>
        <div class="periode" style="font-size: 9pt; margin-top: 5px;">Pencarian: <?= htmlspecialchars($search); ?></div>
        <?php endif; ?>
        <?php if($jenis_filter): ?>
        <div class="periode" style="font-size: 9pt; margin-top: 5px;">Jenis: <?= ucfirst($jenis_filter); ?></div>
        <?php endif; ?>
    </div>

    <!-- Ringkasan Keuangan (sembunyikan saat cetak) -->
    <div class="row g-3 mb-4 no-print">
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-secondary">Saldo Awal</small>
                <h5 class="text-secondary mb-0"><?= formatRupiah($total_saldo_awal); ?></h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-success">Total Pemasukan</small>
                <h5 class="text-success mb-0"><?= formatRupiah($total_pemasukan); ?></h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-danger">Total Pengeluaran</small>
                <h5 class="text-danger mb-0"><?= formatRupiah($total_pengeluaran); ?></h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <small class="text-primary">Saldo Akhir</small>
                <h5 class="text-primary mb-0"><?= formatRupiah($saldo_akhir); ?></h5>
            </div>
        </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-3 no-print">
            <h5 class="mb-0">Detail Transaksi</h5>
            <div class="d-flex gap-2">
                <small class="text-muted me-2">Periode: <?= date('d/m/Y', strtotime($tanggal_awal)); ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)); ?></small>
                <button onclick="window.print()" class="btn-print btn"><i class="fas fa-print"></i> Cetak</button>
            </div>
        </div>
        
        <div class="table-wrapper">
            <table class="laporan-table">
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="10%">Tanggal</th>
                        <th width="10%">Kode Akun</th>
                        <th width="20%">Nama Akun</th>
                        <th width="30%">Keterangan</th>
                        <th width="12%">Pemasukan (Rp)</th>
                        <th width="13%">Pengeluaran (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_debit = 0;
                    $total_kredit = 0;
                    $no = 1;
                    
                    if($result_transaksi && mysqli_num_rows($result_transaksi) > 0):
                        while($trans = mysqli_fetch_assoc($result_transaksi)):
                            $debit = (float)($trans['debit'] ?? 0);
                            $kredit = (float)($trans['kredit'] ?? 0);
                            $total_debit += $debit;
                            $total_kredit += $kredit;
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($trans['tanggal'])); ?></td>
                        <td class="text-center"><?= htmlspecialchars($trans['kode_akun'] ?: '-'); ?></td>
                        <td><?= htmlspecialchars($trans['nama_akun'] ?: '-'); ?></td>
                        <td class="keterangan-text"><?= nl2br(htmlspecialchars($trans['keterangan'] ?? '-')); ?></td>
                        <td class="text-right text-success"><?= $debit > 0 ? formatAngka($debit) : '-'; ?></td>
                        <td class="text-right text-danger"><?= $kredit > 0 ? formatAngka($kredit) : '-'; ?></td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                            Tidak ada transaksi pada periode tersebut.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
              </table>
        </div>
        
        <!-- SUMMARY FOOTER - Ukuran font disamakan dengan tabel (0.85rem) -->
        <?php if($result_transaksi && mysqli_num_rows($result_transaksi) > 0): ?>
        <div class="summary-footer">
            <table>
                <tr>
                    <td class="label">TOTAL PEMASUKAN :</td>
                    <td class="value text-success">Rp <?= formatAngka($total_debit); ?></td>
                </tr>
                <tr>
                    <td class="label">TOTAL PENGELUARAN :</td>
                    <td class="value text-danger">Rp <?= formatAngka($total_kredit); ?></td>
                </tr>
                <tr class="total-row-footer">
                    <td class="label">TOTAL PERIODE (Pemasukan - Pengeluaran) :</td>
                    <td class="value text-primary">Rp <?= formatAngka($total_debit - $total_kredit); ?></td>
                </tr>
                <tr>
                    <td class="label">+ SISA SALDO AWAL :</td>
                    <td class="value text-secondary">Rp <?= formatAngka($total_saldo_awal); ?></td>
                </tr>
                <tr class="total-row-footer saldo-berjalan">
                    <td class="label"><strong>SALDO BERJALAN :</strong></td>
                    <td class="value text-primary"><strong>Rp <?= formatAngka($total_saldo_awal + $total_debit - $total_kredit); ?></strong></td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer untuk Cetak -->
    <div class="print-footer">
        <p>Dicetak pada: <?= date('d F Y H:i:s'); ?> | Laporan ini adalah dokumen resmi SIMKEU SMP Al-Qur'an & Dakwah Alam Banjarnegara</p>
        <p>Mengetahui,</p>
        <div style="margin-top: 30px;">
            <div style="display: inline-block; width: 45%; text-align: center;">
                <p>Bendahara</p>
                <br><br>
                <p>(_____________________)</p>
            </div>
            <div style="display: inline-block; width: 45%; text-align: center;">
                <p>Kepala Sekolah</p>
                <br><br>
                <p>(_____________________)</p>
            </div>
        </div>
    </div>
    
    <?php if(empty($tabel_transaksi)): ?>
    <div class="alert alert-warning no-print">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Perhatian!</strong> Tabel transaksi belum tersedia. Silakan input transaksi melalui menu <a href="kas.php">Transaksi</a>.
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(function(element) {
    element.addEventListener('click', function() {
        const target = document.querySelector(this.dataset.bsTarget);
        if(target) target.classList.toggle('show');
    });
});
</script>
</body>
</html>