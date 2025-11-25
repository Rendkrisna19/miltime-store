<?php
session_start();

// 1. Kosongkan semua variabel session
$_SESSION = [];

// 2. Hapus session cookie (Best Practice Keamanan)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Hancurkan session di server
session_destroy();

// 4. Mulai session baru sebentar hanya untuk mengirim pesan notifikasi
session_start();
$_SESSION['success'] = "Anda berhasil logout sistem.";

// 5. Redirect ke halaman Login
header("Location: login.php");
exit;
?>