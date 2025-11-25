<?php
// api/xendit_webhook.php
require_once '../config/database.php';
require_once '../config/xendit.php'; // Kita akan ambil Verify Token dari sini

// 1. Dapatkan "X-CALLBACK-TOKEN" dari Header Request
// Ini adalah token rahasia yang kita setel di Dashboard Xendit
$headerCallbackToken = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';

// 2. Verifikasi Token
if ($headerCallbackToken !== $xenditVerifyToken) {
    // Jika token salah, ini bukan Xendit. Tolak requestnya.
    http_response_code(401); // Unauthorized
    echo json_encode(['message' => 'Invalid Token']);
    exit;
}

// 3. Ambil data JSON yang dikirim Xendit
$jsonPayload = file_get_contents('php://input');
$data = json_decode($jsonPayload, true);

// 4. Proses datanya
// Pastikan datanya ada dan event-nya adalah 'payment_paid' atau invoice 'PAID'
if (isset($data['event']) && $data['event'] == 'invoice.paid' || (isset($data['status']) && $data['status'] == 'PAID')) {
    
    // Ambil Invoice ID kita (yang kita kirim saat buat QR)
    $invoiceNumber = $data['external_id'] ?? null;

    if ($invoiceNumber) {
        try {
            // 5. Update Database
            // Ganti status dari 'pending_payment' ke 'processing'
            // 'processing' artinya "Sudah dibayar, siap dikemas"
            $sql = "UPDATE orders 
                    SET status = 'processing' 
                    WHERE invoice_number = ? AND status = 'pending_payment'";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([$invoiceNumber]);
            
            // 6. Beri tahu Xendit bahwa kita sudah terima (WAJIB)
            http_response_code(200);
            echo json_encode(['status' => 'success', 'message' => 'Webhook received']);

        } catch (Exception $e) {
            // Jika ada error database
            http_response_code(500); // Server Error
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    } else {
        // Jika data invoice tidak ada
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'error', 'message' => 'Invalid payload']);
    }

} else {
    // Jika event bukan 'paid', kita abaikan tapi tetap kirim 200 OK
    http_response_code(200);
    echo json_encode(['status' => 'ignored', 'message' => 'Event not processed']);
}
?>