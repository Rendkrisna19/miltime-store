<?php
session_start();
require_once '../config/database.php';
require_once '../config/xendit.php'; // Panggil config Xendit

// Ambil invoice dari URL
$invoiceNumber = $_GET['inv'] ?? '';
if (empty($invoiceNumber)) {
    die("Invoice tidak ditemukan.");
}

// 1. VERIFIKASI KE XENDIT (Cara aman di localhost)
$apiKeyBase64 = base64_encode($xenditApiKey . ":");
$headers = [ 'Authorization: Basic ' . $apiKeyBase64 ];
$xenditURL = "https://api.xendit.co/v2/invoices?external_id=" . $invoiceNumber;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $xenditURL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
$response = curl_exec($ch);
curl_close($ch);

$xenditData = json_decode($response, true);
$statusPaid = false;

// Periksa apakah datanya array dan ambil status dari elemen pertama
if (isset($xenditData[0]) && $xenditData[0]['status'] == 'PAID') {
    $statusPaid = true;
}

// 2. UPDATE DATABASE JIKA STATUSNYA "PAID"
if ($statusPaid) {
    try {
        // Ganti status jadi 'processing' (Siap dikemas)
        $sql = "UPDATE orders 
                SET status = 'processing' 
                WHERE invoice_number = ? AND status = 'pending_payment'";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$invoiceNumber]);
        
        // Kosongkan keranjang
        $_SESSION['cart'] = [];

    } catch (Exception $e) {
        // (Opsional) Catat error jika gagal update DB
    }
} else {
    // Jika user curang (langsung akses URL) atau payment belum selesai
    // Kita biarkan saja, jangan update apa-apa
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Berhasil - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style> .text-coklat { color: #6b462a; } .bg-coklat { background-color: #6b462a; } </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-10 rounded-2xl shadow-xl text-center max-w-lg">
        <?php if ($statusPaid): ?>
            <!-- TAMPILAN SUKSES -->
            <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-4">Pembayaran Berhasil!</h1>
            <p class="text-gray-600 mb-4 p-4">Terima kasih. Pesanan Anda dengan invoice <strong class="text-coklat"><?= htmlspecialchars($invoiceNumber) ?></strong> telah kami terima.</p>
        <?php else: ?>
            <!-- TAMPILAN GAGAL/PENDING -->
            <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-4">Pembayaran Gagal</h1>
            <p class="text-gray-600 mb-8">Pembayaran untuk invoice <strong class="text-coklat"><?= htmlspecialchars($invoiceNumber) ?></strong> gagal atau belum selesai.</p>
        <?php endif; ?>
        
        <a href="index.php" class="bg-coklat text-white font-medium px-6 py-3 rounded-xl hover:bg-opacity-90 transition">
            Kembali ke Beranda
        </a>
    </div>

</body>
</html>