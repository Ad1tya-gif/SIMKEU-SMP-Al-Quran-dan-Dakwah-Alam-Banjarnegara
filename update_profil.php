<?php
session_start();
include 'config/auth.php';
include 'config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) && !isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['id_user'];

// Ambil data user dari database
$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$user_id'");
$data_user = mysqli_fetch_assoc($query_user);

if (!$data_user) {
    header("Location: logout.php");
    exit();
}

$success = '';
$error = '';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $no_telepon = mysqli_real_escape_string($conn, trim($_POST['no_telepon']));
    $alamat = mysqli_real_escape_string($conn, trim($_POST['alamat']));
    
    // Validasi
    if (empty($nama) || empty($username)) {
        $error = "Nama dan username tidak boleh kosong!";
    } else {
        // Cek username duplikat
        $check_query = "SELECT id_user FROM users WHERE username = '$username' AND id_user != '$user_id'";
        $check_result = mysqli_query($conn, $check_query);
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username sudah digunakan oleh user lain!";
        } else {
            // Update data
            $update_query = "UPDATE users SET 
                             nama = '$nama', 
                             username = '$username',
                             email = '$email',
                             no_telepon = '$no_telepon',
                             alamat = '$alamat'
                             WHERE id_user = '$user_id'";
            
            if (mysqli_query($conn, $update_query)) {
                // Update session
                $_SESSION['nama'] = $nama;
                $_SESSION['username'] = $username;
                $success = "Profil berhasil diperbarui!";
                // Refresh data
                $query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$user_id'");
                $data_user = mysqli_fetch_assoc($query_user);
            } else {
                $error = "Gagal memperbarui profil: " . mysqli_error($conn);
            }
        }
    }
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
    <title>Update Profil | SIMKEU</title>
    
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

        /* Profile Card */
        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            margin: 0 auto 1.5rem;
        }

        .profile-avatar .avatar-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
        }

        .form-label {
            font-weight: 500;
            color: #1f3b4c;
        }

        .btn-update {
            background: linear-gradient(135deg, #2c7da0, #1e5a7a);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }

        .btn-update:hover {
            background: linear-gradient(135deg, #1e5a7a, #0f3b4c);
        }

        .alert {
            border-radius: 12px;
        }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <i class="fas fa-chart-line"></i>
        </div>
        <h4>SIMKEU</h4>
        <p>SMP Al-Qur'an & Dakwah Alam Banjarnegara</p>
    </div>
    <div class="sidebar-menu">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        <a href="dashboard.php" class="menu-item">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>

        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#masterMenu">
            <i class="fas fa-database"></i>
            <span>Master Data</span>
            <i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse" id="masterMenu">
            <a href="data_siswa.php" class="menu-item">
                <i class="fas fa-users"></i>
                <span>Data Siswa</span>
            </a>
            <a href="data_akun.php" class="menu-item">
                <i class="fas fa-book"></i>
                <span>Data Akun</span>
            </a>
        </div>

        <a href="kas.php" class="menu-item">
            <i class="fas fa-exchange-alt"></i>
            <span>Transaksi</span>
        </a>
        <a href="rab.php" class="menu-item">
            <i class="fas fa-chart-line"></i>
            <span>RAB</span>
        </a>
        <a href="laporan.php" class="menu-item">
            <i class="fas fa-file-alt"></i>
            <span>Laporan</span>
        </a>
        
        <div class="menu-item" data-bs-toggle="collapse" data-bs-target="#accountMenu">
            <i class="fas fa-user-cog"></i>
            <span>Pengaturan Akun</span>
            <i class="fas fa-chevron-down ms-auto"></i>
        </div>
        <div class="collapse show" id="accountMenu">
            <a href="update_profil.php" class="menu-item active">
                <i class="fas fa-user-edit"></i>
                <span>Update Profil</span>
            </a>
            <a href="ganti_password.php" class="menu-item">
                <i class="fas fa-key"></i>
                <span>Ganti Password</span>
            </a>
        </div>
        
        <hr>
        
        <a href="auth/logout.php" class="menu-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<div class="main-content">
    <div class="top-navbar">
        <div class="page-title">
            <h4><i class="fas fa-user-edit"></i> Update Profil</h4>
            <p>Perbarui informasi akun Anda</p>
        </div>
        <div class="user-info">
            <div class="user-avatar">
                <span><?= strtoupper(substr($data_user['nama'] ?? $data_user['username'], 0, 1)); ?></span>
            </div>
        </div>
    </div>

    <div class="profile-card">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i> <?= $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?= $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="row">
                <div class="col-md-12 text-center mb-4">
                    <div class="profile-avatar">
                        <div class="avatar-placeholder">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($data_user['nama'] ?? ''); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($data_user['username']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($data_user['email'] ?? ''); ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">No. Telepon</label>
                    <input type="tel" class="form-control" name="no_telepon" value="<?= htmlspecialchars($data_user['no_telepon'] ?? ''); ?>">
                </div>
                
                <div class="col-12 mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="3"><?= htmlspecialchars($data_user['alamat'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <div class="text-end">
                <button type="submit" class="btn btn-update text-white">
                    <i class="fas fa-save me-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>