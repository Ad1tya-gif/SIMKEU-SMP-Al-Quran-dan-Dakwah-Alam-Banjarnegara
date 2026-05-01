<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$angkatan_filter = isset($_GET['angkatan']) ? (int)$_GET['angkatan'] : '';
$status_filter = isset($_GET['status_aktif']) ? mysqli_real_escape_string($conn, $_GET['status_aktif']) : '';

// Query dengan ALIAS kelas (tampilan pakai kelas_alias tapi database tetap kelas_saat_ini)
$where = "WHERE 1=1";
if($search) {
    $where .= " AND (nis LIKE '%$search%' OR nama_siswa LIKE '%$search%' OR kelas_saat_ini LIKE '%$search%')";
}
if($angkatan_filter) {
    $where .= " AND angkatan = $angkatan_filter";
}
if($status_filter) {
    $where .= " AND status_aktif = '$status_filter'";
}

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Menggunakan CASE untuk menampilkan alias kelas tanpa mengubah database
$query = "SELECT *, 
    CASE 
        WHEN kelas_saat_ini = '7' THEN 'Kelas 7'
        WHEN kelas_saat_ini = '8' THEN 'Kelas 8'
        WHEN kelas_saat_ini = '9' THEN 'Kelas 9'
        ELSE kelas_saat_ini
    END as kelas_alias 
    FROM siswa $where ORDER BY angkatan DESC, nama_siswa LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// Ambil daftar angkatan untuk filter
$angkatan_list = mysqli_query($conn, "SELECT DISTINCT angkatan FROM siswa ORDER BY angkatan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa | SIMKEU - SMP Al-Quran & Dakwah Alam Banjarnegara</title>
    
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
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-logo {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.15);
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
        .sidebar-header h4 { font-size: 1.3rem; font-weight: 700; margin-bottom: 0.25rem; }
        .sidebar-header p { font-size: 0.7rem; opacity: 0.8; margin-bottom: 0; }
        .sidebar-menu { padding: 0 1rem; }
        .menu-item {
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.85);
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            border-radius: 12px;
        }
        .menu-item i { width: 24px; }
        .menu-item span { font-size: 0.9rem; font-weight: 500; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.15); color: white; }
        
        /* Style untuk submenu agar menjorok seperti data akun */
        .sidebar-menu .collapse .menu-item {
            padding-left: 3rem !important;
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
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .page-title h4 { font-size: 1.3rem; font-weight: 600; color: #1f3b4c; margin-bottom: 0.25rem; }
        .page-title p { font-size: 0.8rem; color: #7f8c9a; margin-bottom: 0; }
        .user-info { display: flex; align-items: center; gap: 15px; }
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
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .btn-add {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-add:hover { background: linear-gradient(95deg, #144f6b, #0e3e55); color: white; }
        .btn-edit { background: #ffc107; color: #000; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; cursor: pointer; }
        .btn-delete { background: #dc3545; color: white; border: none; padding: 0.3rem 0.8rem; border-radius: 8px; cursor: pointer; }
        .badge-aktif { background: #28a745; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
        .badge-lulus { background: #6c757d; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
        .badge-pindah { background: #fd7e14; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
        .badge-keluar { background: #dc3545; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; }
        .modal-custom .modal-content { border-radius: 20px; border: none; }
        .modal-custom .modal-header {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border-radius: 20px 20px 0 0;
        }
        .modal-custom .modal-header .btn-close { filter: brightness(0) invert(1); }
        .form-label { font-weight: 600; font-size: 0.85rem; color: #1f3b4c; margin-bottom: 0.5rem; }
        .form-control, .form-select {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 0.6rem 1rem;
        }
        .form-control:read-only {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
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
        .filter-group { display: flex; gap: 10px; flex-wrap: wrap; }
        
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
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
        }
        .table th { background-color: #f8fafc; font-weight: 600; color: #1f3b4c; }
        .pagination .page-link { border-radius: 8px; margin: 0 2px; color: #1e5a7a; }
        .pagination .active .page-link { background-color: #1e5a7a; border-color: #1e5a7a; }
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

        <!-- Menu Master Data dengan submenu menjorok -->
        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#masterMenu">
            <i class="fas fa-database"></i>
            <span>Master Data</span>
            <i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse show" id="masterMenu">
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
            <h4>Data Siswa</h4>
            <p>Kelola data siswa sekolah</p>
       
        </div>
    </div>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h5 class="mb-0">Daftar Siswa</h5>
            <div class="filter-group">
                <form method="GET" class="d-flex gap-2 flex-wrap" id="filterForm">
                    <input type="text" name="search" class="form-control" style="width: 200px;" placeholder="Cari siswa..." value="<?= htmlspecialchars($search); ?>">
                    <select name="angkatan" class="form-select" style="width: 120px;">
                        <option value="">Semua Angkatan</option>
                        <?php 
                        if($angkatan_list && mysqli_num_rows($angkatan_list) > 0) {
                            mysqli_data_seek($angkatan_list, 0);
                            while($angk = mysqli_fetch_assoc($angkatan_list)): 
                        ?>
                        <option value="<?= $angk['angkatan']; ?>" <?= ($angkatan_filter == $angk['angkatan']) ? 'selected' : ''; ?>>
                            <?= $angk['angkatan']; ?>
                        </option>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </select>
                    <select name="status_aktif" class="form-select" style="width: 120px;">
                        <option value="">Semua Status</option>
                        <option value="aktif" <?= ($status_filter == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="lulus" <?= ($status_filter == 'lulus') ? 'selected' : ''; ?>>Lulus</option>
                        <option value="pindah" <?= ($status_filter == 'pindah') ? 'selected' : ''; ?>>Pindah</option>
                        <option value="keluar" <?= ($status_filter == 'keluar') ? 'selected' : ''; ?>>Keluar</option>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if($search || $angkatan_filter || $status_filter): ?>
                        <a href="data_siswa.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
                <button type="button" class="btn-add" onclick="openModalTambah()">
                    <i class="fas fa-plus"></i> Tambah Siswa
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Angkatan</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>No. Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    if($result && mysqli_num_rows($result) > 0):
                    while($row = mysqli_fetch_assoc($result)): 
                        // Tentukan badge status
                        $status_badge_class = '';
                        $status_text = ucfirst($row['status_aktif']);
                        switch($row['status_aktif']) {
                            case 'aktif':
                                $status_badge_class = 'badge-aktif';
                                break;
                            case 'lulus':
                                $status_badge_class = 'badge-lulus';
                                break;
                            case 'pindah':
                                $status_badge_class = 'badge-pindah';
                                break;
                            case 'keluar':
                                $status_badge_class = 'badge-keluar';
                                break;
                            default:
                                $status_badge_class = 'badge-lulus';
                        }
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($row['nis']); ?></td>
                        <td><?= htmlspecialchars($row['nama_siswa']); ?></td>
                        <td><?= $row['angkatan']; ?></td>
                        <td><?= htmlspecialchars($row['kelas_alias'] ?? '-'); ?></td>
                        <td>
                            <span class="<?= $status_badge_class; ?>">
                                <?= $status_text; ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($row['no_telepon'] ?? '-'); ?></td>
                        <td>
                            <button class="btn-edit me-1" onclick="openModalEdit(<?= $row['id_siswa']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-delete" onclick="hapusSiswa(<?= $row['id_siswa']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php 
                    endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">Belum ada data siswa. Silakan tambah siswa baru.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center mt-4">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?= $page-1; ?>&search=<?= urlencode($search); ?>&angkatan=<?= $angkatan_filter; ?>&status_aktif=<?= $status_filter; ?>">«</a>
                </li>
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for($i = $start_page; $i <= $end_page; $i++): 
                ?>
                <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&angkatan=<?= $angkatan_filter; ?>&status_aktif=<?= $status_filter; ?>"><?= $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?= $page+1; ?>&search=<?= urlencode($search); ?>&angkatan=<?= $angkatan_filter; ?>&status_aktif=<?= $status_filter; ?>">»</a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Siswa -->
<div class="modal fade modal-custom" id="siswaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="siswaForm">
                    <input type="hidden" name="id_siswa" id="id_siswa">
                    
                    <div class="mb-3">
                        <label class="form-label">NIS *</label>
                        <input type="text" name="nis" id="nis" class="form-control" required>
                        <small class="text-muted">Nomor Induk Siswa</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Siswa *</label>
                        <input type="text" name="nama_siswa" id="nama_siswa" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tahun Masuk (Angkatan) *</label>
                        <input type="number" name="angkatan" id="angkatan" class="form-control" value="<?= date('Y'); ?>" required min="2000" max="<?= date('Y'); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Kelas *</label>
                        <select name="kelas_saat_ini" id="kelas_saat_ini" class="form-select" required>
                            <option value="">Pilih Kelas</option>
                            <option value="7">Kelas 7</option>
                            <option value="8">Kelas 8</option>
                            <option value="9">Kelas 9</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status_aktif" id="status_aktif" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="lulus">Lulus</option>
                            <option value="pindah">Pindah</option>
                            <option value="keluar">Keluar</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telepon" id="no_telepon" class="form-control" placeholder="Contoh: 081234567890">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="simpanSiswa()">Simpan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let modal = null;

$(document).ready(function() {
    modal = new bootstrap.Modal(document.getElementById('siswaModal'));
});

function openModalTambah() {
    $('#modalTitle').text('Tambah Siswa');
    $('#siswaForm')[0].reset();
    $('#angkatan').val(new Date().getFullYear());
    $('#id_siswa').val('');
    // Pastikan NIS bisa diedit saat tambah
    $('#nis').prop('readonly', false);
    $('#nis').css('background-color', 'white');
    modal.show();
}

function openModalEdit(id) {
    showLoading();
    $.ajax({
        url: 'ajax/siswa_get.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(response) {
            hideLoading();
            if(response.success) {
                const data = response.data;
                $('#modalTitle').text('Edit Siswa');
                $('#id_siswa').val(data.id_siswa);
                $('#nis').val(data.nis);
                $('#nama_siswa').val(data.nama_siswa);
                $('#angkatan').val(data.angkatan);
                $('#kelas_saat_ini').val(data.kelas_saat_ini || '');
                $('#status_aktif').val(data.status_aktif || 'aktif');
                $('#no_telepon').val(data.no_telepon || '');
                
                // BUAT NIS READONLY SAAT EDIT
                $('#nis').prop('readonly', true);
                $('#nis').css('background-color', '#e9ecef');
                
                modal.show();
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            console.error('AJAX Error:', error);
            Swal.fire('Error', 'Gagal mengambil data. Pastikan file ajax/siswa_get.php tersedia.', 'error');
        }
    });
}

function simpanSiswa() {
    if(!$('#nis').val()) {
        Swal.fire('Peringatan', 'NIS wajib diisi', 'warning');
        return;
    }
    
    if(!$('#nama_siswa').val()) {
        Swal.fire('Peringatan', 'Nama siswa wajib diisi', 'warning');
        return;
    }
    
    if(!$('#angkatan').val()) {
        Swal.fire('Peringatan', 'Tahun masuk wajib diisi', 'warning');
        return;
    }
    
    if(!$('#kelas_saat_ini').val()) {
        Swal.fire('Peringatan', 'Kelas wajib dipilih', 'warning');
        return;
    }
    
    showLoading();
    
    $.ajax({
        url: 'ajax/siswa_simpan.php',
        type: 'POST',
        data: $('#siswaForm').serialize(),
        dataType: 'json',
        success: function(response) {
            hideLoading();
            if(response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Sukses!',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                modal.hide();
                setTimeout(() => {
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
                text: 'Terjadi kesalahan pada server. Silakan coba lagi.'
            });
        }
    });
}

function hapusSiswa(id) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data siswa yang dihapus tidak dapat dikembalikan!",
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
                url: 'ajax/siswa_hapus.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    hideLoading();
                    if(response.success) {
                        Swal.fire('Terhapus!', response.message, 'success');
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    hideLoading();
                    console.error('AJAX Error:', error);
                    Swal.fire('Error!', 'Gagal menghapus data. Pastikan file ajax/siswa_hapus.php tersedia.', 'error');
                }
            });
        }
    });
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