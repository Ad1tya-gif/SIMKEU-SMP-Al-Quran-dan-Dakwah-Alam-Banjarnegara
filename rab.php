<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Fungsi untuk format tahun ajaran
function format_tahun_ajaran($tahun) {
    return $tahun . '/' . ($tahun + 1);
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 2025; // Default TA 2025/2026
$bulan_filter = isset($_GET['bulan']) ? (int)$_GET['bulan'] : 0; // 0 = semua bulan

// Daftar bulan (Juli sebagai bulan ke-1 tahun ajaran)
$nama_bulan_ajaran = [
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober',
    11 => 'November', 12 => 'Desember', 1 => 'Januari', 2 => 'Februari',
    3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni'
];

// Urutan bulan untuk tampilan (mulai Juli)
$urutan_bulan_ajaran = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];

// Tanggal sekarang dan hitung bulan ke berapa dalam tahun ajaran
$current_date = date('Y-m-d');
$current_month = (int)date('m');
$current_year = (int)date('Y');

// Fungsi untuk mendapatkan bulan ke berapa dalam tahun ajaran (1-12, dimulai Juli)
function get_bulan_ke_ajaran($bulan, $tahun_ajaran) {
    if ($bulan >= 7) {
        return $bulan - 6; // Juli=1, Agustus=2, ..., Desember=6
    } else {
        return $bulan + 6; // Januari=7, ..., Juni=12
    }
}

// Fungsi untuk mendapatkan tanggal batas akhir bulan berdasarkan bulan dan tahun ajaran
function get_tanggal_batas_bulan($bulan, $tahun_ajaran) {
    if ($bulan >= 7) {
        $tahun = $tahun_ajaran;
    } else {
        $tahun = $tahun_ajaran + 1;
    }
    return date('Y-m-t', strtotime("$tahun-$bulan-01"));
}

// Hitung bulan ajaran saat ini (1-12, Juli=1)
$bulan_ajaran_saat_ini = get_bulan_ke_ajaran($current_month, $tahun);
$is_current_ajaran = ($tahun == 2025); // TA aktif 2025/2026

// Query dengan pencarian
$where = "WHERE r.tahun = $tahun";
if($search) {
    $where .= " AND (a.nama_akun LIKE '%$search%' OR a.kode_akun LIKE '%$search%')";
}

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM rab r LEFT JOIN akun a ON r.id_akun = a.id_akun $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Query RAB dengan join akun
$query = "SELECT r.*, a.nama_akun, a.kode_akun, a.jenis 
          FROM rab r
          LEFT JOIN akun a ON r.id_akun = a.id_akun 
          $where 
          ORDER BY a.kode_akun ASC, r.created_at DESC 
          LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// ==================== DAFTAR TAHUN AJARAN UNTUK FILTER ====================
// Buat daftar lengkap tahun ajaran dari 2023 sampai 2027
$daftar_tahun_ajaran = [2023, 2024, 2025, 2026, 2027];

// Ambil juga tahun unik dari database RAB
$query_tahun_db = mysqli_query($conn, "SELECT DISTINCT tahun FROM rab ORDER BY tahun DESC");
$tahun_dari_db = [];
while($row = mysqli_fetch_assoc($query_tahun_db)) {
    $tahun_dari_db[] = $row['tahun'];
}

// Gabungkan dan buat unik
$semua_tahun = array_unique(array_merge($daftar_tahun_ajaran, $tahun_dari_db));
sort($semua_tahun); // Urutkan ascending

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

// ==================== FUNGSI REKAP DARI TABEL TRANSAKSI ====================

/**
 * Mendapatkan total realisasi untuk bulan tertentu dalam tahun ajaran
 */
function getRealisasiPerBulanAjaran($conn, $id_akun, $tahun_ajaran, $bulan, $tabel_transaksi, $kolom_debit, $kolom_kredit, $kolom_jumlah, $jenis_akun) {
    if(empty($tabel_transaksi)) {
        return 0;
    }
    
    // Tentukan tahun dan batas tanggal berdasarkan bulan
    if($bulan >= 7) {
        $tahun = $tahun_ajaran;
    } else {
        $tahun = $tahun_ajaran + 1;
    }
    
    $start_date = "$tahun-$bulan-01";
    $end_date = date('Y-m-t', strtotime($start_date));
    
    $total = 0;
    
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        if($jenis_akun == 'pemasukan') {
            $sql = "SELECT SUM($kolom_debit) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_date' AND '$end_date'";
        } else {
            $sql = "SELECT SUM($kolom_kredit) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_date' AND '$end_date'";
        }
        $query = mysqli_query($conn, $sql);
        $data = mysqli_fetch_assoc($query);
        $total = $data['total'] ?? 0;
    } 
    else if(!empty($kolom_jumlah)) {
        if($jenis_akun == 'pemasukan') {
            $sql = "SELECT SUM($kolom_jumlah) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_date' AND '$end_date'
                    AND (jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan')";
        } else {
            $sql = "SELECT SUM($kolom_jumlah) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_date' AND '$end_date'
                    AND (jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran')";
        }
        $query = mysqli_query($conn, $sql);
        $data = mysqli_fetch_assoc($query);
        $total = $data['total'] ?? 0;
    }
    
    return $total;
}

/**
 * Mendapatkan total realisasi akumulasi dari awal tahun ajaran (Juli) sampai tanggal tertentu
 */
function getRealisasiAkumulasiSampaiTanggalAjaran($conn, $id_akun, $tahun_ajaran, $sampai_tanggal, $tabel_transaksi, $kolom_debit, $kolom_kredit, $kolom_jumlah, $jenis_akun) {
    if(empty($tabel_transaksi)) {
        return 0;
    }
    
    // Awal tahun ajaran adalah 1 Juli tahun_ajaran
    $start_ajaran = "$tahun_ajaran-07-01";
    
    $total = 0;
    
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        if($jenis_akun == 'pemasukan') {
            $sql = "SELECT SUM($kolom_debit) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_ajaran' AND '$sampai_tanggal'";
        } else {
            $sql = "SELECT SUM($kolom_kredit) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_ajaran' AND '$sampai_tanggal'";
        }
        $query = mysqli_query($conn, $sql);
        $data = mysqli_fetch_assoc($query);
        $total = $data['total'] ?? 0;
    }
    else if(!empty($kolom_jumlah)) {
        if($jenis_akun == 'pemasukan') {
            $sql = "SELECT SUM($kolom_jumlah) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_ajaran' AND '$sampai_tanggal'
                    AND (jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan')";
        } else {
            $sql = "SELECT SUM($kolom_jumlah) as total 
                    FROM $tabel_transaksi 
                    WHERE id_akun = '$id_akun' 
                    AND tanggal BETWEEN '$start_ajaran' AND '$sampai_tanggal'
                    AND (jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran')";
        }
        $query = mysqli_query($conn, $sql);
        $data = mysqli_fetch_assoc($query);
        $total = $data['total'] ?? 0;
    }
    
    return $total;
}

// Cek apakah ada tabel transaksi untuk ditampilkan peringatan
$has_transaksi_table = !empty($tabel_transaksi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Realisasi Anggaran | SIMKEU - TA <?= format_tahun_ajaran($tahun); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        
        .sidebar-menu .collapse .menu-item {
            padding-left: 3rem !important;
        }
        
        .collapse {
            transition: none !important;
        }
        
        .collapsing {
            transition: none !important;
            display: none !important;
        }
        
        .main-content { margin-left: 280px; padding: 1.5rem; }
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
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .btn-add {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-add:hover {
            background: linear-gradient(95deg, #134b67, #0e3a4f);
            color: white;
        }
        
        .laporan-table {
            font-size: 0.85rem;
            border-collapse: collapse;
            width: 100%;
        }
        .laporan-table th {
            background: #1a4a66;
            color: white;
            padding: 12px 8px;
            text-align: center;
            border: 1px solid #2c6b8f;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        .laporan-table td {
            padding: 10px 8px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .laporan-table tbody tr:hover {
            background-color: #f5f9fc;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        
        .progress-container {
            min-width: 140px;
        }
        .progress {
            height: 8px;
            border-radius: 10px;
            background-color: #e9ecef;
        }
        .progress-bar-over {
            background-color: #dc3545;
        }
        .progress-bar-under {
            background-color: #28a745;
        }
        .progress-bar-balance {
            background-color: #ffc107;
        }
        .persen-text {
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 4px;
        }
        .persen-over {
            color: #dc3545;
        }
        .persen-under {
            color: #28a745;
        }
        .persen-balance {
            color: #d4a000;
        }
        
        .badge-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        .badge-over {
            background-color: #dc3545;
            color: white;
        }
        .badge-under {
            background-color: #28a745;
            color: white;
        }
        .badge-balance {
            background-color: #ffc107;
            color: #000;
        }
        
        .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        .total-row td {
            padding: 12px 8px;
        }
        
        .action-icons {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
        }
        .action-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
        }
        .action-icon.edit {
            background: #ffc107;
            color: #000;
        }
        .action-icon.edit:hover {
            background: #e0a800;
            color: #000;
            transform: scale(1.05);
        }
        .action-icon.delete {
            background: #dc3545;
            color: white;
        }
        .action-icon.delete:hover {
            background: #c82333;
            transform: scale(1.05);
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: none;
            justify-content: center;
            align-items: center;
        }
        .spinner-custom {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #1e5a7a;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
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
        
        .table-wrapper {
            overflow-x: auto;
            max-width: 100%;
            border-radius: 12px;
        }
        
        .perkiraan-text {
            font-weight: 600;
            color: #1f3b4c;
        }
        
        .date-info {
            font-size: 0.7rem;
            font-weight: normal;
            display: block;
            color: #a8c8d8;
        }
        
        .warning-banner {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .ta-badge {
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 10px;
            vertical-align: middle;
        }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .laporan-table { font-size: 0.7rem; }
            .laporan-table th, .laporan-table td { padding: 5px; }
            .action-icon { width: 28px; height: 28px; }
            .action-icon i { font-size: 0.75rem; }
            .progress-container { min-width: 100px; }
        }
    </style>
</head>
<body>

<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-custom"></div>
</div>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="logo.png" alt="Logo SIMKEU">
        </div>
        <h4>SIMKEU</h4>
        <p>SMP Al-Qur'an & Dakwah Alam Banjarnegara</p>
    </div>
    <div class="sidebar-menu">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        ?>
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
            <a href="data_siswa.php" class="menu-item <?= ($current_page == 'data_siswa.php') ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Data Siswa</span>
            </a>
            <a href="data_akun.php" class="menu-item <?= ($current_page == 'data_akun.php') ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                <span>Data Akun</span>
            </a>
        </div>

        <a href="kas.php" class="menu-item <?= ($current_page == 'kas.php') ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt"></i>
            <span>Transaksi</span>
        </a>
        <a href="rab.php" class="menu-item <?= ($current_page == 'rab.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>RAB</span>
        </a>
        <a href="laporan.php" class="menu-item <?= ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Laporan</span>
        </a>
        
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
            <h4>Laporan Realisasi Anggaran Biaya (RAB)
            <p>Laporan realisasi anggaran per tahun ajaran (Juli - Juni)</p>
        
        </div>
    </div>

    <?php if(!$has_transaksi_table): ?>
    <div class="warning-banner">
        <i class="fas fa-exclamation-triangle text-warning me-2"></i>
        <strong>Perhatian!</strong> Tabel transaksi (kas/transaksi) belum tersedia. 
        Realisasi anggaran saat ini menggunakan data simulasi. 
        Silakan input transaksi melalui menu <a href="kas.php">Transaksi</a> untuk melihat data real.
    </div>
    <?php endif; ?>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h5 class="mb-0">LAPORAN REALISASI ANGGARAN TA <?= format_tahun_ajaran($tahun); ?></h5>
            <div class="d-flex gap-2">
                <form method="GET" class="d-flex gap-2 flex-wrap" id="filterForm">
                    <select name="tahun" class="form-select" style="width: 140px;" onchange="this.form.submit()">
                        <?php 
                        // Urutkan descending (terbaru di atas)
                        $semua_tahun_desc = array_reverse($semua_tahun);
                        foreach($semua_tahun_desc as $th): 
                        ?>
                            <option value="<?= $th; ?>" <?= $tahun == $th ? 'selected' : ''; ?>>
                                TA <?= format_tahun_ajaran($th); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="bulan" class="form-select" style="width: 140px;" onchange="this.form.submit()">
                        <option value="0">-- Semua Bulan --</option>
                        <?php foreach($urutan_bulan_ajaran as $bln): ?>
                            <option value="<?= $bln; ?>" <?= $bulan_filter == $bln ? 'selected' : ''; ?>>
                                <?= $nama_bulan_ajaran[$bln]; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" class="form-control" style="width: 200px;" placeholder="Cari kode/nama akun..." value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    <?php if($search): ?>
                        <a href="?tahun=<?= $tahun; ?>&bulan=<?= $bulan_filter; ?>" class="btn btn-secondary"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </form>
                <a href="tambah_rab.php?tahun=<?= $tahun; ?>" class="btn-add btn">
                    <i class="fas fa-plus"></i> Tambah RAB
                </a>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="laporan-table table-bordered">
                <thead>
                    <tr>
                        <th width="8%">Kode</th>
                        <th width="20%">Perkiraan</th>
                        <th width="8%">Jenis</th>
                        <?php if($bulan_filter == 0): ?>
                            <?php foreach($urutan_bulan_ajaran as $bln): ?>
                                <th width="6%"><?= substr($nama_bulan_ajaran[$bln], 0, 3); ?></th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th width="12%"><?= $nama_bulan_ajaran[$bulan_filter]; ?></th>
                        <?php endif; ?>
                        <th width="12%">
                            S/D Saat Ini
                            <small class="date-info">(dari Juli <?= $tahun; ?>)</small>
                        </th>
                        <th width="12%">Anggaran / TA</th>
                        <th width="10%">Sisa</th>
                        <th width="12%">+/- (Realisasi)</th>
                        <th width="6%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $grand_total_per_bulan = array_fill_keys($urutan_bulan_ajaran, 0);
                    $grand_total_sd = 0;
                    $grand_total_anggaran = 0;
                    $grand_total_sisa = 0;
                    
                    if($result && mysqli_num_rows($result) > 0):
                        while($row = mysqli_fetch_assoc($result)):
                            $id_akun = $row['id_akun'];
                            $tahun_rab = $row['tahun'];
                            $anggaran_tahun = $row['total_anggaran'];
                            $jenis_akun = $row['jenis'];
                            
                            // Ambil realisasi per bulan (sesuai urutan tahun ajaran)
                            $realisasi_per_bulan = [];
                            foreach($urutan_bulan_ajaran as $bln) {
                                if($has_transaksi_table) {
                                    $realisasi_per_bulan[$bln] = getRealisasiPerBulanAjaran($conn, $id_akun, $tahun_rab, $bln, $tabel_transaksi, $kolom_debit, $kolom_kredit, $kolom_jumlah, $jenis_akun);
                                } else {
                                    // Simulasi: anggaran per bulan
                                    $realisasi_per_bulan[$bln] = $anggaran_tahun / 12;
                                }
                                $grand_total_per_bulan[$bln] += $realisasi_per_bulan[$bln];
                            }
                            
                            // S/D Saat Ini = akumulasi realisasi dari awal tahun ajaran (Juli) sampai hari ini
                            if($has_transaksi_table) {
                                $realisasi_sd = getRealisasiAkumulasiSampaiTanggalAjaran($conn, $id_akun, $tahun_rab, $current_date, $tabel_transaksi, $kolom_debit, $kolom_kredit, $kolom_jumlah, $jenis_akun);
                            } else {
                                // Simulasi: proporsional berdasarkan bulan ajaran yang sudah dilalui
                                $bulan_ke = get_bulan_ke_ajaran($current_month, $tahun_rab);
                                $realisasi_sd = ($anggaran_tahun / 12) * $bulan_ke;
                            }
                            
                            $sisa_anggaran = $anggaran_tahun - $realisasi_sd;
                            $persen = $anggaran_tahun > 0 ? round(($realisasi_sd / $anggaran_tahun) * 100, 2) : 0;
                            
                            if($sisa_anggaran < 0) {
                                $status_class = 'over';
                                $status_text = 'Over';
                                $progress_class = 'progress-bar-over';
                                $persen_class = 'persen-over';
                                $status_icon = '<i class="fas fa-exclamation-triangle"></i>';
                            } elseif($sisa_anggaran > 0) {
                                $status_class = 'under';
                                $status_text = 'Under';
                                $progress_class = 'progress-bar-under';
                                $persen_class = 'persen-under';
                                $status_icon = '<i class="fas fa-chart-line"></i>';
                            } else {
                                $status_class = 'balance';
                                $status_text = 'Balance';
                                $progress_class = 'progress-bar-balance';
                                $persen_class = 'persen-balance';
                                $status_icon = '<i class="fas fa-check-circle"></i>';
                            }
                            
                            $progress_width = min($persen, 100);
                            
                            $grand_total_sd += $realisasi_sd;
                            $grand_total_anggaran += $anggaran_tahun;
                            $grand_total_sisa += $sisa_anggaran;
                    ?>
                    <tr>
                        <td class="text-center"><strong><?= htmlspecialchars($row['kode_akun'] ?: '-'); ?></strong></td>
                        <td class="perkiraan-text"><?= htmlspecialchars($row['nama_akun'] ?: '-'); ?></td>
                        <td class="text-center">
                            <span class="badge <?= $jenis_akun == 'pemasukan' ? 'bg-success' : 'bg-danger'; ?>">
                                <?= ucfirst($jenis_akun); ?>
                            </span>
                        </td>
                        <?php if($bulan_filter == 0): ?>
                            <?php foreach($urutan_bulan_ajaran as $bln): ?>
                                <td class="text-right"><?= number_format($realisasi_per_bulan[$bln], 0, ',', '.'); ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td class="text-right"><?= number_format($realisasi_per_bulan[$bulan_filter], 0, ',', '.'); ?></td>
                        <?php endif; ?>
                        <td class="text-right"><strong><?= number_format($realisasi_sd, 0, ',', '.'); ?></strong></td>
                        <td class="text-right"><?= number_format($anggaran_tahun, 0, ',', '.'); ?></td>
                        <td class="text-right <?= $sisa_anggaran < 0 ? 'text-danger' : ($sisa_anggaran > 0 ? 'text-success' : ''); ?>">
                            <?= number_format(abs($sisa_anggaran), 0, ',', '.'); ?>
                        </td>
                        <td class="text-center">
                            <div class="progress-container">
                                <div class="progress">
                                    <div class="progress-bar <?= $progress_class; ?>" 
                                         role="progressbar" 
                                         style="width: <?= $progress_width; ?>%" 
                                         aria-valuenow="<?= $progress_width; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="persen-text <?= $persen_class; ?>">
                                    <?= $status_icon; ?> <?= number_format(abs($persen), 1); ?>% (<?= $status_text; ?>)
                                </div>
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="action-icons">
                                <a href="edit_rab.php?id=<?= $row['id_rab']; ?>" class="action-icon edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="hapusRAB(<?= $row['id_rab']; ?>, '<?= addslashes($row['nama_akun']); ?>')" class="action-icon delete" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="<?= $bulan_filter == 0 ? (13 + count($urutan_bulan_ajaran)) : (13 + 1); ?>" class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                            Belum ada data RAB untuk TA <?= format_tahun_ajaran($tahun); ?>. 
                            <a href="tambah_rab.php?tahun=<?= $tahun; ?>" class="btn btn-sm btn-primary ms-2">Tambah RAB baru</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <!-- Total Keseluruhan -->
                    <tr class="total-row">
                        <td colspan="3" class="text-end fw-bold">TOTAL KESELURUHAN</td>
                        <?php if($bulan_filter == 0): ?>
                            <?php foreach($urutan_bulan_ajaran as $bln): ?>
                                <td class="text-right fw-bold"><?= number_format($grand_total_per_bulan[$bln], 0, ',', '.'); ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td class="text-right fw-bold"><?= number_format($grand_total_per_bulan[$bulan_filter], 0, ',', '.'); ?></td>
                        <?php endif; ?>
                        <td class="text-right fw-bold"><?= number_format($grand_total_sd, 0, ',', '.'); ?></td>
                        <td class="text-right fw-bold"><?= number_format($grand_total_anggaran, 0, ',', '.'); ?></td>
                        <td class="text-right fw-bold <?= $grand_total_sisa < 0 ? 'text-danger' : ($grand_total_sisa > 0 ? 'text-success' : ''); ?>">
                            <?= number_format(abs($grand_total_sisa), 0, ',', '.'); ?>
                        </td>
                        <td class="text-center">
                            <?php 
                            $grand_persen = $grand_total_anggaran > 0 ? round(($grand_total_sd / $grand_total_anggaran) * 100, 2) : 0;
                            $grand_status = $grand_total_sisa < 0 ? 'Over' : ($grand_total_sisa > 0 ? 'Under' : 'Balance');
                            $grand_progress_class = $grand_total_sisa < 0 ? 'progress-bar-over' : ($grand_total_sisa > 0 ? 'progress-bar-under' : 'progress-bar-balance');
                            $grand_persen_class = $grand_total_sisa < 0 ? 'persen-over' : ($grand_total_sisa > 0 ? 'persen-under' : 'persen-balance');
                            $grand_icon = $grand_total_sisa < 0 ? '<i class="fas fa-exclamation-triangle"></i>' : ($grand_total_sisa > 0 ? '<i class="fas fa-chart-line"></i>' : '<i class="fas fa-check-circle"></i>');
                            $grand_progress_width = min($grand_persen, 100);
                            ?>
                            <div class="progress-container">
                                <div class="progress">
                                    <div class="progress-bar <?= $grand_progress_class; ?>" 
                                         role="progressbar" 
                                         style="width: <?= $grand_progress_width; ?>%" 
                                         aria-valuenow="<?= $grand_progress_width; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="persen-text <?= $grand_persen_class; ?> fw-bold">
                                    <?= $grand_icon; ?> <?= number_format(abs($grand_persen), 1); ?>% (<?= $grand_status; ?>)
                                </div>
                            </div>
                        </td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php if($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?= $page-1; ?>&tahun=<?= $tahun; ?>&bulan=<?= $bulan_filter; ?>&search=<?= urlencode($search); ?>">« Prev</a>
                </li>
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?= $i; ?>&tahun=<?= $tahun; ?>&bulan=<?= $bulan_filter; ?>&search=<?= urlencode($search); ?>"><?= $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?= $page+1; ?>&tahun=<?= $tahun; ?>&bulan=<?= $bulan_filter; ?>&search=<?= urlencode($search); ?>">Next »</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        
        <div class="mt-3 text-end">
            <span class="badge-over badge-status">Over</span> = Realisasi Melebihi Anggaran &nbsp;&nbsp;
            <span class="badge-under badge-status">Under</span> = Realisasi Dibawah Anggaran &nbsp;&nbsp;
            <span class="badge-balance badge-status">Balance</span> = Realisasi Sesuai Anggaran
        </div>
        
        <div class="mt-2 text-muted small">
            <i class="fas fa-info-circle"></i> * Tahun ajaran: Juli <?= $tahun; ?> - Juni <?= $tahun + 1; ?><br>
            <?php if($has_transaksi_table): ?>
                * Realisasi dihitung berdasarkan total transaksi pada tabel <strong><?= $tabel_transaksi; ?></strong><br>
                * S/D Saat Ini = Akumulasi realisasi dari awal tahun ajaran (Juli <?= $tahun; ?>) sampai hari ini (<strong><?= date('d F Y'); ?></strong>)
            <?php else: ?>
                * Data realisasi menggunakan simulasi proporsional (karena tabel transaksi belum tersedia)<br>
                * Silakan input transaksi melalui menu <a href="kas.php">Transaksi</a> untuk melihat data real.
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showLoading() { 
    $('#loadingOverlay').fadeIn(); 
}

function hideLoading() { 
    $('#loadingOverlay').fadeOut(); 
}

function hapusRAB(id, nama_akun) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        html: `Data RAB untuk akun <strong>${nama_akun}</strong> akan dihapus secara permanen!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            showLoading();
            $.ajax({
                url: 'hapus_rab.php',
                type: 'POST',
                data: { id_rab: id },
                dataType: 'json',
                success: function(response) {
                    hideLoading();
                    if(response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: response.message
                        });
                    }
                },
                error: function(xhr, status, error) {
                    hideLoading();
                    console.error('AJAX Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Terjadi kesalahan: ' + error
                    });
                }
            });
        }
    });
}

<?php if(isset($_SESSION['success'])): ?>
    Swal.fire({
        icon: 'success',
        title: 'Sukses!',
        text: '<?= $_SESSION['success']; ?>',
        timer: 1500,
        showConfirmButton: false
    });
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>
</script>
</body>
</html>