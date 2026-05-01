<?php
session_start();

// jika sudah login → ke dashboard
if(isset($_SESSION['login'])){
    header("Location: dashboard.php");
    exit;
}

// jika belum login → ke login
header("Location: auth/login.php");
exit;
?>