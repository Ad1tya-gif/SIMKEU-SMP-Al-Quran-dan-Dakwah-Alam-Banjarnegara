<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Ambil data untuk dropdown
$akun_list = mysqli_query($conn, "SELECT id_akun, kode_akun, nama_akun, jenis FROM akun ORDER BY jenis, kode_akun");

// Ambil data siswa dengan angkatan minimal dari database
$query_min_angkatan = mysqli_query($conn, "SELECT MIN(angkatan) as min_angkatan FROM siswa WHERE status_aktif = 'aktif'");
$min_angkatan_data = mysqli_fetch_assoc($query_min_angkatan);
$min_angkatan = $min_angkatan_data['min_angkatan'] ?? 2023;

// Ambil data siswa (semua, untuk filter nanti akan menggunakan JavaScript)
$siswa_list = mysqli_query($conn, "SELECT id_siswa, nis, nama_siswa, kelas_saat_ini, angkatan, status_aktif FROM siswa WHERE status_aktif = 'aktif' ORDER BY angkatan DESC, nama_siswa");

$rab_list = mysqli_query($conn, "SELECT id_rab, nama_kegiatan, total_anggaran FROM rab WHERE status = 'aktif' ORDER BY tahun DESC");

// Daftar bulan
$bulan_list = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Kas | SIMKEU - SMP Al-Quran & Dakwah Alam Banjarnegara</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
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
            overflow-x: hidden;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(180deg, #0f2b3d 0%, #1a4a66 100%);
            color: white;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1rem;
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

        .sidebar-logo i {
            font-size: 2rem;
            color: white;
        }

        .sidebar-header h4 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }

        .sidebar-header p {
            font-size: 0.7rem;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 0 1rem;
        }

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

        .menu-item i {
            width: 24px;
            font-size: 1.1rem;
        }

        .menu-item span {
            font-size: 0.9rem;
            font-weight: 500;
        }

        .menu-item:hover, .menu-item.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        /* Style untuk submenu agar menjorok */
        .sidebar-menu .collapse .menu-item {
            padding-left: 3rem !important;
        }

        .main-content {
            margin-left: 280px;
            padding: 1.5rem;
            transition: all 0.3s ease;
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

        .page-title h4 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f3b4c;
            margin: 0;
        }

        .page-title p {
            font-size: 0.8rem;
            color: #7f8c9a;
            margin: 0;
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
            font-size: 1.1rem;
        }

        .user-name {
            font-weight: 600;
            color: #1f3b4c;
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .btn-add {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-add:hover {
            background: linear-gradient(95deg, #144f6b, #0e3e55);
            color: white;
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #ffc107;
            color: #000;
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
            cursor: pointer;
        }

        .badge-aktif {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
        }

        .modal-custom .modal-content {
            border-radius: 20px;
            border: none;
        }

        .modal-custom .modal-header {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 1rem 1.5rem;
        }

        .modal-custom .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-custom .modal-body {
            padding: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #1f3b4c;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 0.6rem 1rem;
            font-size: 0.9rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44, 125, 160, 0.1);
        }

        /* Checkbox bulan styling */
        .bulan-checkbox-group {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        
        .bulan-checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .bulan-checkbox-item:hover {
            background: #e8f4f8;
        }
        
        .bulan-checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #1e5a7a;
        }
        
        .bulan-checkbox-item label {
            margin: 0;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .select-all-bulan {
            margin-bottom: 10px;
            padding: 8px 12px;
            background: #e9ecef;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .keterangan-preview {
            background: #e8f4f8;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #1a4a66;
            border-left: 3px solid #1a4a66;
            margin-top: 10px;
        }
        
        .keterangan-preview-spp {
            background: #d4edda;
            border-left-color: #28a745;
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

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .bulan-checkbox-group {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .pagination-custom {
            margin-top: 1.5rem;
            display: flex;
            justify-content: center;
            gap: 0.5rem;
        }

        .pagination-custom .page-item {
            list-style: none;
        }

        .pagination-custom .page-link {
            padding: 0.5rem 1rem;
            border-radius: 10px;
            color: #1e5a7a;
            text-decoration: none;
            border: 1px solid #dee2e6;
            transition: all 0.3s;
            cursor: pointer;
        }

        .pagination-custom .page-item.active .page-link {
            background: #1e5a7a;
            color: white;
            border-color: #1e5a7a;
        }

        .pagination-custom .page-link:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        /* Select2 custom styling */
        .select2-container--bootstrap-5 .select2-selection {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            min-height: 45px;
        }
        
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 42px;
            padding-left: 1rem;
        }
        
        .select2-container--bootstrap-5 .select2-dropdown {
            border-radius: 12px;
            border-color: #e2e8f0;
        }
        
        /* Info siswa pada select2 */
        .select2-results__option .siswa-info {
            font-size: 0.75rem;
            color: #6c757d;
            display: block;
        }
        
        .select2-results__option .siswa-nis {
            font-weight: 600;
            color: #1e5a7a;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1rem;
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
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
        <p>SMP Al-Quran & Dakwah Alam<br>Banjarnegara</p>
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

<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-custom"></div>
</div>

<div class="main-content">
    <div class="top-navbar">
        <div class="page-title">
            <h4>Transaksi</h4>
            <p>Kelola semua transaksi keuangan</p>
        
        </div>
    </div>

    <div class="filter-card">
        <form id="filterForm" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Filter Bulan</label>
                <input type="month" name="bulan" id="filterBulan" class="form-control" value="<?= date('Y-m'); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Jenis Transaksi</label>
                <select name="jenis" id="filterJenis" class="form-select">
                    <option value="">Semua</option>
                    <option value="pemasukan">Pemasukan</option>
                    <option value="pengeluaran">Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Cari</label>
                <input type="text" name="search" id="filterSearch" class="form-control" placeholder="Keterangan / Akun...">
            </div>
            <div class="col-md-3">
                <button type="button" id="btnFilter" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4" id="summaryCards">
        <div class="col-md-4">
            <div class="stat-card">
                <small class="text-success">Total Pemasukan</small>
                <h5 class="text-success mb-0" id="totalPemasukan">Rp 0</h5>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <small class="text-danger">Total Pengeluaran</small>
                <h5 class="text-danger mb-0" id="totalPengeluaran">Rp 0</h5>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <small class="text-primary">Saldo</small>
                <h5 class="text-primary mb-0" id="totalSaldo">Rp 0</h5>
            </div>
        </div>
    </div>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Daftar Transaksi</h5>
            <button type="button" class="btn-add" onclick="openModalTambah()">
                <i class="fas fa-plus"></i> Tambah Transaksi
            </button>
        </div>

        <div id="tableContent"></div>
        <div id="paginationContent"></div>
    </div>
</div>

<!-- Modal Tambah/Edit Transaksi -->
<div class="modal fade modal-custom" id="transaksiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="transaksiForm">
                    <input type="hidden" name="id_transaksi" id="id_transaksi">
                    <input type="hidden" name="bulan_terpilih" id="bulan_terpilih">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal *</label>
                            <input type="date" name="tanggal" id="tanggal" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis Transaksi *</label>
                            <select name="jenis_transaksi" id="jenis_transaksi" class="form-select" required>
                                <option value="">Pilih Jenis</option>
                                <option value="pemasukan">Pemasukan</option>
                                <option value="pengeluaran">Pengeluaran</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Akun *</label>
                        <select name="id_akun" id="id_akun" class="form-select" required>
                            <option value="">Pilih Akun</option>
                            <?php 
                            mysqli_data_seek($akun_list, 0);
                            while($akun = mysqli_fetch_assoc($akun_list)): 
                            ?>
                            <option value="<?= $akun['id_akun']; ?>">
                                <?= $akun['kode_akun']; ?> - <?= $akun['nama_akun']; ?> (<?= ucfirst($akun['jenis']); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="siswaField" style="display: none;">
                        <label class="form-label">Siswa (untuk SPP)</label>
                        <select name="id_siswa" id="id_siswa" class="form-select siswa-select" style="width: 100%;">
                            <option value="">Cari siswa...</option>
                            <?php 
                            mysqli_data_seek($siswa_list, 0);
                            while($siswa = mysqli_fetch_assoc($siswa_list)): 
                            ?>
                            <option value="<?= $siswa['id_siswa']; ?>" 
                                    data-nis="<?= $siswa['nis']; ?>" 
                                    data-nama="<?= htmlspecialchars($siswa['nama_siswa']); ?>" 
                                    data-kelas="<?= htmlspecialchars($siswa['kelas_saat_ini']); ?>" 
                                    data-angkatan="<?= $siswa['angkatan']; ?>">
                                <?= $siswa['nis']; ?> - <?= htmlspecialchars($siswa['nama_siswa']); ?> - Kelas <?= htmlspecialchars($siswa['kelas_saat_ini']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="bulanSppField" style="display: none;">
                        <label class="form-label">Pilih Bulan SPP (bisa lebih dari 1)</label>
                        <div class="select-all-bulan">
                            <input type="checkbox" id="selectAllBulan">
                            <label for="selectAllBulan">Pilih Semua Bulan</label>
                        </div>
                        <div class="bulan-checkbox-group" id="bulanCheckboxGroup">
                            <?php foreach($bulan_list as $index => $bulan): ?>
                            <div class="bulan-checkbox-item">
                                <input type="checkbox" name="bulan_spp[]" value="<?= $bulan; ?>" id="bulan_<?= $index; ?>" class="bulan-checkbox">
                                <label for="bulan_<?= $index; ?>"><?= $bulan; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <small class="text-muted">Centang bulan-bulan yang akan dibayarkan</small>
                    </div>

                    <div class="mb-3" id="tahunField" style="display: none;">
                        <label class="form-label">Tahun SPP</label>
                        <select name="tahun_spp" id="tahun_spp" class="form-select">
                            <option value="">Pilih Tahun</option>
                            <?php
                            $tahun_ini = date('Y');
                            $tahun_akhir = $tahun_ini + 5;
                            for($t = $tahun_akhir; $t >= $min_angkatan; $t--):
                            ?>
                            <option value="<?= $t; ?>" <?= ($t == $tahun_ini) ? 'selected' : ''; ?>><?= $t; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="rabField" style="display: none;">
                        <label class="form-label">RAB (Rencana Anggaran)</label>
                        <select name="id_rab" id="id_rab" class="form-select">
                            <option value="">Pilih RAB</option>
                            <?php 
                            mysqli_data_seek($rab_list, 0);
                            while($rab = mysqli_fetch_assoc($rab_list)): 
                            ?>
                            <option value="<?= $rab['id_rab']; ?>">
                                <?= htmlspecialchars($rab['nama_kegiatan']); ?> (Rp <?= number_format($rab['total_anggaran'], 0, ',', '.'); ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="keterangan" class="form-control" rows="3" placeholder="Isi keterangan transaksi..."></textarea>
                        <div class="keterangan-preview" id="keteranganPreview">
                            <i class="fas fa-info-circle"></i> Keterangan akan otomatis terisi untuk transaksi SPP
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3" id="debitField">
                            <label class="form-label">Jumlah Pemasukan *</label>
                            <input type="number" name="debit" id="debit" class="form-control" step="0.01" value="0">
                        </div>
                        <div class="col-md-6 mb-3" id="kreditField" style="display: none;">
                            <label class="form-label">Jumlah Pengeluaran *</label>
                            <input type="number" name="kredit" id="kredit" class="form-control" step="0.01" value="0">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="simpanTransaksi()">Simpan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let currentPage = 1;
let modal = null;
let minAngkatan = <?= $min_angkatan; ?>;

// Fungsi update keterangan - hanya untuk SPP otomatis
function updateKeterangan() {
    const akunText = $('#id_akun option:selected').text();
    const isSpp = akunText.toLowerCase().includes('spp');
    const jenisTransaksi = $('#jenis_transaksi').val();
    const jumlah = jenisTransaksi === 'pemasukan' ? $('#debit').val() : $('#kredit').val();
    const formattedJumlah = new Intl.NumberFormat('id-ID').format(jumlah);
    
    let keterangan = '';
    let isAutoGenerated = false;
    
    if(isSpp && jenisTransaksi === 'pemasukan') {
        // AUTO GENERATED untuk SPP (TANPA NOMINAL)
        const bulanTerpilih = [];
        $('input[name="bulan_spp[]"]:checked').each(function() {
            bulanTerpilih.push($(this).val());
        });
        const tahunSpp = $('#tahun_spp').val();
        
        if(bulanTerpilih.length > 0 && tahunSpp) {
            if(bulanTerpilih.length === 1) {
                keterangan = `Pembayaran SPP Bulan ${bulanTerpilih[0]} ${tahunSpp}`;
            } else {
                const bulanList = bulanTerpilih.join(', ');
                keterangan = `Pembayaran SPP Bulan ${bulanList} ${tahunSpp} (${bulanTerpilih.length} bulan)`;
            }
            isAutoGenerated = true;
            $('#keterangan').prop('readonly', true);
            $('#keterangan').css('background', '#f8f9fa');
            $('#keteranganPreview').addClass('keterangan-preview-spp');
        } else if(bulanTerpilih.length === 0) {
            keterangan = `Pembayaran SPP`;
            isAutoGenerated = true;
        } else {
            // Tidak otomatis
            $('#keterangan').prop('readonly', false);
            $('#keterangan').css('background', 'white');
            $('#keteranganPreview').removeClass('keterangan-preview-spp');
            keterangan = $('#keterangan').val();
        }
    } else {
        // MANUAL untuk akun lain
        $('#keterangan').prop('readonly', false);
        $('#keterangan').css('background', 'white');
        $('#keteranganPreview').removeClass('keterangan-preview-spp');
        keterangan = $('#keterangan').val();
    }
    
    if(isAutoGenerated) {
        $('#keterangan').val(keterangan);
        $('#keteranganPreview').html(`<i class="fas fa-info-circle"></i> ${keterangan}`);
    } else {
        $('#keteranganPreview').html(`<i class="fas fa-edit"></i> Silakan isi keterangan secara manual`);
    }
}

// Fungsi untuk mengisi dropdown tahun SPP berdasarkan angkatan siswa
function populateTahunSPPBySiswa(angkatan) {
    const tahunSppSelect = $('#tahun_spp');
    const tahunSekarang = new Date().getFullYear();
    const tahunAkhir = tahunSekarang + 5;
    
    tahunSppSelect.empty();
    tahunSppSelect.append('<option value="">Pilih Tahun</option>');
    
    const tahunMulai = angkatan ? Math.max(angkatan, minAngkatan) : minAngkatan;
    
    for(let tahun = tahunAkhir; tahun >= tahunMulai; tahun--) {
        const selected = (tahun == tahunSekarang) ? 'selected' : '';
        tahunSppSelect.append(`<option value="${tahun}" ${selected}>${tahun}</option>`);
    }
}

// Custom template untuk Select2 siswa (menampilkan NIS dan Kelas)
function formatSiswaOption(option) {
    if (!option.id) return option.text;
    
    const nis = $(option.element).data('nis');
    const nama = $(option.element).data('nama');
    const kelas = $(option.element).data('kelas');
    
    return $(`
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong>${nis}</strong> - ${nama}
                <div class="siswa-info">Kelas: ${kelas}</div>
            </div>
        </div>
    `);
}

function formatSiswaSelection(option) {
    if (!option.id) return option.text;
    
    const nis = $(option.element).data('nis');
    const nama = $(option.element).data('nama');
    const kelas = $(option.element).data('kelas');
    
    return `${nis} - ${nama} (Kelas ${kelas})`;
}

$(document).ready(function() {
    modal = new bootstrap.Modal(document.getElementById('transaksiModal'));
    $('#tanggal').val(new Date().toISOString().split('T')[0]);
    loadData();
    
    // Inisialisasi Select2 untuk dropdown siswa dengan custom template
    $('.siswa-select').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Cari siswa...',
        allowClear: true,
        dropdownParent: $('#transaksiModal'),
        templateResult: formatSiswaOption,
        templateSelection: formatSiswaSelection,
        escapeMarkup: function(m) { return m; }
    });
    
    $('#btnFilter').click(function() {
        currentPage = 1;
        loadData();
    });
    
    $('#filterBulan, #filterJenis, #filterSearch').keypress(function(e) {
        if(e.which == 13) {
            currentPage = 1;
            loadData();
        }
    });
    
    $('#jenis_transaksi').change(function() {
        const jenis = $(this).val();
        if(jenis === 'pemasukan') {
            $('#debitField').show();
            $('#kreditField').hide();
            $('#debit').prop('required', true);
            $('#kredit').prop('required', false);
            $('#kredit').val(0);
        } else if(jenis === 'pengeluaran') {
            $('#debitField').hide();
            $('#kreditField').show();
            $('#debit').prop('required', false);
            $('#kredit').prop('required', true);
            $('#debit').val(0);
        }
        updateKeterangan();
    });
    
    $('#id_akun').change(function() {
        const selectedOption = $(this).find('option:selected');
        const akunText = selectedOption.text();
        
        // Cek apakah akun terkait dengan SPP
        if(akunText.toLowerCase().includes('spp')) {
            $('#siswaField').show();
            $('#bulanSppField').show();
            $('#tahunField').show();
            $('#id_siswa').prop('required', true);
            $('#tahun_spp').prop('required', true);
            
            // Reset select2
            $('.siswa-select').val('').trigger('change');
            populateTahunSPPBySiswa(null);
        } else {
            $('#siswaField').hide();
            $('#bulanSppField').hide();
            $('#tahunField').hide();
            $('#id_siswa').prop('required', false);
            $('#tahun_spp').prop('required', false);
            $('input[name="bulan_spp[]"]').prop('checked', false);
            $('#selectAllBulan').prop('checked', false);
        }
        
        // Cek apakah akun terkait dengan RAB
        if(akunText.toLowerCase().includes('rab') || akunText.toLowerCase().includes('kegiatan')) {
            $('#rabField').show();
        } else {
            $('#rabField').hide();
        }
        
        updateKeterangan();
    });
    
    // Event ketika siswa dipilih
    $('#id_siswa').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const angkatan = selectedOption.data('angkatan');
        if(angkatan && $('#id_akun').find('option:selected').text().toLowerCase().includes('spp')) {
            populateTahunSPPBySiswa(angkatan);
        }
        updateKeterangan();
    });
    
    // Event checkbox bulan
    $('input[name="bulan_spp[]"]').change(function() {
        const semuaTercentang = $('input[name="bulan_spp[]"]:checked').length === 12;
        $('#selectAllBulan').prop('checked', semuaTercentang);
        updateKeterangan();
    });
    
    // Select all bulan
    $('#selectAllBulan').change(function() {
        const isChecked = $(this).is(':checked');
        $('input[name="bulan_spp[]"]').prop('checked', isChecked);
        updateKeterangan();
    });
    
    $('#tahun_spp').change(function() {
        updateKeterangan();
    });
    
    $('#debit, #kredit').on('input', function() {
        updateKeterangan();
    });
    
    // Untuk keterangan manual
    $('#keterangan').on('input', function() {
        const akunText = $('#id_akun option:selected').text();
        const isSpp = akunText.toLowerCase().includes('spp');
        if(!isSpp) {
            $('#keteranganPreview').html(`<i class="fas fa-edit"></i> ${$(this).val() || 'Silakan isi keterangan secara manual'}`);
        }
    });
});

function loadData() {
    showLoading();
    
    $.ajax({
        url: 'ajax/transaksi_data.php',
        type: 'GET',
        data: {
            page: currentPage,
            bulan: $('#filterBulan').val(),
            jenis: $('#filterJenis').val(),
            search: $('#filterSearch').val()
        },
        dataType: 'json',
        timeout: 30000,
        success: function(response) {
            hideLoading();
            if(response.success) {
                $('#tableContent').html(response.html);
                $('#paginationContent').html(response.pagination);
                $('#totalPemasukan').html(formatRupiah(response.total_pemasukan));
                $('#totalPengeluaran').html(formatRupiah(response.total_pengeluaran));
                $('#totalSaldo').html(formatRupiah(response.total_saldo));
            } else {
                $('#tableContent').html('<div class="alert alert-danger">Gagal memuat data: ' + (response.message || 'Unknown error') + '</div>');
                $('#paginationContent').html('');
                Swal.fire('Error', response.message || 'Gagal memuat data', 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            console.error('AJAX Error:', status, error);
            $('#tableContent').html('<div class="alert alert-danger">Gagal memuat data. Silakan refresh halaman dan coba lagi.</div>');
            $('#paginationContent').html('');
            Swal.fire('Error', 'Gagal memuat data. Silakan coba lagi.', 'error');
        }
    });
}

function changePage(page) {
    currentPage = page;
    loadData();
}

function openModalTambah() {
    $('#modalTitle').text('Tambah Transaksi');
    $('#transaksiForm')[0].reset();
    $('#id_transaksi').val('');
    $('#tanggal').val(new Date().toISOString().split('T')[0]);
    $('#debitField').show();
    $('#kreditField').hide();
    $('#siswaField').hide();
    $('#bulanSppField').hide();
    $('#tahunField').hide();
    $('#rabField').hide();
    $('#debit').val(0);
    $('#kredit').val(0);
    $('#keterangan').val('');
    $('#keterangan').prop('readonly', false);
    $('#keterangan').css('background', 'white');
    $('#keteranganPreview').html('<i class="fas fa-info-circle"></i> Keterangan akan otomatis terisi untuk transaksi SPP');
    $('#keteranganPreview').removeClass('keterangan-preview-spp');
    $('input[name="bulan_spp[]"]').prop('checked', false);
    $('#selectAllBulan').prop('checked', false);
    
    // Reset select2
    $('.siswa-select').val('').trigger('change');
    
    populateTahunSPPBySiswa(null);
    modal.show();
}

function openModalEdit(id) {
    showLoading();
    $.ajax({
        url: 'ajax/transaksi_get.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(response) {
            hideLoading();
            if(response.success) {
                const data = response.data;
                $('#modalTitle').text('Edit Transaksi');
                $('#id_transaksi').val(data.id_transaksi);
                $('#tanggal').val(data.tanggal);
                $('#id_akun').val(data.id_akun);
                
                if(parseFloat(data.debit) > 0) {
                    $('#jenis_transaksi').val('pemasukan');
                    $('#debitField').show();
                    $('#kreditField').hide();
                    $('#debit').val(data.debit);
                } else {
                    $('#jenis_transaksi').val('pengeluaran');
                    $('#debitField').hide();
                    $('#kreditField').show();
                    $('#kredit').val(data.kredit);
                }
                
                // Cek apakah ini transaksi SPP
                const akunText = $('#id_akun option:selected').text();
                const isSpp = akunText.toLowerCase().includes('spp');
                
                if(data.id_siswa && isSpp) {
                    $('#id_siswa').val(data.id_siswa).trigger('change');
                    $('#siswaField').show();
                    $('#bulanSppField').show();
                    $('#tahunField').show();
                    
                    // Parse bulan dari keterangan jika ada
                    if(data.keterangan) {
                        const bulanMatch = data.keterangan.match(/Bulan\s+([A-Za-z,\s]+?)\s+\d{4}/);
                        if(bulanMatch) {
                            const bulanText = bulanMatch[1];
                            $('input[name="bulan_spp[]"]').prop('checked', false);
                            <?php foreach($bulan_list as $index => $bulan): ?>
                            if(bulanText.includes('<?= $bulan; ?>')) {
                                $('#bulan_<?= $index; ?>').prop('checked', true);
                            }
                            <?php endforeach; ?>
                        }
                    }
                    
                    const selectedSiswa = $('#id_siswa').find('option:selected');
                    const angkatan = selectedSiswa.data('angkatan');
                    if(angkatan) {
                        populateTahunSPPBySiswa(angkatan);
                        $('#tahun_spp').val(data.tahun_spp || new Date().getFullYear());
                    }
                    $('#keterangan').val(data.keterangan || '');
                } else {
                    $('#keterangan').val(data.keterangan || '');
                    $('#keteranganPreview').html(`<i class="fas fa-edit"></i> ${data.keterangan || 'Silakan isi keterangan secara manual'}`);
                }
                
                if(data.id_rab) {
                    $('#id_rab').val(data.id_rab);
                    $('#rabField').show();
                }
                
                modal.show();
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            console.error('AJAX Error:', error);
            Swal.fire('Error', 'Gagal mengambil data', 'error');
        }
    });
}

function simpanTransaksi() {
    const jenis = $('#jenis_transaksi').val();
    
    if(!jenis) {
        Swal.fire('Peringatan', 'Pilih jenis transaksi', 'warning');
        return;
    }
    
    if(!$('#tanggal').val()) {
        Swal.fire('Peringatan', 'Tanggal wajib diisi', 'warning');
        return;
    }
    
    if(!$('#id_akun').val()) {
        Swal.fire('Peringatan', 'Akun wajib diisi', 'warning');
        return;
    }
    
    // Validasi untuk SPP
    const akunText = $('#id_akun option:selected').text();
    if(akunText.toLowerCase().includes('spp') && jenis === 'pemasukan') {
        if(!$('#id_siswa').val()) {
            Swal.fire('Peringatan', 'Pilih siswa untuk pembayaran SPP', 'warning');
            return;
        }
        if($('input[name="bulan_spp[]"]:checked').length === 0) {
            Swal.fire('Peringatan', 'Pilih minimal 1 bulan untuk pembayaran SPP', 'warning');
            return;
        }
        if(!$('#tahun_spp').val()) {
            Swal.fire('Peringatan', 'Pilih tahun SPP', 'warning');
            return;
        }
    }
    
    showLoading();
    
    // Simpan bulan terpilih ke hidden field
    const bulanTerpilih = [];
    $('input[name="bulan_spp[]"]:checked').each(function() {
        bulanTerpilih.push($(this).val());
    });
    $('#bulan_terpilih').val(JSON.stringify(bulanTerpilih));
    
    $.ajax({
        url: 'ajax/transaksi_simpan.php',
        type: 'POST',
        data: $('#transaksiForm').serialize(),
        dataType: 'json',
        timeout: 30000,
        success: function(response) {
            hideLoading();
            if(response.success) {
                Swal.fire('Sukses', response.message, 'success');
                modal.hide();
                loadData();
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            console.error('AJAX Error:', status, error);
            Swal.fire('Error', 'Gagal menyimpan data. Silakan coba lagi.', 'error');
        }
    });
}

function hapusTransaksi(id) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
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
                url: 'ajax/transaksi_hapus.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                timeout: 30000,
                success: function(response) {
                    hideLoading();
                    if(response.success) {
                        Swal.fire('Terhapus!', response.message, 'success');
                        loadData();
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    hideLoading();
                    console.error('AJAX Error:', status, error);
                    Swal.fire('Error!', 'Gagal menghapus data. Silakan coba lagi.', 'error');
                }
            });
        }
    });
}

function formatRupiah(angka) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
}

function showLoading() {
    $('#loadingOverlay').fadeIn();
}

function hideLoading() {
    $('#loadingOverlay').fadeOut();
}
</script>

</body>
</html>