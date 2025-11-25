<?php
session_start();
require_once '../config/database.php';

// Cek Login (Wajib)
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil data dari URL
$invoiceNumber = $_GET['inv'] ?? '';
$qrString = $_GET['qr'] ?? '';

if (empty($invoiceNumber) || empty($qrString)) {
    die("Link pembayaran tidak valid.");
}

// Ambil data order dari DB untuk ditampilkan
try {
    $stmt = $conn->prepare("SELECT grand_total, status FROM orders WHERE invoice_number = ? AND user_id = ?");
    $stmt->execute([$invoiceNumber, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        die("Order tidak ditemukan.");
    }
    
    $grandTotal = $order['grand_total'];

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <!-- 1. Include Library QR Code Generator -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        h1, h2, h3 { font-family: 'Playfair Display', serif; }
        .bg-coklat { background-color: #6b462a; }
        .text-coklat { color: #6b462a; }
    </style>
</head>
<body class="bg-gray-100">

    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-6 py-4">
            <a href="index.php" class="text-2xl font-bold tracking-tighter text-coklat">Miltime.</a>
        </div>
    </header>

    <main class="container mx-auto px-6 py-12 flex justify-center items-center">
        
        <div class="bg-white p-8 md:p-12 rounded-2xl shadow-xl border border-gray-200 w-full max-w-md text-center">
            
            <h1 class="text-3xl font-bold text-coklat mb-4">Selesaikan Pembayaran</h1>
            <p class="text-gray-600 mb-6">Scan kode QRIS di bawah ini menggunakan aplikasi E-Wallet atau M-Banking Anda.</p>

            <!-- 2. Elemen 'div' untuk menampung QR Code -->
            <div id="qrcode" class="flex justify-center p-4 border border-gray-200 rounded-lg mb-6">
                <!-- QR Code akan muncul di sini -->
            </div>

            <div class="space-y-3">
                <div class="flex justify-between text-gray-500">
                    <span>Invoice</span>
                    <span class="font-bold text-gray-800"><?= htmlspecialchars($invoiceNumber) ?></span>
                </div>
                <div class="flex justify-between text-gray-500">
                    <span>Status</span>
                    <span class="font-bold text-yellow-600 bg-yellow-100 px-2 py-0.5 rounded-full text-sm">
                        <?= ucwords(str_replace('_', ' ', $order['status'])) ?>
                    </span>
                </div>
                <div class="flex justify-between text-2xl font-bold text-black pt-4 border-t border-gray-100 mt-4">
                    <span>Total Bayar</span>
                    <span>Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
                </div>
            </div>

            <p class="text-xs text-gray-400 mt-8">
                Setelah membayar, status akan terupdate otomatis. Anda bisa mengecek di halaman "Pesanan Saya".
            </p>
        </div>

    </main>

    <!-- 3. Script untuk Generate QR Code -->
    <script type="text/javascript">
        // Ambil elemen div
        var qrCodeElement = document.getElementById("qrcode");
        
        // Ambil string QR dari PHP
        var qrString = "<?= addslashes($qrString) ?>"; 

        // Buat QR Code
        new QRCode(qrCodeElement, {
            text: qrString,
            width: 256, // Ukuran QR Code
            height: 256,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    </script>

</body>
</html>