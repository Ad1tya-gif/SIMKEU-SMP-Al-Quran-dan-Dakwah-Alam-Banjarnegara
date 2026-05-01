<?php
session_start();
include '../config/koneksi.php';

if(isset($_SESSION['login'])){
    header("Location: ../dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>SIMKEU | Login - SMP Al-Quran dan Dakwah Alam Banjarnegara</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f2b3d 0%, #1b4f6e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
        }

        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.05"><path fill="white" d="M20,20 L30,20 L25,28 Z M70,70 L80,70 L75,78 Z M45,10 L50,0 L55,10 L50,20 Z M90,45 L100,50 L90,55 L80,50 Z M10,45 L20,50 L10,55 L0,50 Z"/><circle cx="85" cy="20" r="3"/><circle cx="15" cy="85" r="4"/></svg>');
            background-repeat: repeat;
            pointer-events: none;
        }

        .login-container {
            width: 100%;
            max-width: 460px;
            z-index: 2;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 32px;
            box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.35), 0 4px 12px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: #ffffff;
            padding: 2rem 2rem 0.5rem 2rem;
            text-align: center;
            border-bottom: 1px solid #eef2f6;
        }

        .logo-area {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-area img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 16px;
        }

        .card-header-custom h2 {
            font-size: 1.7rem;
            font-weight: 700;
            color: #0a2e42;
            letter-spacing: -0.3px;
            margin-bottom: 0.25rem;
        }

        .subtitle {
            color: #5c6f87;
            font-size: 0.85rem;
            font-weight: 500;
            margin-top: 0.25rem;
        }

        .school-name {
            font-size: 0.8rem;
            background: #eef2ff;
            display: inline-block;
            padding: 0.2rem 1rem;
            border-radius: 40px;
            color: #1e5a7a;
            font-weight: 500;
            margin-top: 0.6rem;
        }

        .login-body {
            padding: 2rem 2rem 1.8rem 2rem;
        }

        .input-group-custom {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .input-group-custom label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #1f3b4c;
            margin-bottom: 0.5rem;
            letter-spacing: -0.2px;
        }

        .input-icon {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon i:first-child {
            position: absolute;
            left: 16px;
            color: #8e9eae;
            font-size: 1.1rem;
            pointer-events: none;
            z-index: 1;
        }

        .input-icon input {
            width: 100%;
            padding: 0.9rem 3rem 0.9rem 2.8rem;
            font-size: 0.95rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 20px;
            font-family: 'Inter', sans-serif;
            font-weight: 500;
            background: #ffffff;
            transition: all 0.2s;
            color: #1a2c3e;
        }

        .input-icon input:focus {
            outline: none;
            border-color: #2c7da0;
            box-shadow: 0 0 0 3px rgba(44, 125, 160, 0.15);
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            background: transparent;
            border: none;
            cursor: pointer;
            color: #7f8c9a;
            font-size: 1.2rem;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
            z-index: 2;
            width: 32px;
            height: 32px;
        }

        .password-toggle:hover {
            color: #2c7da0;
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1rem 0 1.8rem 0;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #2c3e50;
            cursor: pointer;
        }

        .checkbox-label input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #2c7da0;
        }

        .forgot-link {
            font-size: 0.85rem;
            font-weight: 600;
            color: #2c7da0;
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: #175d7a;
            text-decoration: underline;
        }

        .login-btn {
            background: linear-gradient(95deg, #1e5a7a, #134b67);
            border: none;
            width: 100%;
            padding: 0.9rem;
            border-radius: 28px;
            font-weight: 700;
            font-size: 1rem;
            color: white;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.25s;
            box-shadow: 0 8px 16px -8px rgba(0, 0, 0, 0.2);
        }

        .login-btn i {
            font-size: 1rem;
            transition: transform 0.2s;
        }

        .login-btn:hover {
            background: linear-gradient(95deg, #144f6b, #0e3e55);
            transform: translateY(-2px);
            box-shadow: 0 12px 22px -10px rgba(0, 0, 0, 0.25);
        }

        .login-btn:active {
            transform: translateY(1px);
        }

        /* Styling untuk notifikasi */
        .alert-message {
            background: #fee2e2;
            color: #b91c1c;
            padding: 0.8rem 1rem;
            border-radius: 18px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
            border-left: 4px solid #b91c1c;
            animation: slideIn 0.3s ease-out;
            position: relative;
            overflow: hidden;
        }

        /* Animasi progress bar untuk timer */
        .alert-message::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: rgba(185, 28, 28, 0.3);
            animation: progressBar 3s linear forwards;
        }

        @keyframes progressBar {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-10px);
            }
        }

        .alert-hide {
            animation: slideOut 0.3s ease-out forwards;
        }

        .alert-message i {
            font-size: 1rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left-color: #059669;
        }

        .alert-success::before {
            background: rgba(5, 150, 105, 0.3);
        }

        .alert-warning {
            background: #fffbeb;
            color: #92400e;
            border-left-color: #f59e0b;
        }

        .alert-warning::before {
            background: rgba(245, 158, 11, 0.3);
        }

        .alert-info {
            background: #e0f2fe;
            color: #075985;
            border-left-color: #0ea5e9;
        }

        .alert-info::before {
            background: rgba(14, 165, 233, 0.3);
        }

        .footer-note {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.7rem;
            color: #8e9eae;
            font-weight: 500;
        }

        @media (max-width: 480px) {
            .login-body {
                padding: 1.5rem;
            }
            .card-header-custom {
                padding: 1.5rem 1.5rem 0.25rem 1.5rem;
            }
            .card-header-custom h2 {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <div class="card-header-custom">
            <div class="logo-area">
                <img src="logo.png" alt="Logo SIMKEU" onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22%3E%3Crect width=%22100%22 height=%22100%22 fill=%22%231e5a7a%22/%3E%3Ctext x=%2250%22 y=%2267%22 font-size=%2260%22 text-anchor=%22middle%22 fill=%22white%22%3E📊%3C/text%3E%3C/svg%3E';">
            </div>
            <div class="subtitle">Sistem Informasi Manajemen Keuangan</div>
            <div class="school-name">
                <i class=""></i> SMP Al-Quran & Dakwah Alam Banjarnegara
            </div>
        </div>

        <div class="login-body">
            <div id="notification-container">
                <?php 
                // Menampilkan berbagai macam pesan error
                if(isset($_GET['error'])):
                    $error_type = $_GET['error'];
                    
                    if($error_type == 'invalid'): ?>
                        <div class="alert-message notification" data-duration="3000">
                            <i class="fas fa-exclamation-triangle"></i> 
                            <strong>Login Gagal!</strong> Username atau password yang Anda masukkan salah.
                        </div>
                    
                    <?php elseif($error_type == 'inactive'): ?>
                        <div class="alert-message alert-warning notification" data-duration="3000">
                            <i class="fas fa-user-lock"></i> 
                            <strong>Akun Tidak Aktif!</strong> Silakan hubungi administrator.
                        </div>
                    
                    <?php elseif($error_type == 'too_many_attempts'): 
                        $wait_time = isset($_GET['wait']) ? $_GET['wait'] : 15;
                        ?>
                        <div class="alert-message alert-warning notification" data-duration="5000">
                            <i class="fas fa-hourglass-half"></i> 
                            <strong>Terlalu Banyak Percobaan!</strong> 
                            Silakan coba lagi setelah <?php echo $wait_time; ?> menit.
                        </div>
                    
                    <?php elseif($error_type == 'empty_fields'): ?>
                        <div class="alert-message notification" data-duration="3000">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Form Tidak Lengkap!</strong> Username dan password harus diisi.
                        </div>
                    
                    <?php elseif($error_type == 'database'): ?>
                        <div class="alert-message notification" data-duration="4000">
                            <i class="fas fa-database"></i> 
                            <strong>Gangguan Sistem!</strong> Tidak dapat terhubung ke database.
                        </div>
                    
                    <?php elseif($error_type == 'session'): ?>
                        <div class="alert-message alert-info notification" data-duration="3000">
                            <i class="fas fa-clock"></i> 
                            <strong>Sesi Berakhir!</strong> Silakan login kembali.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if(isset($_GET['reset']) && $_GET['reset'] == 'success'): ?>
                    <div class="alert-message alert-success notification" data-duration="3000">
                        <i class="fas fa-check-circle"></i> 
                        <strong>Berhasil!</strong> Password berhasil direset. Silakan login.
                    </div>
                <?php endif; ?>
            </div>

            <form action="proses_login.php" method="POST" id="loginForm">
                <div class="input-group-custom">
                    <label for="username"><i class="fas fa-user-circle"></i> Username / Email</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" placeholder="Masukkan username" 
                               value="<?php echo isset($_COOKIE['remember_username']) ? htmlspecialchars($_COOKIE['remember_username']) : ''; ?>"
                               required autocomplete="username">
                    </div>
                </div>

                <div class="input-group-custom">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <div class="input-icon">
                        <i class="fas fa-key"></i>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" 
                               required autocomplete="current-password">
                        <button type="button" class="password-toggle" id="togglePasswordBtn">
                            <i class="fas fa-eye-slash" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="options-row">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" id="rememberCheckbox" 
                               <?php echo (isset($_COOKIE['remember_username']) && $_COOKIE['remember_username'] != '') ? 'checked' : ''; ?>>
                        <span>Ingat saya</span>
                    </label>
                    <a href="lupa_password.php" class="forgot-link">
                        <i class="fas fa-question-circle"></i> Lupa password?
                    </a>
                </div>

                <button type="submit" class="login-btn">
                    <i class="fas fa-arrow-right-to-bracket"></i> Masuk ke Dashboard
                </button>
            </form>
            <div class="footer-note">
                <i class="fas fa-shield-alt"></i> Sistem Keuangan Terintegrasi & Aman
            </div>
        </div>
    </div>
</div>

<script>
    // Fungsi untuk menghilangkan notifikasi setelah durasi tertentu
    function autoHideNotifications() {
        const notifications = document.querySelectorAll('.notification');
        
        notifications.forEach(notification => {
            // Ambil durasi dari attribute data-duration, default 3000ms (3 detik)
            const duration = parseInt(notification.getAttribute('data-duration')) || 3000;
            
            // Set timer untuk menghilangkan notifikasi
            setTimeout(() => {
                notification.classList.add('alert-hide');
                // Hapus element setelah animasi selesai
                setTimeout(() => {
                    if (notification && notification.remove) {
                        notification.remove();
                    }
                }, 300); // 300ms adalah durasi animasi slideOut
            }, duration);
        });
    }

    // SHOW/HIDE PASSWORD
    (function() {
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (toggleBtn && passwordInput && eyeIcon) {
            toggleBtn.addEventListener('click', function() {
                const currentType = passwordInput.getAttribute('type');
                
                if (currentType === 'password') {
                    passwordInput.setAttribute('type', 'text');
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                } else {
                    passwordInput.setAttribute('type', 'password');
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                }
            });
        }
    })();

    // Validasi form kosong dengan notifikasi yang juga otomatis hilang
    const form = document.getElementById('loginForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();
            
            if (username === '' || password === '') {
                e.preventDefault();
                
                // Buat notifikasi error
                const container = document.getElementById('notification-container');
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert-message notification';
                alertDiv.setAttribute('data-duration', '3000');
                alertDiv.innerHTML = '<i class="fas fa-info-circle"></i> <strong>Perhatian!</strong> Username dan password harus diisi.';
                
                // Hapus notifikasi lama jika ada
                const existingAlerts = container.querySelectorAll('.notification');
                existingAlerts.forEach(alert => {
                    alert.classList.add('alert-hide');
                    setTimeout(() => {
                        if (alert && alert.remove) {
                            alert.remove();
                        }
                    }, 300);
                });
                
                // Tambah notifikasi baru
                container.appendChild(alertDiv);
                
                // Auto hide notifikasi baru
                setTimeout(() => {
                    if (alertDiv) {
                        alertDiv.classList.add('alert-hide');
                        setTimeout(() => {
                            if (alertDiv && alertDiv.remove) {
                                alertDiv.remove();
                            }
                        }, 300);
                    }
                }, 3000);
                
                // Animasi shake pada card
                const loginCard = document.querySelector('.login-card');
                loginCard.classList.add('shake');
                setTimeout(() => loginCard.classList.remove('shake'), 500);
                
                return false;
            }
            return true;
        });
    }
    
    // Jalankan auto hide untuk notifikasi yang sudah ada
    document.addEventListener('DOMContentLoaded', function() {
        autoHideNotifications();
        
        // Hapus parameter error dari URL setelah 3 detik (opsional)
        setTimeout(() => {
            const url = new URL(window.location.href);
            if (url.searchParams.has('error') || url.searchParams.has('reset')) {
                url.searchParams.delete('error');
                url.searchParams.delete('reset');
                url.searchParams.delete('wait');
                window.history.replaceState({}, document.title, url.pathname);
            }
        }, 3000);
    });
</script>

</body>
</html>