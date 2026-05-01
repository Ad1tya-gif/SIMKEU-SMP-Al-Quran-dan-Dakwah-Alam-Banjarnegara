<?php
session_start();
include '../config/koneksi.php';

// Cek koneksi database
if (!$conn) {
    header("Location: login.php?error=database");
    exit;
}

// Cek apakah form sudah disubmit
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// Ambil dan bersihkan input
$username = mysqli_real_escape_string($conn, trim($_POST['username']));
$password = md5(trim($_POST['password'])); // sementara pakai MD5

// Validasi input kosong
if (empty($username) || empty($password)) {
    header("Location: login.php?error=empty_fields");
    exit;
}

// Gunakan session untuk tracking percobaan login (tanpa tabel tambahan)
$ip_address = $_SERVER['REMOTE_ADDR'];
$session_key = 'login_attempts_' . $ip_address;
$attempts_data = isset($_SESSION[$session_key]) ? $_SESSION[$session_key] : ['count' => 0, 'first_attempt' => time()];

// Reset percobaan jika sudah lewat 15 menit
if (time() - $attempts_data['first_attempt'] > 900) { // 900 detik = 15 menit
    $attempts_data = ['count' => 0, 'first_attempt' => time()];
}

// Cek apakah sudah mencapai batas percobaan
if ($attempts_data['count'] >= 5) {
    $remaining_time = 900 - (time() - $attempts_data['first_attempt']);
    $minutes_left = ceil($remaining_time / 60);
    
    $_SESSION[$session_key] = $attempts_data;
    header("Location: login.php?error=too_many_attempts&wait=" . $minutes_left);
    exit;
}

// Query dengan prepared statement untuk mencegah SQL injection
$query = "SELECT * FROM users WHERE username = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

// Cek username dan password
if ($data && $data['password'] == $password) {
    // Login berhasil - reset percobaan
    $_SESSION[$session_key] = ['count' => 0, 'first_attempt' => time()];
    
    // Cek status akun (jika ada kolom status)
    if (isset($data['status']) && $data['status'] == 0) {
        header("Location: login.php?error=inactive");
        exit;
    }
    
    // Login berhasil
    $_SESSION['login'] = true;
    $_SESSION['id_user'] = $data['id_user'];
    $_SESSION['nama'] = $data['nama'];
    $_SESSION['username'] = $data['username'];
    if (isset($data['level'])) {
        $_SESSION['level'] = $data['level'];
    }
    if (isset($data['foto'])) {
        $_SESSION['foto'] = $data['foto'];
    }
    
    // Regenerasi session ID untuk keamanan
    session_regenerate_id(true);
    
    // Log aktivitas login sukses - SESUAIKAN DENGAN STRUKTUR TABEL
    // Cek apakah tabel log_aktivitas ada
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'log_aktivitas'");
    if (mysqli_num_rows($check_table) > 0) {
        // Cek struktur kolom di tabel log_aktivitas
        $columns = [];
        $col_result = mysqli_query($conn, "SHOW COLUMNS FROM log_aktivitas");
        while ($col = mysqli_fetch_assoc($col_result)) {
            $columns[] = $col['Field'];
        }
        
        $aktivitas = "Login ke sistem dari IP: $ip_address";
        
        // Sesuaikan query berdasarkan kolom yang ada
        if (in_array('created_at', $columns)) {
            // Jika ada kolom created_at
            $insert_log = "INSERT INTO log_aktivitas (id_user, aktivitas, created_at) VALUES (?, ?, NOW())";
            $log_stmt = mysqli_prepare($conn, $insert_log);
            mysqli_stmt_bind_param($log_stmt, "is", $data['id_user'], $aktivitas);
            mysqli_stmt_execute($log_stmt);
        } elseif (in_array('tanggal', $columns)) {
            // Jika ada kolom tanggal
            $insert_log = "INSERT INTO log_aktivitas (id_user, aktivitas, tanggal) VALUES (?, ?, NOW())";
            $log_stmt = mysqli_prepare($conn, $insert_log);
            mysqli_stmt_bind_param($log_stmt, "is", $data['id_user'], $aktivitas);
            mysqli_stmt_execute($log_stmt);
        } elseif (in_array('waktu', $columns)) {
            // Jika ada kolom waktu
            $insert_log = "INSERT INTO log_aktivitas (id_user, aktivitas, waktu) VALUES (?, ?, NOW())";
            $log_stmt = mysqli_prepare($conn, $insert_log);
            mysqli_stmt_bind_param($log_stmt, "is", $data['id_user'], $aktivitas);
            mysqli_stmt_execute($log_stmt);
        } else {
            // Jika tidak ada kolom waktu, insert tanpa kolom waktu
            $insert_log = "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES (?, ?)";
            $log_stmt = mysqli_prepare($conn, $insert_log);
            mysqli_stmt_bind_param($log_stmt, "is", $data['id_user'], $aktivitas);
            mysqli_stmt_execute($log_stmt);
        }
    }
    
    // Set cookie untuk remember me jika dicentang
    if (isset($_POST['remember']) && $_POST['remember'] == 'on') {
        $cookie_expire = time() + (30 * 24 * 3600); // 30 hari
        setcookie('remember_username', $username, $cookie_expire, "/");
        
        // Buat token remember me (lebih aman) - opsional
        $remember_token = bin2hex(random_bytes(32));
        setcookie('remember_token', $remember_token, $cookie_expire, "/");
        
        // Simpan token di database jika kolom remember_token ada
        $check_column = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'remember_token'");
        if (mysqli_num_rows($check_column) > 0) {
            $token_query = "UPDATE users SET remember_token = ? WHERE id_user = ?";
            $token_stmt = mysqli_prepare($conn, $token_query);
            mysqli_stmt_bind_param($token_stmt, "si", $remember_token, $data['id_user']);
            mysqli_stmt_execute($token_stmt);
        }
    } else {
        // Hapus cookie jika tidak dicentang
        setcookie('remember_username', '', time() - 3600, "/");
        setcookie('remember_token', '', time() - 3600, "/");
    }
    
    // Redirect ke dashboard
    header("Location: ../dashboard.php");
    exit;
    
} else {
    // Login gagal - tambah hitungan percobaan
    $attempts_data['count']++;
    $_SESSION[$session_key] = $attempts_data;
    
    // Tentukan jenis error
    $error_type = 'invalid';
    $remaining_attempts = 5 - $attempts_data['count'];
    
    // Log percobaan login gagal ke file (opsional)
    $log_message = date('Y-m-d H:i:s') . " - Gagal login - Username: $username - IP: $ip_address - Sisa percobaan: $remaining_attempts\n";
    file_put_contents('login_logs.txt', $log_message, FILE_APPEND);
    
    // Jika sudah mencapai batas percobaan
    if ($attempts_data['count'] >= 5) {
        $error_type = 'too_many_attempts';
        
        // Log percobaan berlebihan
        $log_message = date('Y-m-d H:i:s') . " - PERINGATAN: Terlalu banyak percobaan login dari IP: $ip_address - Username: $username\n";
        file_put_contents('login_logs.txt', $log_message, FILE_APPEND);
    }
    
    // Redirect kembali ke login dengan pesan error sesuai
    header("Location: login.php?error=$error_type");
    exit;
}

// Tutup koneksi
mysqli_close($conn);
?>