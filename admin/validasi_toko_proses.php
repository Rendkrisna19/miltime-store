<?php
session_start();
require_once '../config/database.php';

// Cek Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$shop_id = $_POST['shop_id'];
$action = $_POST['action'];

try {
    if ($action == 'approve') {
        // Set status verified = 1
        $stmt = $conn->prepare("UPDATE shops SET is_verified = 1 WHERE id = ?");
        $stmt->execute([$shop_id]);
        
        // Opsional: Kirim email notifikasi ke user bahwa toko aktif (logic email bisa ditambah nanti)
        
        header("Location: validasi_toko.php?msg=Toko berhasil diverifikasi dan aktif!");
    } 
    elseif ($action == 'reject') {
        // Hapus data toko agar user bisa input ulang yang benar
        // (Atau bisa update status jadi 'rejected' jika ingin simpan history)
        
        // Hapus file gambar dulu agar tidak nyampah
        $stmtGet = $conn->prepare("SELECT image, ktp_image FROM shops WHERE id = ?");
        $stmtGet->execute([$shop_id]);
        $shop = $stmtGet->fetch();
        
        if($shop['image']) @unlink("../assets/images/shops/" . $shop['image']);
        if($shop['ktp_image']) @unlink("../assets/images/ktp/" . $shop['ktp_image']);

        // Hapus row database
        $stmt = $conn->prepare("DELETE FROM shops WHERE id = ?");
        $stmt->execute([$shop_id]);
        
        // Kembalikan role user jadi 'user' biasa agar bisa daftar ulang
        // (Opsional, tergantung flow bisnis Anda)
        
        header("Location: validasi_toko.php?msg=Pengajuan toko ditolak dan data dihapus.");
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>