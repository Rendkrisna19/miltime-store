<?php
session_start();
require_once '../config/database.php';

// Cek Login Seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Ambil Saldo Terbaru dari Database
try {
    $stmt = $conn->prepare("SELECT balance FROM shops WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $balance = $row['balance'] ?? 0;

    // Kirim JSON
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'balance' => (float)$balance,
        'formatted' => number_format($balance, 0, ',', '.')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>