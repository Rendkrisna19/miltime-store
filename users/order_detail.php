<?php
session_start();
require_once '../config/database.php';

// 1. Cek Validitas
if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: history.php");
    exit;
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// 2. Ambil Data Order
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<script>alert('Pesanan tidak ditemukan.'); window.location='history.php';</script>";
    exit;
}

// 3. Ambil Item Produk
$stmtItems = $conn->prepare("
    SELECT oi.*, p.name, p.image, p.slug, s.name as shop_name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    JOIN shops s ON p.shop_id = s.id
    WHERE oi.order_id = ?
");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Helper
function formatRupiah($angka){ return "Rp" . number_format($angka, 0, ',', '.'); }

// Tentukan Status untuk UI
$statusLabel = '';
$statusDesc = '';
$statusIcon = 'bi-box-seam';

switch($order['status']) {
    case 'pending': 
        $statusLabel = 'Belum Bayar'; 
        $statusDesc = 'Silakan selesaikan pembayaran Anda.';
        $statusIcon = 'bi-wallet2';
        break;
    case 'processing': 
        $statusLabel = 'Sedang Dikemas'; 
        $statusDesc = 'Penjual sedang menyiapkan pesanan Anda.';
        break;
    case 'shipped': 
        $statusLabel = 'Sedang Dikirim'; 
        $statusDesc = 'Paket sedang dalam perjalanan ke alamatmu.';
        $statusIcon = 'bi-truck';
        break;
    case 'completed': 
        $statusLabel = 'Selesai'; 
        $statusDesc = 'Pesanan telah diterima.';
        $statusIcon = 'bi-check-circle';
        break;
    case 'cancelled': 
        $statusLabel = 'Dibatalkan'; 
        $statusDesc = 'Pesanan ini telah dibatalkan.';
        $statusIcon = 'bi-x-circle';
        break;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rincian Pesanan</title>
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
                            primary: '#ee4d2d',
                            hover: '#d73211',
                            bg: '#f5f5f5',
                            border: '#e5e7eb'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f5f5f5; }
    </style>
</head>

<body class="pb-24">

    <nav class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-[800px] mx-auto h-14 flex items-center px-4 gap-4">
            <a href="history.php" class="text-gray-600 text-xl"><i class="bi bi-arrow-left"></i></a>
            <h1 class="text-lg font-medium text-gray-800">Rincian Pesanan</h1>
        </div>
    </nav>

    <main class="max-w-[800px] mx-auto">
        
        <div class="bg-gradient-to-r from-[#ee4d2d] to-[#ff7337] text-white p-6 flex justify-between items-center shadow-sm">
            <div>
                <h2 class="font-bold text-lg mb-1 uppercase"><?= $statusLabel ?></h2>
                <p class="text-xs text-white/90"><?= $statusDesc ?></p>
            </div>
            <div class="text-4xl opacity-80">
                <i class="bi <?= $statusIcon ?>"></i>
            </div>
        </div>

        <?php if($order['status'] == 'shipped' || $order['status'] == 'completed'): ?>
        <div class="bg-white p-4 mt-2 border-b border-gray-100">
            <div class="flex items-start gap-3">
                <i class="bi bi-truck text-shopee-primary text-xl mt-0.5"></i>
                <div class="flex-grow">
                    <h3 class="text-sm font-bold text-gray-800 mb-1">Informasi Pengiriman</h3>
                    <p class="text-xs text-gray-600 mb-1"><?= strtoupper($order['courier']) ?> - <?= $order['service'] ?></p>
                    <?php if($order['receipt_number']): ?>
                        <p class="text-xs text-gray-500">No. Resi: <span class="text-gray-800 font-mono select-all"><?= $order['receipt_number'] ?></span></p>
                    <?php else: ?>
                        <p class="text-xs text-gray-400 italic">Resi belum diinput</p>
                    <?php endif; ?>
                    
                    <div class="mt-3 pl-2 border-l-2 border-gray-200">
                        <div class="pl-4 relative">
                            <div class="absolute -left-[5px] top-1.5 w-2 h-2 rounded-full bg-green-500"></div>
                            <p class="text-xs text-green-600 font-medium">Paket telah diterima</p>
                            <p class="text-[10px] text-gray-400"><?= date('d-m-Y H:i', strtotime($order['updated_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-white p-4 mt-2 border-b border-gray-100 bg-[url('https://deo.shopeemobile.com/shopee/shopee-pcmall-live-sg/assets/3c98d4076269207e.png')] bg-bottom bg-repeat-x bg-[length:auto_3px]">
            <div class="flex items-start gap-3">
                <i class="bi bi-geo-alt text-shopee-primary text-lg"></i>
                <div>
                    <h3 class="text-sm font-bold text-gray-800 mb-1">Alamat Pengiriman</h3>
                    <div class="text-xs text-gray-600 leading-relaxed">
                        <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white mt-2 pb-2">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-sm font-bold text-gray-800">
                    <i class="bi bi-shop"></i> Miltime Store Official
                </div>
                <button class="text-xs text-shopee-primary border border-shopee-primary px-2 py-0.5 rounded-sm">Kunjungi Toko</button>
            </div>

            <?php foreach($items as $item): ?>
            <div class="flex gap-3 px-4 py-3 border-b border-gray-50 last:border-0">
                <img src="<?= $item['image'] ? '../assets/images/'.$item['image'] : 'https://via.placeholder.com/80' ?>" 
                     class="w-20 h-20 object-cover border border-gray-200 rounded-sm">
                
                <div class="flex-grow">
                    <h4 class="text-sm font-medium text-gray-800 line-clamp-2 mb-1"><?= $item['name'] ?></h4>
                    <div class="flex justify-between items-end mt-2">
                        <span class="text-xs text-gray-500">x<?= $item['qty'] ?></span>
                        <div class="text-right">
                            <span class="text-xs text-gray-400 line-through">Rp<?= number_format($item['price_at_purchase'] * 1.2, 0, ',', '.') ?></span>
                            <div class="text-sm text-gray-800 font-medium"><?= formatRupiah($item['price_at_purchase']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white mt-2 p-4">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-1 h-4 bg-shopee-primary rounded-full"></div>
                <h3 class="text-sm font-bold text-gray-800">Rincian Pesanan</h3>
            </div>
            
            <div class="space-y-2">
                <div class="flex justify-between text-xs">
                    <span class="text-gray-500">No. Pesanan</span>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-800 font-mono font-bold" id="invoice-no"><?= $order['invoice_number'] ?></span>
                        <button onclick="copyInvoice()" class="text-shopee-primary font-bold uppercase text-[10px]">Salin</button>
                    </div>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-gray-500">Waktu Pemesanan</span>
                    <span class="text-gray-800"><?= date('d-m-Y H:i', strtotime($order['created_at'])) ?></span>
                </div>
              <div class="flex justify-between text-xs">
                    <span class="text-gray-500">Waktu Pembayaran</span>
                    <span class="text-gray-800">
                        <?php 
                        // Cek apakah updated_at ada isinya
                        if (!empty($order['updated_at'])) {
                            echo date('d-m-Y H:i', strtotime($order['updated_at']));
                        } else {
                            echo "-"; // Tampilkan strip jika belum dibayar
                        }
                        ?>
                    </span>
                </div>
        </div>

        <div class="bg-white mt-2 p-4 mb-4">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-1 h-4 bg-shopee-primary rounded-full"></div>
                <h3 class="text-sm font-bold text-gray-800">Rincian Pembayaran</h3>
            </div>
            
            <div class="space-y-2 text-xs text-gray-600">
                <div class="flex justify-between">
                    <span>Subtotal Produk</span>
                    <span><?= formatRupiah($order['total_price']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Subtotal Pengiriman</span>
                    <span><?= formatRupiah($order['shipping_cost']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Biaya Layanan</span>
                    <span>Rp1.000</span> </div>
                <div class="flex justify-between items-center pt-2 border-t border-dotted mt-2">
                    <span class="text-sm font-bold text-gray-800">Total Pembayaran</span>
                    <span class="text-lg font-bold text-shopee-primary"><?= formatRupiah($order['grand_total'] + 1000) ?></span>
                </div>
            </div>
        </div>

    </main>

    <div class="fixed bottom-0 left-0 w-full bg-white border-t border-gray-200 p-3 shadow-[0_-2px_10px_rgba(0,0,0,0.05)] flex justify-end gap-3 z-50">
        
        <a href="https://wa.me/6281234567890" target="_blank" class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-sm font-medium hover:bg-gray-50">
            Hubungi Penjual
        </a>

        <?php if($order['status'] == 'completed'): ?>
            <a href="product-detail.php?slug=<?= $items[0]['slug'] ?>" class="px-4 py-2 text-sm text-shopee-primary border border-shopee-primary rounded-sm font-medium hover:bg-red-50">
                Beli Lagi
            </a>
            <a href="review.php?order_id=<?= $order_id ?>" class="px-6 py-2 text-sm text-white bg-shopee-primary rounded-sm font-medium shadow-sm hover:bg-shopee-hover">
                Nilai
            </a>
        <?php elseif($order['status'] == 'shipped'): ?>
            <button class="px-6 py-2 text-sm text-white bg-shopee-primary rounded-sm font-medium shadow-sm opacity-50 cursor-not-allowed">
                Pesanan Diterima
            </button>
        <?php endif; ?>
    </div>

    <script>
        function copyInvoice() {
            const invoice = document.getElementById('invoice-no').innerText;
            navigator.clipboard.writeText(invoice).then(() => {
                alert('No. Pesanan berhasil disalin!');
            });
        }
    </script>
</body>
</html>