<?php
session_start();

// Logika Pengarahan (Routing) Sederhana
if (isset($_SESSION['role'])) {
    // Jika sudah login, arahkan sesuai hak akses
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/index.php");
    } elseif ($_SESSION['role'] == 'staff') {
        header("Location: staff/index.php");
    } else {
        // Role 'user' masuk ke toko
        header("Location: users/index.php");
    }
} else {
    // Jika belum login (Tamu), default ke toko
    header("Location: users/index.php");
}
exit;
?>