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

// Ambil data user untuk ditampilkan
$query_user = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$user_id'");
$data_user = mysqli_fetch_assoc($query_user);

if (!$data_user) {
    header("Location: logout.php");
    exit();
}

$error = '';
$success = '';

// Proses ganti password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "Semua field harus diisi!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Password baru tidak cocok!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password baru minimal 6 karakter!";
    } else {
        // Ambil password dari database
        $stored_password = $data_user['password'];
        
        // Cek password (support MD5 lama dan password_hash baru)
        $password_valid = false;
        
        if (md5($current_password) === $stored_password) {
            $password_valid = true;
        } elseif (password_verify($current_password, $stored_password)) {
            $password_valid = true;
        }
        
        if (!$password_valid) {
            $error = "Password saat ini salah!";
        } else {
            // Update password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = '$hashed_password' WHERE id_user = '$user_id'";
            
            if (mysqli_query($conn, $update_query)) {
                $success = "Password berhasil diubah! Silakan login kembali.";
                // Logout user setelah ganti password
                session_destroy();
                header("refresh:3; url=login.php");
            } else {
                $error = "Gagal mengubah password: " . mysqli_error($conn);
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
    <title>Ganti Password | SIMKEU</title>
    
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

        /* Password Card */
        .password-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            max-width: 600px;
            margin: 0 auto;
        }

        .password-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #dc3545, #c82333);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
        }

        .password-icon i {
            font-size: 2.5rem;
            color: white;
        }

        .form-label {
            font-weight: 500;
            color: #1f3b4c;
        }

        .btn-change {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
        }

        .btn-change:hover {
            background: linear-gradient(135deg, #c82333, #a71d2a);
        }

        .password-requirements {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .password-requirements small {
            display: block;
            margin-bottom: 0.25rem;
        }

        .password-requirements i {
            width: 20px;
            color: #28a745;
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
            <a href="update_profil.php" class="menu-item">
                <i class="fas fa-user-edit"></i>
                <span>Update Profil</span>
            </a>
            <a href="ganti_password.php" class="menu-item active">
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
            <h4><i class="fas fa-key"></i> Ganti Password</h4>
            <p>Perbarui password akun Anda untuk keamanan</p>
        </div>
        <div class="user-info">
            <div class="user-avatar">
                <span><?= strtoupper(substr($data_user['nama'] ?? $data_user['username'], 0, 1)); ?></span>
            </div>
        </div>
    </div>

    <div class="password-card">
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

        <div class="password-icon">
            <i class="fas fa-lock"></i>
        </div>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Password Saat Ini</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" name="current_password" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="password" class="form-control" name="new_password" id="new_password" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Konfirmasi Password Baru</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-check-double"></i></span>
                    <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                </div>
            </div>
            
            <div class="password-requirements">
                <small><i class="fas fa-check-circle"></i> Minimal 6 karakter</small>
                <small><i class="fas fa-check-circle"></i> Gunakan kombinasi huruf dan angka</small>
                <small><i class="fas fa-exclamation-triangle text-warning"></i> Jangan gunakan password yang sama dengan akun lain</small>
            </div>
            
            <div class="text-end mt-4">
                <button type="submit" class="btn btn-change text-white">
                    <i class="fas fa-sync-alt me-2"></i> Ganti Password
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Validasi realtime untuk konfirmasi password
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePassword() {
        if (newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity("Password tidak cocok!");
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    newPassword.onchange = validatePassword;
    confirmPassword.onkeyup = validatePassword;
</script>
</body>
</html>