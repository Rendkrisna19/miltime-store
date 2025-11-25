<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

if (!$is_verified) { header("Location: index.php"); exit; }

$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$shop_id = $shop['id'];

// Query Laporan (Join Orders -> Items -> Products untuk filter toko)
// Kita hitung TOTAL per item yg terjual milik toko ini saja (bukan total invoice jika invoice gabungan)
$sql = "SELECT o.created_at, o.invoice_number, p.name as product_name, oi.qty, oi.price_at_purchase, (oi.qty * oi.price_at_purchase) as subtotal
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE p.shop_id = ? AND o.status = 'completed'
        AND DATE(o.created_at) BETWEEN ? AND ?
        ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$shop_id, $tgl_mulai, $tgl_selesai]);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_pendapatan = array_sum(array_column($laporan, 'subtotal'));
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 flex flex-col md:flex-row justify-between items-center gap-4 no-print">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Laporan Penjualan</h2>
        
        <form class="flex gap-2">
            <input type="date" name="tgl_mulai" value="<?= $tgl_mulai ?>" class="border rounded-lg px-3 py-2 text-sm">
            <input type="date" name="tgl_selesai" value="<?= $tgl_selesai ?>" class="border rounded-lg px-3 py-2 text-sm">
            <button class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-bold">Filter</button>
            <button type="button" onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold">Cetak</button>
        </form>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <!-- Tampilan Cetak -->
        <div class="hidden print:block text-center mb-6">
            <h1 class="text-2xl font-bold"><?= $shop['name'] ?></h1>
            <p>Laporan Penjualan: <?= $tgl_mulai ?> s/d <?= $tgl_selesai ?></p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Invoice</th>
                        <th class="px-6 py-4">Produk</th>
                        <th class="px-6 py-4 text-center">Qty</th>
                        <th class="px-6 py-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php foreach($laporan as $row): ?>
                    <tr>
                        <td class="px-6 py-4"><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                        <td class="px-6 py-4 font-mono"><?= $row['invoice_number'] ?></td>
                        <td class="px-6 py-4"><?= $row['product_name'] ?></td>
                        <td class="px-6 py-4 text-center"><?= $row['qty'] ?></td>
                        <td class="px-6 py-4 text-right font-bold">Rp <?= number_format($row['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="bg-gray-50 font-bold">
                        <td colspan="4" class="px-6 py-4 text-right uppercase">Total Pendapatan Bersih</td>
                        <td class="px-6 py-4 text-right text-lg">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</div>
<style>@media print { header, aside { display: none; } }</style>
