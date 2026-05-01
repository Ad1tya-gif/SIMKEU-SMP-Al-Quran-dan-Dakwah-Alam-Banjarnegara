<?php
include 'config/auth.php';
include 'config/koneksi.php';

$id_rab = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data RAB
$query_rab = "SELECT r.*, a.nama_akun, a.kode_akun, a.jenis 
              FROM rab r
              LEFT JOIN akun a ON r.id_akun = a.id_akun 
              WHERE r.id_rab = '$id_rab'";
$result_rab = mysqli_query($conn, $query_rab);
$rab = mysqli_fetch_assoc($result_rab);

if(!$rab) {
    header("Location: rab.php");
    exit();
}

// Ambil data akun untuk dropdown
$akun = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");

// Proses update
if(isset($_POST['submit'])) {
    $tahun = (int)$_POST['tahun'];
    $id_akun = !empty($_POST['id_akun']) ? (int)$_POST['id_akun'] : 'NULL';
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $total_anggaran = str_replace('.', '', $_POST['total_anggaran']);
    $total_anggaran = (int)$total_anggaran;
    
    $query = "UPDATE rab SET 
              tahun = '$tahun',
              id_akun = $id_akun,
              status = '$status',
              total_anggaran = '$total_anggaran'
              WHERE id_rab = '$id_rab'";
    
    if(mysqli_query($conn, $query)) {
        $_SESSION['success'] = "RAB berhasil diupdate";
        header("Location: rab.php");
        exit();
    } else {
        $error = "Gagal mengupdate RAB: " . mysqli_error($conn);
    }
}

// Fungsi untuk aman menggunakan htmlspecialchars
function safe($value, $default = '') {
    if ($value === null) {
        return $default;
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit RAB | SIMKEU</title>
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
            cursor: pointer;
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
        .page-title h4 { font-size: 1.3rem; font-weight: 600; color: #1f3b4c; margin: 0; }
        .page-title p { font-size: 0.8rem; color: #7f8c9a; margin: 0; }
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
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
        .btn-submit {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            background: linear-gradient(95deg, #134b67, #0e3a4f);
            color: white;
            transform: translateY(-2px);
        }
        .info-badge {
            background: #e8f4f8;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            color: #1a4a66;
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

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
            <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
        </a>
        
        <!-- Menu Master Data - TIDAK OTOMATIS TERBUKA (collapse tanpa show) -->
        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#masterMenu">
            <i class="fas fa-database"></i><span>Master Data</span><i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse" id="masterMenu">
            <a href="data_siswa.php" class="menu-item <?= ($current_page == 'data_siswa.php') ? 'active' : ''; ?>">
                <i class="fas fa-users"></i><span>Data Siswa</span>
            </a>
            <a href="data_akun.php" class="menu-item <?= ($current_page == 'data_akun.php') ? 'active' : ''; ?>">
                <i class="fas fa-book"></i><span>Data Akun</span>
            </a>
        </div>

        <a href="kas.php" class="menu-item <?= ($current_page == 'kas.php') ? 'active' : ''; ?>">
            <i class="fas fa-exchange-alt"></i><span>Transaksi</span>
        </a>
        <a href="rab.php" class="menu-item <?= ($current_page == 'rab.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i><span>RAB</span>
        </a>
        <a href="laporan.php" class="menu-item <?= ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i><span>Laporan</span>
        </a>
        
        <hr>
        
        <!-- Tombol Logout dengan modal konfirmasi -->
        <a href="#" class="menu-item" data-bs-toggle="modal" data-bs-target="#logoutModal">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</div>

<div class="main-content">
    <div class="top-navbar">
        <div class="page-title">
            <h4>Edit Rencana Anggaran (RAB)</h4>
            <p>Ubah data rencana anggaran yang sudah ada</p>
        </div>
       
    </div>

    <div class="form-container">
        <a href="rab.php" class="btn btn-outline-secondary mb-3">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?= safe($error); ?></div>
        <?php endif; ?>

        <div class="info-badge">
            <i class="fas fa-info-circle"></i> 
            <strong>Informasi:</strong> Data RAB untuk akun <strong><?= safe($rab['nama_akun'] ?? '-'); ?></strong> 
            (Kode: <?= safe($rab['kode_akun'] ?? '-'); ?>) - Jenis: 
            <span class="badge <?= ($rab['jenis'] ?? '') == 'pemasukan' ? 'bg-success' : 'bg-danger'; ?>">
                <?= ucfirst(safe($rab['jenis'] ?? '-')); ?>
            </span>
        </div>

        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tahun Anggaran *</label>
                    <select name="tahun" class="form-select" required>
                        <?php 
                        $tahun_sekarang = date('Y');
                        for($i = $tahun_sekarang - 2; $i <= $tahun_sekarang + 5; $i++): 
                        ?>
                            <option value="<?= $i; ?>" <?= ($rab['tahun'] ?? '') == $i ? 'selected' : ''; ?>><?= $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="aktif" <?= ($rab['status'] ?? '') == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="draf" <?= ($rab['status'] ?? '') == 'draf' ? 'selected' : ''; ?>>Draf</option>
                        <option value="selesai" <?= ($rab['status'] ?? '') == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">Akun</label>
                    <select name="id_akun" class="form-select">
                        <option value="">Pilih Akun (Opsional)</option>
                        <?php while($row = mysqli_fetch_assoc($akun)): ?>
                            <option value="<?= $row['id_akun']; ?>" <?= ($rab['id_akun'] ?? '') == $row['id_akun'] ? 'selected' : ''; ?>>
                                <?= safe($row['kode_akun'] ?? ''); ?> - <?= safe($row['nama_akun'] ?? ''); ?> (<?= ucfirst(safe($row['jenis'] ?? '')); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <small class="text-muted">Akun yang terkait dengan kegiatan ini</small>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">Total Anggaran (Rp) *</label>
                    <input type="text" name="total_anggaran" id="total_anggaran" class="form-control" 
                           value="<?= number_format($rab['total_anggaran'] ?? 0, 0, ',', '.'); ?>" 
                           onkeyup="formatRupiah(this)" required>
                    <small class="text-muted">Masukkan total anggaran untuk 1 tahun penuh</small>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button type="submit" name="submit" class="btn-submit btn">
                    <i class="fas fa-save"></i> Update RAB
                </button>
                <a href="rab.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function formatRupiah(element) {
    let value = element.value.replace(/[^,\d]/g, '').toString();
    let split = value.split(',');
    let sisa = split[0].length % 3;
    let rupiah = split[0].substr(0, sisa);
    let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
    
    if(ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    
    rupiah = split[1] !== undefined ? rupiah + ',' + split[1] : rupiah;
    element.value = rupiah;
}
</script>
</body>
</html>