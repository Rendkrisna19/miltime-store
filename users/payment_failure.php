<?php
session_start();
$invoiceNumber = $_GET['inv'] ?? 'tidak diketahui';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Gagal - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style> .text-coklat { color: #6b462a; } .bg-coklat { background-color: #6b462a; } </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-10 rounded-2xl shadow-xl text-center max-w-lg">
        <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-800 mb-4">Pembayaran Dibatalkan</h1>
        <p class="text-gray-600 mb-8">Pembayaran untuk invoice <strong class="text-coklat"><?= htmlspecialchars($invoiceNumber) ?></strong> gagal atau dibatalkan.</p>
        <a href="checkout.php" class="bg-coklat text-white font-medium px-6 py-3 rounded-xl hover:bg-opacity-90 transition">
            Coba Bayar Lagi
        </a>
    </div>
</body>
</html>