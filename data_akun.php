<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$jenis_filter = isset($_GET['jenis']) ? mysqli_real_escape_string($conn, $_GET['jenis']) : '';

// Query dengan pencarian dan filter
$where = "WHERE 1=1";
if($search) {
    $where .= " AND (kode_akun LIKE '%$search%' OR nama_akun LIKE '%$search%')";
}
if($jenis_filter) {
    $where .= " AND jenis = '$jenis_filter'";
}

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM akun $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_pages = ceil($total_data / $limit);

$query = "SELECT * FROM akun $where ORDER BY FIELD(jenis, 'pemasukan', 'pengeluaran'), kode_akun LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// Hitung total untuk statistik
$debit_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM akun WHERE jenis = 'pemasukan'");
$total_debit = $debit_query ? mysqli_fetch_assoc($debit_query)['total'] : 0;

$kredit_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM akun WHERE jenis = 'pengeluaran'");
$total_kredit = $kredit_query ? mysqli_fetch_assoc($kredit_query)['total'] : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Akun | SIMKEU</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #eef2f7 0%, #dce5ec 100%); min-height: 100vh; }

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
        .menu-item:hover, .menu-item.active { background: rgba(255, 255, 255, 0.15); color: white; }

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
            font-weight: 600;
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-add:hover { background: linear-gradient(95deg, #144f6b, #0e3e55); color: white; transform: translateY(-2px); }

        .btn-edit {
            background: #ffc107;
            color: #000;
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 0.3rem 0.8rem;
            border-radius: 8px;
        }

        /* Warna untuk pemasukan - Hijau */
        .badge-pemasukan {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-pemasukan::before { content: "↑"; }

        /* Warna untuk pengeluaran - Merah */
        .badge-pengeluaran {
            background: linear-gradient(135deg, #dc3545, #e83e8c);
            color: white;
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .badge-pengeluaran::before { content: "↓"; }

        .table tbody tr.pemasukan-row { border-left: 4px solid #28a745; }
        .table tbody tr.pengeluaran-row { border-left: 4px solid #dc3545; }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        .stats-card:hover { transform: translateY(-3px); }
        .stats-number { font-size: 1.8rem; font-weight: 700; }
        .stats-label { font-size: 0.85rem; color: #7f8c9a; }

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
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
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
        <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#masterMenu">
            <i class="fas fa-database"></i><span>Master Data</span><i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse show" id="masterMenu">
            <a href="data_siswa.php" class="menu-item ms-3"><i class="fas fa-users"></i><span>Data Siswa</span></a>
            <a href="data_akun.php" class="menu-item active ms-3"><i class="fas fa-book"></i><span>Data Akun</span></a>
        </div>
        <a href="kas.php" class="menu-item"><i class="fas fa-exchange-alt"></i><span>Transaksi</span></a>
        <a href="rab.php" class="menu-item"><i class="fas fa-chart-line"></i><span>RAB</span></a>
        <a href="laporan.php" class="menu-item"><i class="fas fa-file-alt"></i><span>Laporan</span></a>
        <hr>
        <!-- Tombol Logout dengan modal konfirmasi -->
        <a href="#" class="menu-item" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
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
            <h4>Data Akun</h4>
            <p>Kelola akun keuangan dengan mudah</p>
        
        </div>
    </div>

    <div class="table-container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h5 class="mb-0">Daftar Akun</h5>
            <div class="d-flex gap-2">
                <form method="GET" class="d-flex gap-2">
                    <select name="jenis" class="form-select" style="width: 170px;" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        <option value="pemasukan" <?= $jenis_filter == 'pemasukan' ? 'selected' : ''; ?>> Pemasukan</option>
                        <option value="pengeluaran" <?= $jenis_filter == 'pengeluaran' ? 'selected' : ''; ?>> Pengeluaran</option>
                    </select>
                    <input type="text" name="search" class="form-control" style="width: 250px;" placeholder="Cari akun..." value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                    <?php if($search || $jenis_filter): ?>
                        <a href="data_akun.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </form>
                <button type="button" class="btn-add" onclick="openModalTambah()"><i class="fas fa-plus"></i> Tambah Akun</button>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between">
                        <div><div class="stats-number text-success"><?= $total_debit; ?></div><div class="stats-label">Total Akun Pemasukan</div></div>
                        <i class="fas fa-arrow-up text-success" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between">
                        <div><div class="stats-number text-danger"><?= $total_kredit; ?></div><div class="stats-label">Total Akun Pengeluaran</div></div>
                        <i class="fas fa-arrow-down text-danger" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr><th width="5%">No</th><th width="20%">Kode Akun</th><th width="40%">Nama Akun</th><th width="15%">Jenis</th><th width="20%">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    if($result && mysqli_num_rows($result) > 0):
                        while($row = mysqli_fetch_assoc($result)):
                    ?>
                    <tr class="<?= $row['jenis'] == 'pemasukan' ? 'pemasukan-row' : 'pengeluaran-row'; ?>">
                        <td><?= $no++; ?></td>
                        <td><strong><?= htmlspecialchars($row['kode_akun']); ?></strong></td>
                        <td><?= htmlspecialchars($row['nama_akun']); ?></td>
                        <td><span class="badge-<?= $row['jenis']; ?>"><?= $row['jenis'] == 'pemasukan' ? 'Pemasukan' : 'Pengeluaran'; ?></span></td>
                        <td>
                            <button class="btn-edit me-1" onclick="openModalEdit(<?= $row['id_akun']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <button class="btn-delete" onclick="hapusAkun(<?= $row['id_akun']; ?>)"><i class="fas fa-trash"></i> Hapus</button>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr><td colspan="5" class="text-center py-5">Belum ada data akun. Silakan tambah akun baru.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total_pages > 1): ?>
        <nav><ul class="pagination justify-content-center mt-4">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&jenis=<?= urlencode($jenis_filter); ?>"><?= $i; ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Akun -->
<div class="modal fade" id="akunModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle">Tambah Akun</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="akunForm">
                    <input type="hidden" name="id_akun" id="id_akun">
                    <div class="mb-3">
                        <label class="form-label">Kode Akun *</label>
                        <input type="text" name="kode_akun" id="kode_akun" class="form-control" required placeholder="Contoh: A001, B001">
                        <small class="text-muted">Kode akun harus unik</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Akun *</label>
                        <input type="text" name="nama_akun" id="nama_akun" class="form-control" required placeholder="Contoh: SPP, Gaji Guru, Dana BOS">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Akun *</label>
                        <select name="jenis" id="jenis" class="form-select" required>
                            <option value="">Pilih Jenis</option>
                            <option value="pemasukan"> Pemasukan</option>
                            <option value="pengeluaran"> Pengeluaran</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="simpanAkun()">Simpan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let modal;

$(document).ready(function() {
    modal = new bootstrap.Modal(document.getElementById('akunModal'));
});

function openModalTambah() {
    $('#modalTitle').text('Tambah Akun');
    $('#akunForm')[0].reset();
    $('#id_akun').val('');
    modal.show();
}

function openModalEdit(id) {
    showLoading();
    $.ajax({
        url: 'ajax/akun_get.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                $('#modalTitle').text('Edit Akun');
                $('#id_akun').val(response.data.id_akun);
                $('#kode_akun').val(response.data.kode_akun);
                $('#nama_akun').val(response.data.nama_akun);
                $('#jenis').val(response.data.jenis);
                modal.show();
            } else {
                Swal.fire('Error', response.message, 'error');
            }
            hideLoading();
        },
        error: function() {
            Swal.fire('Error', 'Gagal mengambil data', 'error');
            hideLoading();
        }
    });
}

function simpanAkun() {
    if(!$('#kode_akun').val()) {
        Swal.fire('Peringatan', 'Kode akun wajib diisi', 'warning');
        $('#kode_akun').focus();
        return;
    }
    if(!$('#nama_akun').val()) {
        Swal.fire('Peringatan', 'Nama akun wajib diisi', 'warning');
        $('#nama_akun').focus();
        return;
    }
    if(!$('#jenis').val()) {
        Swal.fire('Peringatan', 'Jenis akun wajib diisi', 'warning');
        $('#jenis').focus();
        return;
    }
    
    showLoading();
    $.ajax({
        url: 'ajax/akun_simpan.php',
        type: 'POST',
        data: $('#akunForm').serialize(),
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
                setTimeout(() => location.reload(), 1500);
            } else {
                Swal.fire('Error', response.message, 'error');
            }
        },
        error: function(xhr) {
            hideLoading();
            console.log(xhr.responseText);
            Swal.fire('Error', 'Gagal menyimpan data: ' + xhr.responseText, 'error');
        }
    });
}

function hapusAkun(id) {
    let namaAkun = '';
    $.ajax({
        url: 'ajax/akun_get.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        async: false,
        success: function(response) {
            if(response.success) {
                namaAkun = response.data.nama_akun;
            }
        }
    });
    
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        html: `Data akun <strong>${namaAkun}</strong> akan dihapus secara permanen!`,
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
                url: 'ajax/akun_hapus.php',
                type: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    hideLoading();
                    if(response.success) {
                        Swal.fire('Terhapus!', response.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function() {
                    hideLoading();
                    Swal.fire('Error!', 'Gagal menghapus data', 'error');
                }
            });
        }
    });
}

function showLoading() { $('#loadingOverlay').fadeIn(); }
function hideLoading() { $('#loadingOverlay').fadeOut(); }

// Keyboard shortcut Ctrl+N untuk tambah data
$(document).keydown(function(e) {
    if(e.ctrlKey && e.keyCode === 78) {
        e.preventDefault();
        openModalTambah();
    }
});
</script>
</body>
</html>