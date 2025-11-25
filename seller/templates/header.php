<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 1. Cek Login & Role Seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Seller';

// 2. Ambil Data Toko (Hanya jika belum diambil oleh file induk seperti index.php)
// Ini mencegah query double ke database
if (!isset($shop)) {
    $stmt = $conn->prepare("SELECT * FROM shops WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $shop = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Jika ternyata data toko tidak ditemukan (Case langka: Role seller tapi data toko dihapus)
if (!$shop) {
    // Kembalikan ke halaman buka toko atau logout
    header("Location: ../users/buka_toko.php");
    exit;
}

// Set Default Values untuk Tampilan
$is_verified = ($shop['is_verified'] == 1);
$shop_name = $shop['name'] ?? 'Toko Saya';
$shop_logo = $shop['image'] ?? null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Center - <?= htmlspecialchars($shop_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        /* Style untuk menu yang terkunci (Pending Verification) */
        .menu-locked { opacity: 0.5; cursor: not-allowed; pointer-events: none; }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #888; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #555; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">
    <div class="flex h-screen overflow-hidden">