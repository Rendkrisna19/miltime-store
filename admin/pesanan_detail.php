<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

$id = $_GET['id'];

// 1. Ambil Data Order & Customer
$stmt = $conn->prepare("
    SELECT o.*, u.name as customer_name, u.email, u.phone as customer_phone 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<script>alert('Pesanan tidak ditemukan!'); window.location='pesanan.php';</script>";
    exit;
}

// 2. Ambil Item Order
$stmtItems = $conn->prepare("
    SELECT oi.*, p.name, p.image, p.weight, p.shop_id
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// 3. Ambil Data Seller (Toko)
// Karena sistem Split Order, 1 Order ID pasti milik 1 Shop ID. Kita ambil dari item pertama.
$shop_id = $items[0]['shop_id'];
$stmtShop = $conn->prepare("SELECT * FROM shops WHERE id = ?");
$stmtShop->execute([$shop_id]);
$shop = $stmtShop->fetch(PDO::FETCH_ASSOC);

// 4. Hitung Komisi Admin (Simulasi 5% dari Total Produk)
// Idealnya persentase ini diambil dari tabel admin_settings
$commission_percent = 5; 
$admin_commission = $order['total_price'] * ($commission_percent / 100);
$seller_net_income = $order['grand_total'] - $admin_commission;

// Helper Format Uang
function rp($angka){ return "Rp " . number_format($angka, 0, ',', '.'); }
?>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

<style>
    /* CSS PRINT (Label Thermal 100x150mm) */
    @media print {
        body * { visibility: hidden; }
        .no-print, header, nav, aside { display: none !important; }
        #printableLabel {
            visibility: visible !important;
            display: block !important;
            position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0;
            background: white; z-index: 9999;
        }
        #printableLabel * { visibility: visible !important; }
        @page { size: 100mm 150mm; margin: 0; }
    }
</style>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50 no-print">
    
    <header class="bg-white shadow-sm z-10 p-6 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="pesanan.php" class="p-2 rounded-lg hover:bg-gray-100 text-gray-600 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-gray-800">Order #<?= $order['invoice_number'] ?></h2>
                    <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600 border border-gray-200">
                        <?= strtoupper($order['courier']) ?>
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">
                    Dipesan: <?= date('d M Y, H:i', strtotime($order['created_at'])) ?> | 
                    Update Terakhir: <?= date('d M Y', strtotime($order['created_at'])) ?>
                </p>
            </div>
        </div>
        
        <div class="flex items-center gap-3">
            <div class="text-right hidden md:block">
                <p class="text-xs text-gray-500">Status Pesanan</p>
                <p class="text-sm font-bold uppercase 
                    <?= $order['status'] == 'completed' ? 'text-green-600' : 
                       ($order['status'] == 'cancelled' ? 'text-red-600' : 'text-blue-600') ?>">
                    <?= str_replace('_', ' ', $order['status']) ?>
                </p>
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-2 space-y-6">
                
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 mb-4 text-lg flex items-center gap-2">
                        <i class="bi bi-box-seam"></i> Barang yang Dipesan
                    </h3>
                    <div class="space-y-4">
                        <?php foreach($items as $item): ?>
                        <div class="flex items-start gap-4 border-b border-gray-50 pb-4 last:border-0 last:pb-0">
                            <img src="../assets/images/<?= $item['image'] ?>" class="w-16 h-16 rounded-lg object-cover bg-gray-100 border">
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-800 text-sm"><?= $item['name'] ?></h4>
                                <p class="text-xs text-gray-500 mt-1"><?= $item['qty'] ?> x <?= rp($item['price_at_purchase']) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-800 text-sm"><?= rp($item['price_at_purchase'] * $item['qty']) ?></p>
                                <p class="text-xs text-gray-400"><?= $item['weight'] * $item['qty'] ?> gr</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 mb-4 text-lg flex items-center gap-2">
                        <i class="bi bi-cash-coin"></i> Rincian Keuangan
                    </h3>
                    <div class="bg-gray-50 rounded-xl p-4 space-y-3">
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Subtotal Produk (Omzet Kotor)</span>
                            <span><?= rp($order['total_price']) ?></span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Ongkos Kirim (<?= strtoupper($order['courier']) ?> - <?= $order['service'] ?>)</span>
                            <span><?= rp($order['shipping_cost']) ?></span>
                        </div>
                        <div class="flex justify-between font-bold text-base text-gray-900 pt-2 border-t border-gray-200">
                            <span>Total Dibayar Customer</span>
                            <span><?= rp($order['grand_total']) ?></span>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-dashed border-gray-200">
                        <p class="text-xs font-bold text-gray-400 uppercase mb-2 tracking-wider">Distribusi Dana</p>
                        
                        <div class="flex justify-between text-sm text-red-600 mb-2">
                            <span class="flex items-center gap-1"><i class="bi bi-arrow-down-right-circle"></i> Komisi Admin (<?= $commission_percent ?>%)</span>
                            <span class="font-semibold">- <?= rp($admin_commission) ?></span>
                        </div>
                        
                        <div class="flex justify-between text-sm text-green-700 bg-green-50 p-3 rounded-lg border border-green-100">
                            <span class="font-bold flex items-center gap-1"><i class="bi bi-wallet2"></i> Pendapatan Bersih Seller</span>
                            <span class="font-bold text-lg"><?= rp($seller_net_income) ?></span>
                        </div>
                        <p class="text-[10px] text-gray-400 mt-2 text-right">*Pendapatan seller sudah termasuk penggantian ongkir</p>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 mb-4">Aksi Pesanan</h3>

                    <?php if($order['status'] == 'processing' || $order['status'] == 'paid'): ?>
                        <form action="pesanan_proses.php" method="POST">
                            <input type="hidden" name="id" value="<?= $order['id'] ?>">
                            <input type="hidden" name="action" value="input_resi">
                            
                            <div class="mb-3">
                                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Input No. Resi</label>
                                <input type="text" name="resi" required placeholder="Contoh: JP1234567890" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none text-sm font-mono uppercase">
                            </div>
                            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 rounded-lg hover:bg-blue-700 transition shadow-sm">
                                <i class="bi bi-send mr-1"></i> Kirim Barang
                            </button>
                        </form>
                        
                        <div class="my-3 border-t border-gray-100"></div>
                        
                        <button onclick="printLabel()" class="w-full flex items-center justify-center gap-2 border border-gray-300 text-gray-700 font-bold py-2 rounded-lg hover:bg-gray-50 transition text-sm">
                            <i class="bi bi-printer"></i> Cetak Label Pengiriman
                        </button>

                    <?php elseif($order['status'] == 'shipped'): ?>
                        <div class="bg-purple-50 border border-purple-100 rounded-lg p-4 mb-4 text-center">
                            <p class="text-xs text-purple-600 font-bold uppercase">Sedang Dikirim</p>
                            <p class="text-lg font-mono font-bold text-purple-900 mt-1"><?= $order['receipt_number'] ?></p>
                        </div>
                        <button onclick="printLabel()" class="w-full flex items-center justify-center gap-2 border border-gray-300 text-gray-600 font-bold py-2 rounded-lg hover:bg-gray-50 transition text-sm">
                            <i class="bi bi-printer"></i> Cetak Ulang Label
                        </button>

                    <?php elseif($order['status'] == 'completed'): ?>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-center">
                            <i class="bi bi-check-circle-fill text-green-600 text-2xl mb-2"></i>
                            <p class="text-sm font-bold text-green-800">Transaksi Selesai</p>
                            <p class="text-xs text-green-600">Dana telah diteruskan ke seller.</p>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-gray-500 text-center bg-gray-50 p-3 rounded">Status: <?= $order['status'] ?></p>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 mb-4 text-sm uppercase tracking-wide border-b pb-2">Info Pembeli</h3>
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold">
                            <?= substr($order['customer_name'], 0, 1) ?>
                        </div>
                        <div>
                            <p class="font-bold text-gray-800 text-sm"><?= $order['customer_name'] ?></p>
                            <p class="text-xs text-gray-500"><?= $order['email'] ?></p>
                        </div>
                    </div>
                    <div class="text-sm text-gray-600 space-y-2">
                        <p><i class="bi bi-telephone w-5 inline-block"></i> <?= $order['customer_phone'] ?></p>
                        <div class="flex items-start gap-1">
                            <i class="bi bi-geo-alt w-5 mt-0.5"></i>
                            <span class="leading-snug"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 mb-4 text-sm uppercase tracking-wide border-b pb-2">Info Penjual (Toko)</h3>
                    <div class="flex items-center gap-3 mb-3">
                        <?php if($shop['image']): ?>
                            <img src="../assets/images/shops/<?= $shop['image'] ?>" class="w-10 h-10 rounded-full object-cover border">
                        <?php else: ?>
                            <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold">
                                <?= substr($shop['name'], 0, 1) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($shop['name']) ?></p>
                            <?php if($shop['is_verified']): ?>
                                <span class="text-[10px] bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded border border-blue-100">Verified</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-sm text-gray-600 space-y-1">
                        <p class="text-xs text-gray-400">Lokasi Toko:</p>
                        <p class="leading-snug"><?= htmlspecialchars($shop['address_detail'] ?? 'Alamat tidak tersedia') ?></p>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<div id="printableLabel" class="hidden">
    <div style="width: 100%; max-width: 98mm; margin: 0 auto; padding: 10px; font-family: 'Arial', sans-serif; box-sizing: border-box; border: 2px solid #000;">
        
        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 10px;">
            <div style="display: flex; flex-direction: column;">
                <span style="font-weight: 900; font-size: 16px; text-transform: uppercase;">MILTIME</span>
                <span style="font-size: 10px;">Resi Otomatis</span>
            </div>
            <div style="text-align: right;">
                <h1 style="margin: 0; font-size: 24px; font-weight: 900; line-height: 1;"><?= strtoupper($order['courier']) ?></h1>
                <span style="font-size: 14px; font-weight: bold; background: #000; color: #fff; padding: 2px 6px;"><?= $order['service'] ?></span>
            </div>
        </div>

        <div style="text-align: center; margin-bottom: 15px;">
            <svg id="barcode"></svg>
            <div style="font-size: 12px; font-weight: bold; letter-spacing: 2px; margin-top: -5px;">
                <?= $order['receipt_number'] ? $order['receipt_number'] : 'NO-RESI-YET' ?>
            </div>
        </div>

        <div style="border: 2px solid #000; padding: 8px; margin-bottom: 10px;">
            <span style="font-size: 10px; font-weight: bold; text-transform: uppercase; color: #000;">Penerima:</span>
            <div style="font-size: 14px; font-weight: 800; margin-top: 2px;"><?= $order['customer_name'] ?></div>
            <div style="font-size: 12px; font-weight: bold; margin-bottom: 5px;"><?= $order['customer_phone'] ?></div>
            <div style="font-size: 11px; line-height: 1.3;">
                <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
            </div>
        </div>

        <div style="font-size: 11px; margin-bottom: 15px; padding-bottom: 5px; border-bottom: 1px dashed #000;">
            <span style="font-weight: bold;">Pengirim:</span> <?= htmlspecialchars($shop['name']) ?> 
            <br>
            <span style="font-size: 10px;"><?= htmlspecialchars($shop['address_detail']) ?></span>
        </div>

        <div>
            <span style="font-size: 10px; font-weight: bold; text-decoration: underline;">Isi Paket:</span>
            <ul style="margin: 5px 0 0 15px; padding: 0; font-size: 10px; list-style-type: square;">
                <?php foreach($items as $item): ?>
                <li style="margin-bottom: 2px;">
                    <b><?= $item['qty'] ?>x</b> <?= $item['name'] ?> 
                    <span style="color: #666;">(<?= $item['weight'] ?>g)</span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div style="margin-top: 20px; font-size: 9px; text-align: center; font-style: italic;">
            Order: #<?= $order['invoice_number'] ?> | Dicetak: <?= date('d/m/Y H:i') ?>
        </div>

    </div>
</div>

<script>
    function printLabel() {
        window.print();
    }

    // Generate Barcode
    let barcodeText = "<?= $order['receipt_number'] ? $order['receipt_number'] : $order['invoice_number'] ?>";
    JsBarcode("#barcode", barcodeText, {
        format: "CODE128",
        width: 2,
        height: 40,
        displayValue: false,
        margin: 0
    });
</script>

<?php include 'templates/footer.php'; ?>