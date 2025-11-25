<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- FILTER STATUS & QUERY UTAMA ---
$status_filter = $_GET['status'] ?? 'all';
$sql = "SELECT * FROM orders WHERE user_id = ?";
$params = [$user_id];

if ($status_filter != 'all') {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper: Status Text & Color (Shopee Style)
function getStatusStyle($status) {
    switch($status) {
        case 'pending_payment': return ['text' => 'Belum Bayar', 'color' => 'text-orange-500'];
        case 'paid':            return ['text' => 'Menunggu Konfirmasi', 'color' => 'text-teal-600'];
        case 'processing':      return ['text' => 'Sedang Dikemas', 'color' => 'text-teal-600'];
        case 'shipped':         return ['text' => 'Sedang Dikirim', 'color' => 'text-teal-600'];
        case 'completed':       return ['text' => 'Selesai', 'color' => 'text-gray-500'];
        case 'cancelled':       return ['text' => 'Dibatalkan', 'color' => 'text-red-500'];
        default:                return ['text' => $status, 'color' => 'text-gray-500'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Roboto', 'sans-serif'] },
                    colors: {
                        shopee: {
                            primary: '#ee4d2d', // Orange Shopee
                            bg: '#f5f5f5',      // Abu-abu background
                            border: '#e5e7eb',
                            text: '#333333'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Hide Scrollbar for Tabs */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        .tab-active {
            color: #ee4d2d;
            border-bottom: 2px solid #ee4d2d;
            font-weight: 500;
        }
        .tab-inactive {
            color: #555;
            border-bottom: 2px solid transparent;
        }
        .tab-inactive:hover {
            color: #ee4d2d;
        }
    </style>
</head>
<body class="bg-shopee-bg min-h-screen pb-10 text-gray-800">

    <nav class="bg-white shadow-sm sticky top-0 z-50 border-b border-gray-200">
        <div class="container mx-auto px-4 h-14 flex items-center max-w-4xl">
            <a href="index.php" class="text-shopee-primary text-xl mr-4">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="text-lg font-medium text-gray-800">Pesanan Saya</h1>
        </div>
    </nav>

    <main class="container mx-auto max-w-4xl mt-0">
        
        <div class="bg-white shadow-sm mb-3 sticky top-14 z-40">
            <div class="flex overflow-x-auto no-scrollbar">
                <?php 
                $tabs = [
                    'all' => 'Semua',
                    'pending_payment' => 'Belum Bayar',
                    'processing' => 'Dikemas',
                    'shipped' => 'Dikirim',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan'
                ];
                foreach($tabs as $key => $label): 
                    $style = ($status_filter == $key) ? 'tab-active' : 'tab-inactive';
                ?>
                    <a href="history.php?status=<?= $key ?>" class="flex-none px-4 py-3 text-sm transition-colors whitespace-nowrap <?= $style ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="space-y-3 px-2 md:px-0">
            <?php if(count($orders) > 0): ?>
                <?php foreach($orders as $order): ?>
                    <?php 
                    $statusStyle = getStatusStyle($order['status']);
                    
                    // Query Detail Toko & Produk Pertama
                    $sqlDetail = "SELECT p.name, p.image, oi.qty, oi.price_at_purchase, s.name as shop_name, s.is_verified 
                                  FROM order_items oi 
                                  JOIN products p ON oi.product_id = p.id 
                                  JOIN shops s ON p.shop_id = s.id
                                  WHERE oi.order_id = ? LIMIT 1";
                    
                    $stmtDetail = $conn->prepare($sqlDetail);
                    $stmtDetail->execute([$order['id']]);
                    $detail = $stmtDetail->fetch(PDO::FETCH_ASSOC);
                    
                    // Hitung sisa item
                    $stmtCount = $conn->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ?");
                    $stmtCount->execute([$order['id']]);
                    $count = $stmtCount->fetchColumn();
                    $moreItems = $count - 1;
                    ?>

                    <div class="bg-white rounded-sm shadow-sm overflow-hidden">
                        
                        <div class="px-4 py-3 border-b border-gray-100 flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-gray-800 flex items-center gap-1">
                                    <i class="bi bi-shop"></i> <?= htmlspecialchars($detail['shop_name'] ?? 'Miltime Shop') ?>
                                </span>
                                <?php if($detail['is_verified']): ?>
                                    <span class="bg-shopee-primary text-white text-[9px] px-1 rounded">Mall</span>
                                <?php endif; ?>
                            </div>
                            <span class="text-sm <?= $statusStyle['color'] ?> uppercase tracking-wide font-medium">
                                <?= $statusStyle['text'] ?>
                            </span>
                        </div>

                        <a href="order_detail.php?id=<?= $order['id'] ?>" class="block p-4 hover:bg-gray-50 transition">
                            <div class="flex gap-3">
                                <div class="w-20 h-20 flex-shrink-0 border border-gray-200 rounded-sm overflow-hidden bg-gray-100">
                                    <img src="<?= $detail['image'] ? '../assets/images/'.$detail['image'] : 'https://via.placeholder.com/150' ?>" 
                                         class="w-full h-full object-cover">
                                </div>

                                <div class="flex-1 min-w-0 flex flex-col justify-between">
                                    <div>
                                        <h3 class="text-sm text-gray-800 line-clamp-1 mb-1"><?= htmlspecialchars($detail['name']) ?></h3>
                                        <p class="text-xs text-gray-500">Variasi: Default</p>
                                        <div class="flex justify-between mt-1">
                                            <span class="text-xs text-gray-500">x<?= $detail['qty'] ?></span>
                                            <span class="text-sm text-gray-800">Rp <?= number_format($detail['price_at_purchase'], 0, ',', '.') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($moreItems > 0): ?>
                                <div class="mt-2 text-center text-xs text-gray-500 border-t border-dashed pt-2">
                                    Tampilkan <?= $moreItems ?> produk lainnya...
                                </div>
                            <?php endif; ?>
                        </a>

                        <div class="border-t border-gray-100 px-4 py-3">
                            <div class="flex justify-end items-center gap-2 mb-4">
                                <span class="text-xs text-gray-600">Total Pesanan:</span>
                                <span class="text-base font-bold text-shopee-primary">Rp <?= number_format($order['grand_total'], 0, ',', '.') ?></span>
                            </div>

                            <div class="flex justify-end gap-3">
                                
                                <a href="order_detail.php?id=<?= $order['id'] ?>" class="px-6 py-2 border border-gray-300 rounded-sm text-sm text-gray-600 hover:bg-gray-50 hover:text-shopee-primary hover:border-shopee-primary transition">
                                    Lihat Rincian
                                </a>

                                <?php if($order['status'] == 'pending_payment'): ?>
                                    <?php 
                                        $payLink = $order['payment_url'];
                                        $btnAttr = "href='#' onclick='alert(\"Sedang memproses invoice...\")'"; 
                                        if (!empty($payLink)) {
                                            if (strpos($payLink, 'http') === 0) {
                                                $btnAttr = "href='$payLink' target='_blank'";
                                            } else {
                                                $btnAttr = "href='payment_page.php?inv={$order['invoice_number']}&qr=" . urlencode($payLink) . "'";
                                            }
                                        }
                                    ?>
                                    <a <?= $btnAttr ?> class="px-6 py-2 bg-shopee-primary text-white rounded-sm text-sm hover:bg-opacity-90 transition shadow-sm">
                                        Bayar Sekarang
                                    </a>

                                <?php elseif($order['status'] == 'shipped'): ?>
                                    <a href="track.php?id=<?= $order['id'] ?>" class="px-6 py-2 border border-gray-300 rounded-sm text-sm text-gray-600 hover:bg-gray-50 transition">
                                        Lacak
                                    </a>
                                    
                                    <form action="pesanan_proses.php" method="POST" onsubmit="return confirm('Pesanan sudah diterima? Dana akan diteruskan ke Penjual.')">
                                        <input type="hidden" name="action" value="complete_order">
                                        <input type="hidden" name="id" value="<?= $order['id'] ?>">
                                        <button type="submit" class="px-6 py-2 bg-shopee-primary text-white rounded-sm text-sm hover:bg-opacity-90 transition shadow-sm">
                                            Pesanan Diterima
                                        </button>
                                    </form>

                                <?php elseif($order['status'] == 'completed'): ?>
                                    <button class="px-6 py-2 bg-shopee-primary text-white rounded-sm text-sm hover:bg-opacity-90 transition shadow-sm">
                                        Beli Lagi
                                    </button>
                                    <a href="review.php?order_id=<?= $order['id'] ?>" class="px-6 py-2 border border-shopee-primary text-shopee-primary rounded-sm text-sm hover:bg-orange-50 transition">
                                        Nilai
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            
            <?php else: ?>
                <div class="flex flex-col items-center justify-center py-20 bg-white rounded-sm shadow-sm">
                    <img src="https://deo.shopeemobile.com/shopee/shopee-pcmall-live-sg/assets/5fafbb923393b712b96488590b8f781f.png" class="w-32 h-32 mb-4 opacity-80">
                    <p class="text-gray-500 text-sm mb-6">Belum ada pesanan</p>
                    <a href="index.php" class="px-8 py-2 bg-shopee-primary text-white rounded-sm text-sm font-medium shadow hover:bg-opacity-90 transition">
                        Mulai Belanja
                    </a>
                </div>
            <?php endif; ?>
        </div>

    </main>

</body>
</html>