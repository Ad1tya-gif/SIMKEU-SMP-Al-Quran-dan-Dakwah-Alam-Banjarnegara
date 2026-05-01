<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Fungsi untuk format tahun ajaran
function format_tahun_ajaran($tahun) {
    return $tahun . '/' . ($tahun + 1);
}

// ==============================================
// DAPATKAN TAHUN AJARAN DARI PARAMETER ATAU DEFAULT (2025/2026)
// ==============================================
$tahun_dashboard = isset($_GET['tahun']) ? (int)$_GET['tahun'] : 2025; // Default TA 2025/2026

// ==============================================
// DAFTAR TAHUN AJARAN UNTUK FILTER
// ==============================================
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

// ==============================================
// CEK TABEL TRANSAKSI
// ==============================================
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

$has_transaksi_table = !empty($tabel_transaksi);

// ==============================================
// TANGGAL SEKARANG DAN BULAN AJARAN
// ==============================================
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

// ==============================================
// FUNGSI REKAP DARI TABEL TRANSAKSI (BERDASARKAN TAHUN AJARAN)
// ==============================================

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

// ==============================================
// AMBIL DATA RAB UNTUK DASHBOARD BERDASARKAN TAHUN AJARAN
// ==============================================

// Query RAB dengan join akun untuk tahun ajaran yang dipilih
$rab_query = "SELECT r.*, a.nama_akun, a.kode_akun, a.jenis 
              FROM rab r
              LEFT JOIN akun a ON r.id_akun = a.id_akun 
              WHERE r.tahun = $tahun_dashboard
              ORDER BY a.jenis DESC, a.kode_akun ASC";
$rab_data = mysqli_query($conn, $rab_query);

// Variabel untuk akumulasi
$total_anggaran = 0;
$total_realisasi_sd = 0;

// Hitung total hari dalam tahun ajaran (dari Juli ke Juni)
$start_ajaran = "$tahun_dashboard-07-01";
$end_ajaran = ($tahun_dashboard + 1) . "-06-30";
$total_hari_ajaran = (strtotime($end_ajaran) - strtotime($start_ajaran)) / (60 * 60 * 24) + 1;

// Hitung hari yang sudah berlalu dalam tahun ajaran
if($current_date < $start_ajaran) {
    $hari_berlalu = 0;
} elseif($current_date > $end_ajaran) {
    $hari_berlalu = $total_hari_ajaran;
} else {
    $hari_berlalu = (strtotime($current_date) - strtotime($start_ajaran)) / (60 * 60 * 24) + 1;
}

while($row = mysqli_fetch_assoc($rab_data)) {
    $id_akun = $row['id_akun'];
    $anggaran = $row['total_anggaran'];
    $jenis_akun = $row['jenis'];
    
    // Realisasi S/D Sekarang (akumulasi dari Juli tahun ajaran)
    if($has_transaksi_table) {
        $realisasi_sd = getRealisasiAkumulasiSampaiTanggalAjaran($conn, $id_akun, $tahun_dashboard, $current_date, $tabel_transaksi, $kolom_debit, $kolom_kredit, $kolom_jumlah, $jenis_akun);
    } else {
        // Simulasi proporsional berdasarkan hari yang sudah berlalu dalam tahun ajaran
        if($total_hari_ajaran > 0 && $hari_berlalu > 0) {
            $realisasi_sd = ($anggaran / $total_hari_ajaran) * $hari_berlalu;
        } else {
            $realisasi_sd = 0;
        }
    }
    
    $total_anggaran += $anggaran;
    $total_realisasi_sd += $realisasi_sd;
}

$sisa_anggaran = $total_anggaran - $total_realisasi_sd;
$persentase_realisasi = $total_anggaran > 0 ? ($total_realisasi_sd / $total_anggaran) * 100 : 0;

// ==============================================
// DATA KEUANGAN UMUM (SELURUH PERIODE)
// ==============================================

$pemasukan = 0;
$pengeluaran = 0;

if($has_transaksi_table) {
    if(!empty($kolom_debit) && !empty($kolom_kredit)) {
        $query_pemasukan = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_debit),0) as total FROM $tabel_transaksi");
        $query_pengeluaran = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_kredit),0) as total FROM $tabel_transaksi");
    } else {
        $query_pemasukan = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_jumlah),0) as total FROM $tabel_transaksi WHERE jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan'");
        $query_pengeluaran = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_jumlah),0) as total FROM $tabel_transaksi WHERE jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran'");
    }
    $pemasukan = mysqli_fetch_assoc($query_pemasukan)['total'];
    $pengeluaran = mysqli_fetch_assoc($query_pengeluaran)['total'];
}

$saldo = $pemasukan - $pengeluaran;

// Grafik data 6 bulan terakhir (untuk dashboard umum, tetap menggunakan bulan kalender)
$chart_data = [];
if($has_transaksi_table) {
    for ($i = 5; $i >= 0; $i--) {
        $bulan = date('Y-m', strtotime("-$i months"));
        $pemasukan_bulan = 0;
        $pengeluaran_bulan = 0;
        
        if(!empty($kolom_debit) && !empty($kolom_kredit)) {
            $query_pem = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_debit),0) as total FROM $tabel_transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'");
            $query_peng = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_kredit),0) as total FROM $tabel_transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'");
            $pemasukan_bulan = mysqli_fetch_assoc($query_pem)['total'];
            $pengeluaran_bulan = mysqli_fetch_assoc($query_peng)['total'];
        } elseif(!empty($kolom_jumlah)) {
            $query_pem = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_jumlah),0) as total FROM $tabel_transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan' AND (jenis_transaksi = 'pemasukan' OR tipe = 'pemasukan' OR jenis = 'pemasukan')");
            $query_peng = mysqli_query($conn, "SELECT COALESCE(SUM($kolom_jumlah),0) as total FROM $tabel_transaksi WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan' AND (jenis_transaksi = 'pengeluaran' OR tipe = 'pengeluaran' OR jenis = 'pengeluaran')");
            $pemasukan_bulan = mysqli_fetch_assoc($query_pem)['total'];
            $pengeluaran_bulan = mysqli_fetch_assoc($query_peng)['total'];
        }
        
        $chart_data[] = [
            'bulan' => date('M', strtotime("-$i months")),
            'pemasukan' => $pemasukan_bulan,
            'pengeluaran' => $pengeluaran_bulan
        ];
    }
} else {
    // Data dummy jika tidak ada tabel transaksi
    for ($i = 5; $i >= 0; $i--) {
        $chart_data[] = [
            'bulan' => date('M', strtotime("-$i months")),
            'pemasukan' => 0,
            'pengeluaran' => 0
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SIMKEU - TA <?= format_tahun_ajaran($tahun_dashboard); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

        /* Sidebar */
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
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            border-radius: 12px;
        }
        .menu-item i { width: 24px; }
        .menu-item span { font-size: 0.9rem; font-weight: 500; }
        .menu-item:hover, .menu-item.active { background: rgba(255, 255, 255, 0.15); color: white; }
        
        /* Style untuk submenu agar menjorok */
        .sidebar-menu .collapse .menu-item {
            padding-left: 3rem !important;
        }
        
        /* Hilangkan animasi slide pada collapse Bootstrap */
        .collapse {
            transition: none !important;
        }
        
        .collapsing {
            transition: none !important;
            display: none !important;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 1.5rem;
        }

        /* Top Navbar */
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

        .page-title h4 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f3b4c;
        }

        .page-title p {
            font-size: 0.8rem;
            color: #7f8c9a;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        /* Grid */
        .row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -0.75rem;
        }

        .col-md-3, .col-md-6, .col-12 {
            padding: 0 0.75rem;
            margin-bottom: 1.5rem;
        }

        .col-md-3 { width: 25%; }
        .col-md-6 { width: 50%; }
        .col-12 { width: 100%; }

        /* Cards */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.25rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .card-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 0.75rem;
        }

        .card-icon.income { background: #d4edda; color: #155724; }
        .card-icon.expense { background: #f8d7da; color: #721c24; }
        .card-icon.balance { background: #d1ecf1; color: #0c5460; }
        .card-icon.rab { background: #e7e5ff; color: #5a4fcf; }
        .card-icon.realisasi { background: #d4edda; color: #155724; }

        .stat-card h6 {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .stat-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .stat-card small { font-size: 0.7rem; }

        /* Progress Bar */
        .progress-container {
            margin-top: 0.75rem;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 0.7rem;
            margin-bottom: 0.25rem;
        }

        .progress-bar-custom {
            height: 8px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s ease;
            background: #0d6efd;
        }

        /* Info Box */
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
        }

        /* Chart */
        .chart-container {
            background: white;
            border-radius: 20px;
            padding: 1.25rem;
            margin-top: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        canvas { max-height: 300px; }

        .text-success { color: #28a745; }
        .text-danger { color: #dc3545; }
        .text-primary { color: #007bff; }
        .text-warning { color: #ffc107; }
        .text-info { color: #17a2b8; }
        
        .year-filter {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 5px 15px;
            border-radius: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .year-filter select {
            border: 1px solid #ddd;
            border-radius: 20px;
            padding: 5px 10px;
            font-size: 0.9rem;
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
        
        /* Modal Konfirmasi Logout Style */
        .modal-confirm {
            font-family: 'Inter', sans-serif;
        }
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

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
            .col-md-3, .col-md-6 { width: 100%; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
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

        <!-- Menu Master Data - TIDAK OTOMATIS TERBUKA (collapse tanpa show) -->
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
        
        <!-- Tombol Logout dengan data-bs-toggle modal -->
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
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="page-title">
            <h4><i class="fas fa-tachometer-alt"></i> Dashboard Keuangan 
            <p>Ringkasan data keuangan & realisasi anggaran (Juli <?= $tahun_dashboard; ?> - Juni <?= $tahun_dashboard + 1; ?>)</p>
        </div>
        <div class="user-info">
            <div class="year-filter">
                <i class="fas fa-calendar-alt"></i>
                <form method="GET" style="display: inline;">
                    <select name="tahun" onchange="this.form.submit()">
                        <?php 
                        $semua_tahun_desc = array_reverse($semua_tahun);
                        foreach($semua_tahun_desc as $th): 
                        ?>
                            <option value="<?= $th; ?>" <?= $tahun_dashboard == $th ? 'selected' : ''; ?>>
                                TA <?= format_tahun_ajaran($th); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            
            </div>
        </div>
    </div>

    <!-- Info Box -->
    <div class="info-box">
        <i class="fas fa-chart-line me-2"></i>
        <strong>Realisasi Anggaran TA <?= format_tahun_ajaran($tahun_dashboard); ?></strong> 
        dihitung berdasarkan transaksi dari tanggal <strong>1 Juli <?= $tahun_dashboard; ?></strong> sampai <strong><?= date('d M Y'); ?></strong>.
        <?php if(!$has_transaksi_table): ?>
        <span class="text-warning">⚠️ Tabel transaksi belum tersedia, menggunakan data simulasi.</span>
        <?php endif; ?>
    </div>
    
    <?php if(!$has_transaksi_table): ?>
    <div class="warning-banner">
        <i class="fas fa-exclamation-triangle text-warning me-2"></i>
        <strong>Perhatian!</strong> Tabel transaksi (kas/transaksi) belum tersedia. 
        Realisasi anggaran saat ini menggunakan data simulasi proporsional. 
        Silakan input transaksi melalui menu <a href="kas.php">Transaksi</a> untuk melihat data real.
    </div>
    <?php endif; ?>

    <!-- Ringkasan Keuangan Umum -->
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="card-icon income">
                    <i class="fas fa-arrow-down"></i>
                </div>
                <h6>TOTAL PEMASUKAN</h6>
                <h3 class="text-success">Rp <?= number_format($pemasukan, 0, ',', '.'); ?></h3>
                <small><i class="fas fa-calendar"></i> Seluruh periode</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="card-icon expense">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <h6>TOTAL PENGELUARAN</h6>
                <h3 class="text-danger">Rp <?= number_format($pengeluaran, 0, ',', '.'); ?></h3>
                <small><i class="fas fa-calendar"></i> Seluruh periode</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="card-icon balance">
                    <i class="fas fa-wallet"></i>
                </div>
                <h6>SALDO SAAT INI</h6>
                <h3 class="text-primary">Rp <?= number_format($saldo, 0, ',', '.'); ?></h3>
                <small><i class="fas fa-chart-line"></i> Pemasukan - Pengeluaran</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="card-icon rab">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <h6>TOTAL RAB (TA <?= format_tahun_ajaran($tahun_dashboard); ?>)</h6>
                <h3>Rp <?= number_format($total_anggaran, 0, ',', '.'); ?></h3>
                <small><i class="fas fa-check-circle"></i> Total anggaran RAB</small>
            </div>
        </div>
    </div>

    <!-- REALISASI ANGGARAN -->
    <div class="row">
        <div class="col-md-6">
            <div class="stat-card">
                <div class="card-icon realisasi">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h6>REALISASI ANGGARAN (S/D <?= date('d M Y'); ?>)</h6>
                <h3 class="text-success">Rp <?= number_format($total_realisasi_sd, 0, ',', '.'); ?></h3>
                <div class="progress-container">
                    <div class="progress-label">
                        <span>Realisasi dari total RAB</span>
                        <span><?= number_format($persentase_realisasi, 1); ?>%</span>
                    </div>
                    <div class="progress-bar-custom">
                        <div class="progress-fill" style="width: <?= min($persentase_realisasi, 100); ?>%"></div>
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    <i class="fas fa-chart-pie"></i> Dari total RAB Rp <?= number_format($total_anggaran, 0, ',', '.'); ?>
                </small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stat-card">
                <div class="card-icon" style="background: #d1ecf1; color: #0c5460;">
                    <i class="fas fa-coins"></i>
                </div>
                <h6>SISA ANGGARAN</h6>
                <h3 class="text-info">Rp <?= number_format(max(0, $sisa_anggaran), 0, ',', '.'); ?></h3>
                <div class="progress-container">
                    <div class="progress-label">
                        <span>Sisa Anggaran</span>
                        <span><?= number_format(max(0, 100 - $persentase_realisasi), 1); ?>%</span>
                    </div>
                    <div class="progress-bar-custom">
                        <div class="progress-fill" style="width: <?= max(0, 100 - $persentase_realisasi); ?>%; background: #17a2b8;"></div>
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    <i class="fas fa-clock"></i> Anggaran yang belum terealisasi
                </small>
            </div>
        </div>
    </div>

    <!-- Grafik Keuangan -->
    <div class="chart-container">
        <h6><i class="fas fa-chart-line"></i> Grafik Pemasukan & Pengeluaran (6 Bulan Terakhir)</h6>
        <canvas id="keuanganChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const ctx = document.getElementById('keuanganChart').getContext('2d');
    const chartData = <?= json_encode($chart_data); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.map(item => item.bulan),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: chartData.map(item => item.pemasukan),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#28a745'
                },
                {
                    label: 'Pengeluaran',
                    data: chartData.map(item => item.pengeluaran),
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#dc3545'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                }
            }
        }
    });
</script>
</body>
</html>