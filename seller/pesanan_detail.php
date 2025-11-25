<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

$id = $_GET['id'];
$shop_id = $shop['id'];

// Ambil Header Order (Pastikan order ini mengandung produk toko ini)
// ... (Query simplified for brevity, similar to admin but secured)
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Ambil Item KHUSUS milik toko ini
$stmtItems = $conn->prepare("
    SELECT oi.*, p.name, p.image 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ? AND p.shop_id = ?
");
$stmtItems->execute([$id, $shop_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

if(count($items) == 0) {
    echo "<script>alert('Pesanan ini bukan milik toko Anda.'); window.location='pesanan.php';</script>";
    exit;
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 flex items-center gap-4">
        <a href="pesanan.php" class="p-2 rounded-lg hover:bg-gray-100 text-gray-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h2 class="text-xl font-bold text-gray-800">Pesanan #<?= $order['invoice_number'] ?></h2>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- LIST BARANG -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold mb-4">Barang yang Dipesan</h3>
                <div class="space-y-4">
                    <?php foreach($items as $item): ?>
                    <div class="flex items-center gap-4 border-b pb-4 last:border-0">
                        <img src="../assets/images/<?= $item['image'] ?>" class="w-16 h-16 rounded-lg object-cover bg-gray-100">
                        <div>
                            <h4 class="font-bold text-gray-800"><?= $item['name'] ?></h4>
                            <p class="text-sm text-gray-500"><?= $item['qty'] ?> x Rp <?= number_format($item['price_at_purchase']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- AKSI PENGIRIMAN -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                    <h3 class="font-bold mb-4">Status Pengiriman</h3>
                    
                    <!-- Jika status Processing (Sudah dibayar) -->
                    <?php if($order['status'] == 'processing'): ?>
                        <form action="transaksi_proses.php" method="POST">
                            <input type="hidden" name="action" value="input_resi">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Input No. Resi</label>
                            <input type="text" name="resi" required class="w-full px-3 py-2 border rounded-lg mb-3 focus:ring-2 focus:ring-gray-800 outline-none">
                            <button class="w-full bg-gray-900 text-white font-bold py-2 rounded-lg hover:bg-gray-800">Kirim Barang</button>
                        </form>
                    
                    <!-- Jika Sudah Dikirim -->
                    <?php elseif($order['status'] == 'shipped'): ?>
                        <div class="bg-green-50 p-3 rounded-lg border border-green-200 mb-2">
                            <p class="text-xs text-green-600 font-bold uppercase">Resi Pengiriman</p>
                            <p class="font-mono font-bold text-lg text-green-800"><?= $order['receipt_number'] ?></p>
                        </div>
                        <button disabled class="w-full bg-gray-200 text-gray-500 font-bold py-2 rounded-lg cursor-not-allowed">Menunggu Diterima</button>

                    <?php else: ?>
                        <p class="text-sm text-gray-500">Status: <span class="font-bold uppercase"><?= $order['status'] ?></span></p>
                    <?php endif; ?>
                </div>

                <!-- INFO ALAMAT -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                    <h3 class="font-bold mb-2">Alamat Tujuan</h3>
                    <p class="text-sm text-gray-600 leading-relaxed"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
                </div>
            </div>

        </div>
    </main>
</div>
