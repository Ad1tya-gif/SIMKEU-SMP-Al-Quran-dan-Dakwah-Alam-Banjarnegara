<?php
include 'config/auth.php';
include 'config/koneksi.php';


// Update kelas otomatis berdasarkan angkatan
$tahun_ajaran = date('Y');
mysqli_query($conn, "UPDATE siswa SET kelas_saat_ini = 
    CASE 
        WHEN YEAR(CURDATE()) - angkatan = 0 THEN '7'
        WHEN YEAR(CURDATE()) - angkatan = 1 THEN '8'
        WHEN YEAR(CURDATE()) - angkatan = 2 THEN '9'
        WHEN YEAR(CURDATE()) - angkatan >= 3 THEN 'Lulus'
        ELSE kelas_saat_ini
    END WHERE status_aktif = 'aktif'");

// Filter
$tahun_filter = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$bulan_filter = isset($_GET['bulan']) ? mysqli_real_escape_string($conn, $_GET['bulan']) : '';
$kelas_filter = isset($_GET['kelas']) ? mysqli_real_escape_string($conn, $_GET['kelas']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Query untuk mendapatkan data siswa dengan status pembayaran SPP
$where = "WHERE s.status_aktif = 'aktif'";
if($kelas_filter) {
    $where .= " AND s.kelas_saat_ini = '$kelas_filter'";
}

// Hitung total data
$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa s $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

// Query utama
$query = "SELECT s.*, 
          p.id_pembayaran, p.status as status_spp, p.tanggal_bayar, p.nominal
          FROM siswa s 
          LEFT JOIN pembayaran_spp p ON s.id_siswa = p.id_siswa 
          AND p.bulan = '$bulan_filter' AND p.tahun = $tahun_filter
          $where 
          ORDER BY s.kelas_saat_ini, s.nama_siswa 
          LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// Ambil daftar kelas untuk filter
$kelas_list = mysqli_query($conn, "SELECT DISTINCT kelas_saat_ini FROM siswa WHERE status_aktif = 'aktif' AND kelas_saat_ini IS NOT NULL ORDER BY kelas_saat_ini");

// Hitung rekap per bulan
$rekap_query = "SELECT 
    COUNT(CASE WHEN p.status = 'lunas' THEN 1 END) as lunas,
    COUNT(CASE WHEN p.status = 'belum' THEN 1 END) as belum,
    COUNT(CASE WHEN p.status IS NULL THEN 1 END) as belum_bayar,
    SUM(CASE WHEN p.status = 'lunas' THEN p.nominal ELSE 0 END) as total_lunas
    FROM siswa s 
    LEFT JOIN pembayaran_spp p ON s.id_siswa = p.id_siswa 
    AND p.bulan = '$bulan_filter' AND p.tahun = $tahun_filter
    WHERE s.status_aktif = 'aktif'";
$rekap_result = mysqli_query($conn, $rekap_query);
$rekap = mysqli_fetch_assoc($rekap_result);

// Ambil daftar bulan
$bulan_list = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen SPP | SIMKEU - SMP Al-Quran & Dakwah Alam Banjarnegara</title>
    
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
            color: rgba(255,255,255,0.85);
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
            border-radius: 12px;
        }
        .menu-item i { width: 24px; }
        .menu-item span { font-size: 0.9rem; font-weight: 500; }
        .menu-item:hover, .menu-item.active { background: rgba(255,255,255,0.15); color: white; }
        .has-submenu { cursor: pointer; }
        .has-submenu i.fa-chevron-down { transition: transform 0.3s ease; margin-left: auto; }
        .has-submenu.active i.fa-chevron-down { transform: rotate(180deg); }
        .submenu {
            margin-left: 0.5rem;
            margin-bottom: 0.5rem;
            animation: slideDown 0.3s ease;
        }
        .submenu-item {
            padding: 0.6rem 1rem;
            margin: 0.2rem 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 10px;
            font-size: 0.85rem;
        }
        .submenu-item i { width: 20px; }
        .submenu-item:hover { background: rgba(255,255,255,0.1); color: white; padding-left: 1.5rem; }
        .submenu-item.active { background: rgba(255,255,255,0.15); color: white; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .sidebar-divider { margin: 1rem; border-color: rgba(255,255,255,0.1); }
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
        .page-title h4 { font-size: 1.3rem; font-weight: 600; color: #1f3b4c; }
        .page-title p { font-size: 0.8rem; color: #7f8c9a; }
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
        .filter-card {
            background: white;
            border-radius: 20px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .btn-primary {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(95deg, #144f6b, #0e3e55);
        }
        .btn-success {
            background: #28a745;
            border: none;
        }
        .btn-warning {
            background: #ffc107;
            border: none;
            color: #000;
        }
        .badge-lunas {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .badge-belum {
            background: #dc3545;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
        }
        .stat-label {
            color: #7f8c9a;
            font-size: 0.85rem;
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
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-landmark"></i>
        </div>
        <h4>SIMKEU</h4>
        <p>SMP Al-Quran & Dakwah Alam<br>Banjarnegara</p>
    </div>
    
    <div class="sidebar-menu">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        ?>
        <a href="dashboard.php" class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>

        <div class="menu-item has-submenu <?= (in_array($current_page, ['data_siswa.php', 'data_akun.php', 'spp.php'])) ? 'active' : ''; ?>" onclick="toggleSubmenu(this)">
            <i class="fas fa-database"></i>
            <span>Master Data</span>
            <i class="fas fa-chevron-down ms-auto" style="font-size: 0.8rem;"></i>
        </div>
        <div class="submenu" style="display: <?= (in_array($current_page, ['data_siswa.php', 'data_akun.php', 'spp.php'])) ? 'block' : 'none'; ?>; padding-left: 3rem;">
            <a href="data_siswa.php" class="submenu-item <?= ($current_page == 'data_siswa.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i>
                <span>Data Siswa</span>
            </a>
            <a href="data_akun.php" class="submenu-item <?= ($current_page == 'data_akun.php') ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                <span>Data Akun</span>
            </a>
            <a href="spp.php" class="submenu-item <?= ($current_page == 'spp.php') ? 'active' : ''; ?>">
                <i class="fas fa-money-bill"></i>
                <span>Manajemen SPP</span>
            </a>
        </div>

        <a href="kas.php" class="menu-item <?= ($current_page == 'kas.php') ? 'active' : ''; ?>">
            <i class="fas fa-book"></i>
            <span>Transaksi</span>
        </a>
        <a href="rab.php" class="menu-item <?= ($current_page == 'rab.php') ? 'active' : ''; ?>">
            <i class="fas fa-file-invoice"></i>
            <span>RAB</span>
        </a>
        <a href="monitoring_anggaran.php" class="menu-item <?= ($current_page == 'monitoring_anggaran.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Monitoring Anggaran</span>
        </a>
        <a href="laporan.php" class="menu-item <?= ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <i class="fas fa-print"></i>
            <span>Laporan</span>
        </a>
    </div>

    <hr class="sidebar-divider">

    <div class="sidebar-menu">
        <a href="auth/logout.php" class="menu-item" style="color: #ff6b6b;">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-custom"></div>
</div>

<div class="main-content">
    <div class="top-navbar">
        <div class="page-title">
            <h4>Manajemen SPP</h4>
            <p>Kelola pembayaran SPP siswa per bulan</p>
        </div>
        <div class="user-info">
            <div class="user-name"><?= $_SESSION['nama']; ?></div>
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama'], 0, 2)); ?>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-card">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Tahun Ajaran</label>
                <select name="tahun" class="form-select">
                    <?php
                    $tahun_ini = date('Y');
                    for($t = $tahun_ini; $t >= $tahun_ini - 5; $t--):
                    ?>
                    <option value="<?= $t; ?>" <?= ($tahun_filter == $t) ? 'selected' : ''; ?>><?= $t; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Bulan</label>
                <select name="bulan" class="form-select">
                    <option value="">Semua Bulan</option>
                    <?php foreach($bulan_list as $bln): ?>
                    <option value="<?= $bln; ?>" <?= ($bulan_filter == $bln) ? 'selected' : ''; ?>><?= $bln; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kelas</label>
                <select name="kelas" class="form-select">
                    <option value="">Semua Kelas</option>
                    <?php while($kelas = mysqli_fetch_assoc($kelas_list)): ?>
                    <option value="<?= $kelas['kelas_saat_ini']; ?>" <?= ($kelas_filter == $kelas['kelas_saat_ini']) ? 'selected' : ''; ?>>
                        Kelas <?= $kelas['kelas_saat_ini']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-success"><?= $rekap['lunas'] ?? 0; ?></div>
                <div class="stat-label">Siswa Lunas</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-danger"><?= ($rekap['belum'] ?? 0) + ($rekap['belum_bayar'] ?? 0); ?></div>
                <div class="stat-label">Siswa Belum Bayar</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number text-primary">Rp <?= number_format($rekap['total_lunas'] ?? 0, 0, ',', '.'); ?></div>
                <div class="stat-label">Total Pemasukan</div>
            </div>
        </div>
    </div>

    <!-- Tabel Data SPP -->
    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">
                Daftar Pembayaran SPP
                <?php if($bulan_filter): ?>
                - Bulan <?= $bulan_filter; ?> <?= $tahun_filter; ?>
                <?php endif; ?>
            </h5>
            <button type="button" class="btn-add" onclick="bayarBulk()">
                <i class="fas fa-check-double"></i> Bayar Massal
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="50">
                            <input type="checkbox" id="selectAll" onchange="selectAllCheckbox()">
                        </th>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Angkatan</th>
                        <th>Status</th>
                        <th>Tanggal Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    if(mysqli_num_rows($result) > 0):
                    while($row = mysqli_fetch_assoc($result)): 
                        $status = $row['status_spp'] ?? 'belum';
                        $status_badge = $status == 'lunas' ? 'badge-lunas' : 'badge-belum';
                        $status_text = $status == 'lunas' ? 'Lunas' : 'Belum Bayar';
                    ?>
                    <tr>
                        <td>
                            <?php if($status != 'lunas'): ?>
                            <input type="checkbox" class="siswa-checkbox" data-id="<?= $row['id_siswa']; ?>" data-nama="<?= htmlspecialchars($row['nama_siswa']); ?>">
                            <?php endif; ?>
                        </td>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($row['nis']); ?></td>
                        <td><?= htmlspecialchars($row['nama_siswa']); ?></td>
                        <td><?= htmlspecialchars($row['kelas_saat_ini'] ?? '-'); ?></td>
                        <td><?= $row['angkatan']; ?></td>
                        <td>
                            <span class="<?= $status_badge; ?>"><?= $status_text; ?></span>
                        </td>
                        <td><?= $row['tanggal_bayar'] ?? '-'; ?></td>
                        <td>
                            <?php if($status != 'lunas' && $bulan_filter): ?>
                            <button class="btn btn-sm btn-success" onclick="bayarPerSiswa(<?= $row['id_siswa']; ?>, '<?= htmlspecialchars($row['nama_siswa']); ?>')">
                                <i class="fas fa-check"></i> Bayar
                            </button>
                            <?php else: ?>
                            <button class="btn btn-sm btn-secondary" disabled>
                                <i class="fas fa-check-circle"></i> Lunas
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                    endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data siswa</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center mt-4">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?= $i; ?>&tahun=<?= $tahun_filter; ?>&bulan=<?= urlencode($bulan_filter); ?>&kelas=<?= $kelas_filter; ?>"><?= $i; ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Bayar SPP -->
<div class="modal fade modal-custom" id="bayarModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Pembayaran SPP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="bayarContent"></div>
                <form id="bayarForm">
                    <input type="hidden" name="id_siswa" id="bayar_id_siswa">
                    <input type="hidden" name="bulan" id="bayar_bulan" value="<?= $bulan_filter; ?>">
                    <input type="hidden" name="tahun" id="bayar_tahun" value="<?= $tahun_filter; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Nominal Pembayaran</label>
                        <input type="number" name="nominal" id="bayar_nominal" class="form-control" value="150000" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select name="metode" id="bayar_metode" class="form-select" required>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="bayar_keterangan" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="prosesBayar()">Proses Pembayaran</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function toggleSubmenu(element) {
    element.classList.toggle('active');
    const submenu = element.nextElementSibling;
    if (submenu && submenu.classList.contains('submenu')) {
        if (submenu.style.display === 'none' || submenu.style.display === '') {
            submenu.style.display = 'block';
        } else {
            submenu.style.display = 'none';
        }
    }
}

let bayarModal = null;

$(document).ready(function() {
    bayarModal = new bootstrap.Modal(document.getElementById('bayarModal'));
});

function selectAllCheckbox() {
    const isChecked = $('#selectAll').is(':checked');
    $('.siswa-checkbox').prop('checked', isChecked);
}

function bayarPerSiswa(id, nama) {
    $('#bayar_id_siswa').val(id);
    $('#bayarContent').html(`
        <div class="alert alert-info">
            <strong>${nama}</strong><br>
            Bulan: ${$('#bayar_bulan').val()} ${$('#bayar_tahun').val()}
        </div>
    `);
    bayarModal.show();
}

function bayarBulk() {
    const selectedIds = [];
    $('.siswa-checkbox:checked').each(function() {
        selectedIds.push($(this).data('id'));
    });
    
    if(selectedIds.length === 0) {
        Swal.fire('Peringatan', 'Pilih minimal satu siswa', 'warning');
        return;
    }
    
    $('#bayar_id_siswa').val(selectedIds.join(','));
    $('#bayarContent').html(`
        <div class="alert alert-info">
            <strong>Bayar Massal</strong><br>
            Jumlah siswa: ${selectedIds.length} orang<br>
            Bulan: ${$('#bayar_bulan').val()} ${$('#bayar_tahun').val()}
        </div>
    `);
    bayarModal.show();
}

function prosesBayar() {
    const idSiswa = $('#bayar_id_siswa').val();
    const bulan = $('#bayar_bulan').val();
    const tahun = $('#bayar_tahun').val();
    const nominal = $('#bayar_nominal').val();
    const metode = $('#bayar_metode').val();
    const keterangan = $('#bayar_keterangan').val();
    
    if(!bulan) {
        Swal.fire('Peringatan', 'Pilih bulan terlebih dahulu', 'warning');
        return;
    }
    
    showLoading();
    
    $.ajax({
        url: 'ajax/spp_bayar.php',
        type: 'POST',
        data: {
            id_siswa: idSiswa,
            bulan: bulan,
            tahun: tahun,
            nominal: nominal,
            metode: metode,
            keterangan: keterangan
        },
        dataType: 'json',
        success: function(response) {
            hideLoading();
            if(response.success) {
                Swal.fire('Berhasil!', response.message, 'success');
                bayarModal.hide();
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                Swal.fire('Gagal!', response.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            console.error('Error:', error);
            Swal.fire('Error!', 'Terjadi kesalahan pada server', 'error');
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

<style>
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
.btn-add:hover {
    background: linear-gradient(95deg, #144f6b, #0e3e55);
    color: white;
}
</style>

</body>
</html>