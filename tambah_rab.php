<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Set default tahun ajaran ke 2025/2026
$tahun_ajaran_default = 2025;
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : $tahun_ajaran_default;

// Ambil semua akun
$query_akun = mysqli_query($conn, "SELECT * FROM akun ORDER BY kode_akun ASC");
$list_akun = [];
while($akun = mysqli_fetch_assoc($query_akun)) {
    $list_akun[] = $akun;
}

// Ambil RAB yang sudah ada untuk tahun tersebut
$query_rab_existing = mysqli_query($conn, "SELECT id_akun, total_anggaran, nama_kegiatan FROM rab WHERE tahun = $tahun");
$existing_rab = [];
while($row = mysqli_fetch_assoc($query_rab_existing)) {
    $existing_rab[$row['id_akun']] = [
        'total_anggaran' => $row['total_anggaran'],
        'nama_kegiatan' => $row['nama_kegiatan']
    ];
}

// Fungsi untuk aman menggunakan htmlspecialchars
function safe($value, $default = '') {
    if ($value === null) {
        return $default;
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Fungsi untuk format tahun ajaran
function format_tahun_ajaran($tahun) {
    return $tahun . '/' . ($tahun + 1);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah RAB | SIMKEU - TA <?= format_tahun_ajaran($tahun); ?></title>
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
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .btn-submit {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 12px;
        }
        .table-rab th {
            background: #1a4a66;
            color: white;
            padding: 12px;
            text-align: center;
        }
        .table-rab td {
            vertical-align: middle;
            padding: 10px;
        }
        .total-anggaran {
            background: #e9ecef;
            font-weight: bold;
            font-size: 1.1rem;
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
        input.anggaran-input {
            font-weight: 500;
        }
        .perkiraan-input {
            background-color: #f8f9fa;
            font-weight: 500;
        }
        .perkiraan-input:read-only {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        .ta-badge {
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 10px;
            vertical-align: middle;
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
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
            <h4>Input Rencana Anggaran (RAB) <span class="ta-badge">TA <?= format_tahun_ajaran($tahun); ?></span></h4>
            <p>Masukkan anggaran per akun untuk Tahun Ajaran <?= format_tahun_ajaran($tahun); ?></p>
        </div>
        
    </div>

    <div class="form-container">
        <form id="formTambahRAB" method="POST" action="proses_rab_batch.php">
            <div class="row mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
                    <select name="tahun" id="tahun" class="form-select" required onchange="changeTahun()">
                        <?php 
                        // Range tahun ajaran dari 2023/2024 sampai 2027/2028
                        for($i = 2023; $i <= 2027; $i++): ?>
                            <option value="<?= $i; ?>" <?= $i == $tahun ? 'selected' : ''; ?>>
                                <?= $i . '/' . ($i + 1); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success" onclick="isiSemua()">
                            <i class="fas fa-fill-drip"></i> Isi Semua (0)
                        </button>
                        <button type="button" class="btn btn-info" onclick="copyFromLastYear()">
                            <i class="fas fa-copy"></i> Copy dari Tahun Lalu (<?= ($tahun - 1) . '/' . $tahun; ?>)
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered table-rab">
                    <thead>
                        <tr>
                            <th width="15%">Kode</th>
                            <th width="55%">Perkiraan</th>
                            <th width="30%">Anggaran (Rp) / TA <?= format_tahun_ajaran($tahun); ?></th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        <?php foreach($list_akun as $index => $akun): 
                            $existing = isset($existing_rab[$akun['id_akun']]);
                            $existing_value = $existing ? $existing_rab[$akun['id_akun']]['total_anggaran'] : '';
                            $row_id = "row_{$akun['id_akun']}";
                            $perkiraan_value = $akun['nama_akun'];
                        ?>
                        <tr id="<?= $row_id; ?>" data-id-akun="<?= $akun['id_akun']; ?>">
                            <td class="text-center align-middle">
                                <strong><?= safe($akun['kode_akun']); ?></strong>
                                <input type="hidden" name="id_akun[]" value="<?= $akun['id_akun']; ?>">
                                <input type="hidden" name="kode_akun[]" value="<?= safe($akun['kode_akun']); ?>">
                            </td>
                            <td>
                                <input type="text" name="perkiraan[]" class="form-control perkiraan-input" 
                                       value="<?= safe($perkiraan_value); ?>" readonly>
                            </td>
                            <td>
                                <input type="text" name="total_anggaran[]" class="form-control anggaran-input text-end" 
                                       placeholder="0" value="<?= $existing ? number_format($existing_value, 0, ',', '.') : ''; ?>" 
                                       onkeyup="formatRupiah(this); hitungTotal()">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-anggaran">
                            <td colspan="2" class="text-end fw-bold">TOTAL ANGGARAN TA <span id="tahun_total"></span> / <span id="tahun_total_next"></span></td>
                            <td class="text-end fw-bold" id="total_keseluruhan">Rp 0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn-submit btn">
                    <i class="fas fa-save"></i> Simpan RAB TA <?= format_tahun_ajaran($tahun); ?>
                </button>
                <a href="rab.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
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

function hitungTotal() {
    let total = 0;
    $('.anggaran-input').each(function() {
        let value = $(this).val().replace(/\./g, '');
        let angka = parseInt(value) || 0;
        total += angka;
    });
    $('#total_keseluruhan').html('Rp ' + formatAngka(total));
    let tahunSekarang = $('#tahun').val();
    $('#tahun_total').text(tahunSekarang);
    $('#tahun_total_next').text(parseInt(tahunSekarang) + 1);
}

function formatAngka(angka) {
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function isiSemua() {
    $('.anggaran-input').each(function() {
        $(this).val('0');
    });
    hitungTotal();
}

function changeTahun() {
    let tahun = $('#tahun').val();
    window.location.href = 'tambah_rab.php?tahun=' + tahun;
}

function copyFromLastYear() {
    let tahunSekarang = $('#tahun').val();
    let tahunLalu = parseInt(tahunSekarang) - 1;
    
    $('#loadingOverlay').fadeIn();
    
    $.ajax({
        url: 'get_rab_last_year.php',
        type: 'GET',
        data: { tahun: tahunLalu },
        dataType: 'json',
        success: function(response) {
            if(response.success) {
                $('tbody tr').each(function() {
                    let row = $(this);
                    let idAkun = row.data('id-akun');
                    if(response.data[idAkun]) {
                        row.find('.anggaran-input').val(formatAngka(response.data[idAkun].total_anggaran));
                    } else {
                        row.find('.anggaran-input').val('0');
                    }
                });
                hitungTotal();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Data anggaran berhasil disalin dari Tahun Ajaran ' + tahunLalu + '/' + (tahunLalu + 1),
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: response.message
                });
            }
            $('#loadingOverlay').fadeOut();
        },
        error: function() {
            $('#loadingOverlay').fadeOut();
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Gagal mengambil data tahun lalu'
            });
        }
    });
}

$('#formTambahRAB').on('submit', function(e) {
    e.preventDefault();
    
    let isValid = false;
    $('.anggaran-input').each(function() {
        let value = $(this).val().replace(/\./g, '');
        if(value !== '' && parseInt(value) > 0) {
            isValid = true;
        }
    });
    
    if(!isValid) {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian!',
            text: 'Minimal satu akun harus diisi anggarannya'
        });
        return;
    }
    
    $('#loadingOverlay').fadeIn();
    
    let formData = new FormData(this);
    
    $.ajax({
        url: 'proses_rab_batch.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            $('#loadingOverlay').fadeOut();
            if(response.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: response.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = 'rab.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: response.message
                });
            }
        },
        error: function() {
            $('#loadingOverlay').fadeOut();
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'Terjadi kesalahan pada server'
            });
        }
    });
});

$(document).ready(function() {
    hitungTotal();
    let tahunAwal = $('#tahun').val();
    $('#tahun_total').text(tahunAwal);
    $('#tahun_total_next').text(parseInt(tahunAwal) + 1);
});
</script>
</body>
</html>