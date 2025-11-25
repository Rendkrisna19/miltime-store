<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Terima Input JSON
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// --- LOGIKA UPDATE QUANTITY ---
if ($action === 'update') {
    $productId = $data['product_id'];
    $change = (int) $data['qty_change']; // +1 atau -1

    // 1. Cek apakah produk ada di cart session
    if (!isset($_SESSION['cart'][$productId])) {
        echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan di keranjang']);
        exit;
    }

    $currentQty = $_SESSION['cart'][$productId]['qty'];
    $newQty = $currentQty + $change;

    // 2. Validasi Minimal 1
    if ($newQty < 1) {
        echo json_encode(['success' => false, 'message' => 'Minimal pembelian 1']);
        exit;
    }

    // 3. Cek Stok Realtime di Database
    try {
        $stmt = $conn->prepare("SELECT stock, name FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan di DB']);
            exit;
        }

        // Jika mau nambah, tapi stok kurang
        if ($change > 0 && $newQty > $product['stock']) {
            echo json_encode([
                'success' => false, 
                'message' => 'Stok tidak cukup. Sisa stok: ' . $product['stock']
            ]);
            exit;
        }

        // 4. Simpan Perubahan ke Session
        $_SESSION['cart'][$productId]['qty'] = $newQty;

        echo json_encode([
            'success' => true, 
            'message' => 'Berhasil update',
            'new_qty' => $newQty
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
    }
    exit;
}

// --- LOGIKA ADD TO CART (JIKA BELUM ADA) ---
if ($action === 'add') {
    $productId = $data['product_id'];
    $qty = isset($data['qty']) ? (int)$data['qty'] : 1;

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$productId] = ['qty' => $qty];
    }

    echo json_encode(['success' => true, 'message' => 'Produk ditambahkan']);
    exit;
}
?>