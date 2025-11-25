<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $action = $_POST['action'];
    $order_id = $_POST['id']; // ID Order dari form

    try {
        // Mulai Transaksi Database (Penting untuk Keuangan)
        $conn->beginTransaction();

        // --- LOGIKA 1: USER KONFIRMASI TERIMA BARANG (SALDO CAIR) ---
        if ($action === 'complete_order') {
            
            // A. Ambil Data Order & Produk untuk Validasi Shop ID
            // Kita perlu tahu Total Harga dan Shop ID pemilik barang
            $sqlInfo = "SELECT o.*, oi.qty, p.shop_id 
                        FROM orders o
                        JOIN order_items oi ON o.id = oi.order_id
                        JOIN products p ON oi.product_id = p.id
                        WHERE o.id = ? AND o.user_id = ? AND o.status = 'shipped'
                        LIMIT 1"; // Ambil 1 baris cukup utk data header & shop_id
            
            $stmtInfo = $conn->prepare($sqlInfo);
            $stmtInfo->execute([$order_id, $user_id]);
            $orderData = $stmtInfo->fetch(PDO::FETCH_ASSOC);

            if (!$orderData) {
                throw new Exception("Pesanan tidak ditemukan atau status tidak valid.");
            }

            $shop_id = $orderData['shop_id'];
            $grand_total = $orderData['grand_total']; // Total yang dibayar pembeli

            // B. Hitung Komisi Admin (Misal 5%)
            $commission_percent = 5; 
            $admin_fee = $grand_total * ($commission_percent / 100);
            $seller_income = $grand_total - $admin_fee;

            // C. Update Status Order Jadi 'completed'
            $stmtUpdate = $conn->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
            $stmtUpdate->execute([$order_id]);

            // D. TAMBAH SALDO KE TOKO (PENTING!)
            $stmtBalance = $conn->prepare("UPDATE shops SET balance = balance + ? WHERE id = ?");
            $stmtBalance->execute([$seller_income, $shop_id]);

            // E. Catat Log Mutasi (Uang Masuk)
            $desc = "Penjualan Order #" . $orderData['invoice_number'] . " (Potongan Admin $commission_percent%)";
            $stmtLog = $conn->prepare("INSERT INTO shop_balance_logs (shop_id, order_id, amount, type, description) VALUES (?, ?, ?, 'in', ?)");
            $stmtLog->execute([$shop_id, $order_id, $seller_income, $desc]);

            // Commit Transaksi
            $conn->commit();
            
            // Redirect Sukses
            header("Location: history.php?msg=success_completed");
            exit;
        }

        // --- LOGIKA 2: SELLER INPUT RESI ---
        elseif ($action === 'input_resi') {
            // (Logic input resi tetap sama seperti sebelumnya...)
            // Pastikan Seller Login untuk akses ini, tapi file ini di folder users
            // Biasanya input resi ada di file terpisah (seller/transaksi_proses.php)
            // Jika digabung disini, tambahkan validasi role.
        }

    } catch (Exception $e) {
        $conn->rollBack();
        echo "<script>alert('Gagal memproses: " . $e->getMessage() . "'); window.history.back();</script>";
        exit;
    }
}
?>  