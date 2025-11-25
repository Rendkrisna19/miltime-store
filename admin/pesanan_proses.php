<?php
session_start();
require_once '../config/database.php';

// Cek Login Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$action = $_POST['action'] ?? '';
$id = $_POST['id'] ?? '';

try {
    // 1. INPUT RESI & KIRIM BARANG
    if ($action == 'input_resi') {
        $resi = $_POST['resi'];
        
        $sql = "UPDATE orders SET receipt_number = ?, status = 'shipped' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$resi, $id]);
        
        // Optional: Kirim email notifikasi ke user disini
        
        header("Location: pesanan_detail.php?id=$id&status=updated");
    }
    
    // 2. SELESAIKAN PESANAN (Jika admin manual menyelesaikan)
    elseif ($action == 'complete_order') {
        $sql = "UPDATE orders SET status = 'completed' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id]);
        
        header("Location: pesanan_detail.php?id=$id&status=completed");
    }

    // 3. (DEV MODE) Manual Confirm Payment
    elseif ($action == 'confirm_payment_manual') {
        $sql = "UPDATE orders SET status = 'processing' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id]);
        
        header("Location: pesanan_detail.php?id=$id");
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>