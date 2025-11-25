<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Filter Status Logic
$status = $_GET['status'] ?? 'all';
$sql = "SELECT o.*, u.name as customer_name FROM orders o 
        JOIN users u ON o.user_id = u.id ";

if ($status != 'all') {
    $sql .= " WHERE o.status = '$status'";
}
$sql .= " ORDER BY o.created_at DESC";

$stmt = $conn->query($sql);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper untuk Badge Status
function getStatusBadge($status) {
    $badges = [
        'pending_payment' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'label' => 'Belum Bayar'],
        'paid' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'label' => 'Sudah Bayar'],
        'processing' => ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-700', 'label' => 'Dikemas'],
        'shipped' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700', 'label' => 'Dikirim'],
        'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'label' => 'Selesai'],
        'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'label' => 'Batal'],
    ];
    $b = $badges[$status] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'label' => $status];
    return "<span class='px-3 py-1 rounded-full text-xs font-bold {$b['bg']} {$b['text']}'>{$b['label']}</span>";
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Pesanan Masuk</h2>
        <p class="text-sm text-gray-500">Pantau transaksi dan status pengiriman</p>
        
        <div class="flex overflow-x-auto gap-2 mt-6 pb-2 no-scrollbar">
            <?php 
            $tabs = [
                'all' => 'Semua', 
                'pending_payment' => 'Belum Bayar',
                'processing' => 'Perlu Dikirim', // Status paid/processing
                'shipped' => 'Sedang Dikirim',
                'completed' => 'Selesai'
            ];
            foreach($tabs as $key => $label): 
                $activeClass = ($status == $key) ? 'bg-gray-900 text-white shadow-md' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50';
            ?>
            <a href="pesanan.php?status=<?= $key ?>" class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition <?= $activeClass ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-4">Invoice</th>
                            <th class="px-6 py-4">Pelanggan</th>
                            <th class="px-6 py-4">Total</th>
                            <th class="px-6 py-4">Kurir</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(count($orders) > 0): ?>
                            <?php foreach($orders as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <span class="font-bold text-gray-800"><?= $row['invoice_number'] ?></span>
                                    <br>
                                    <span class="text-xs text-gray-500"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></span>
                                </td>
                                <td class="px-6 py-4 text-gray-700"><?= htmlspecialchars($row['customer_name']) ?></td>
                                <td class="px-6 py-4 font-bold text-gray-800">
                                    Rp <?= number_format($row['grand_total'], 0, ',', '.') ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="uppercase text-xs font-bold text-gray-600"><?= $row['courier'] ?></span>
                                    <span class="text-xs text-gray-400 block"><?= $row['service'] ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <?= getStatusBadge($row['status']) ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="pesanan_detail.php?id=<?= $row['id'] ?>" class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-medium text-gray-700 hover:bg-gray-50 hover:text-blue-600 transition">
                                        Detail & Proses
                                        <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="p-10 text-center text-gray-400">Tidak ada pesanan ditemukan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include 'templates/footer.php'; ?>