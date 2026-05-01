<?php
session_start();
session_destroy();

// Hapus cookie remember me jika ada
setcookie('remember_username', '', time() - 3600, "/");
setcookie('remember_password', '', time() - 3600, "/");

header("Location: login.php");
exit;
?>