<?php
session_start();
require_once '../config/database.php';
require_once '../config/xendit.php'; // Pastikan API Key ada disini

if (!isset($_GET['group_id'])) {
    header("Location: history.php");
    exit;
}

$groupId = $_GET['group_id'];

try {
    // 1. Cek Status Invoice ke API Xendit
    $apiKeyBase64 = base64_encode($xenditApiKey . ":");
    
    $ch = curl_init();
    // Endpoint untuk mengambil detail invoice berdasarkan External ID (Group ID kita)
    curl_setopt($ch, CURLOPT_URL, "https://api.xendit.co/v2/invoices?external_id=" . $groupId);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Basic ' . $apiKeyBase64
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    // 2. Cek apakah data ditemukan dan statusnya PAID / SETTLED
    if (isset($result[0]) && ($result[0]['status'] == 'PAID' || $result[0]['status'] == 'SETTLED')) {
        
        // 3. UPDATE DATABASE: Ubah semua order di group ini jadi 'processing' (Dikemas)
        // Kita ubah ke 'processing' (Dikemas) agar langsung masuk tab "Dikemas"
        $stmt = $conn->prepare("UPDATE orders SET status = 'processing' WHERE xendit_external_id = ? AND status = 'pending_payment'");
        $stmt->execute([$groupId]);

        // Tampilkan pesan sukses
        echo "<script>
                alert('Pembayaran Berhasil! Pesanan sedang dikemas.');
                window.location = 'history.php?status=processing';
              </script>";
    } else {
        // Jika belum bayar atau pending
        echo "<script>
                alert('Pembayaran belum terkonfirmasi atau masih diproses.');
                window.location = 'history.php';
              </script>";
    }

} catch (Exception $e) {
    die("Error checking payment: " . $e->getMessage());
}
?>