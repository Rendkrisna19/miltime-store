<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login & Role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. Ambil Shop ID milik Seller ini
$stmt = $conn->prepare("SELECT id FROM shops WHERE user_id = ?");
$stmt->execute([$user_id]);
$shop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$shop) {
    die("Akses ditolak. Anda belum memiliki toko.");
}

$shop_id = $shop['id'];

// 3. Handle Input Resi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'input_resi') {
    
    $order_id = $_POST['order_id'];
    $resi = trim($_POST['resi']); // Bersihkan spasi

    if (empty($resi)) {
        echo "<script>alert('Nomor resi tidak boleh kosong!'); window.history.back();</script>";
        exit;
    }

    // 4. Validasi Kepemilikan Order (PENTING!)
    // Pastikan Order ID ini memang berisi barang dari toko si Seller ini
    // Caranya: Cek tabel order_items join products
    $stmtCheck = $conn->prepare("
        SELECT COUNT(*) 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ? AND p.shop_id = ?
    ");
    $stmtCheck->execute([$order_id, $shop_id]);
    $isMyOrder = $stmtCheck->fetchColumn();

    if ($isMyOrder > 0) {
        
        // 5. Update Database
        try {
            $stmtUpdate = $conn->prepare("
                UPDATE orders 
                SET status = 'shipped', 
                    receipt_number = ? 
                WHERE id = ? AND status = 'processing'
            ");
            
            $stmtUpdate->execute([$resi, $order_id]);

            if ($stmtUpdate->rowCount() > 0) {
                // Berhasil update
                echo "<script>
                        alert('Resi berhasil diinput! Pesanan kini dalam pengiriman.'); 
                        window.location='pesanan_detail.php?id=$order_id';
                      </script>";
            } else {
                // Gagal update (mungkin status bukan processing)
                echo "<script>
                        alert('Gagal update status. Pastikan pesanan masih dalam proses dikemas.'); 
                        window.location='pesanan_detail.php?id=$order_id';
                      </script>";
            }

        } catch (PDOException $e) {
            die("Error Database: " . $e->getMessage());
        }

    } else {
        die("Keamanan: Anda tidak berhak mengelola pesanan ini.");
    }

} else {
    // Jika akses langsung tanpa POST
    header("Location: pesanan.php");
    exit;
}
?>