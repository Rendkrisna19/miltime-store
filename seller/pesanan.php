<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

// PROTEKSI
if (!$is_verified) {
    echo "<script>alert('Toko belum diverifikasi.'); window.location='index.php';</script>";
    exit;
}

$shop_id = $shop['id'];
$status = $_GET['status'] ?? 'all';

// Query Pesanan (Join Orders -> OrderItems -> Products -> Shops)
// Menggunakan DISTINCT agar order tidak muncul double jika beli >1 barang dari toko sama
$sql = "SELECT DISTINCT o.*, u.name as customer_name 
        FROM orders o 
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        JOIN users u ON o.user_id = u.id
        WHERE p.shop_id = ?";

if ($status != 'all') {
    $sql .= " AND o.status = '$status'";
}
$sql .= " ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$shop_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper Status Badge
function getStatusBadge($status) {
    $colors = [
        'pending_payment' => 'bg-yellow-100 text-yellow-700',
        'paid' => 'bg-blue-100 text-blue-700',
        'processing' => 'bg-indigo-100 text-indigo-700',
        'shipped' => 'bg-purple-100 text-purple-700',
        'completed' => 'bg-green-100 text-green-700',
        'cancelled' => 'bg-red-100 text-red-700',
    ];
    $c = $colors[$status] ?? 'bg-gray-100';
    return "<span class='px-3 py-1 rounded-full text-xs font-bold $c'>" . ucfirst(str_replace('_', ' ', $status)) . "</span>";
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Pesanan Masuk</h2>
        
        <!-- Tabs -->
        <div class="flex overflow-x-auto gap-2 mt-6 pb-2">
            <?php 
            $tabs = ['all'=>'Semua', 'processing'=>'Perlu Dikirim', 'shipped'=>'Dikirim', 'completed'=>'Selesai'];
            foreach($tabs as $k => $v): 
                $act = ($status == $k) ? 'bg-gray-900 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50';
            ?>
            <a href="pesanan.php?status=<?= $k ?>" class="px-4 py-2 rounded-full text-sm font-medium whitespace-nowrap transition <?= $act ?>">
                <?= $v ?>
            </a>
            <?php endforeach; ?>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-4">Invoice</th>
                            <th class="px-6 py-4">Pelanggan</th>
                            <th class="px-6 py-4">Kurir</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(count($orders) > 0): ?>
                            <?php foreach($orders as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-medium">
                                    <?= $row['invoice_number'] ?><br>
                                    <span class="text-xs text-gray-400"><?= date('d M Y', strtotime($row['created_at'])) ?></span>
                                </td>
                                <td class="px-6 py-4"><?= htmlspecialchars($row['customer_name']) ?></td>
                                <td class="px-6 py-4 uppercase"><?= $row['courier'] ?> - <?= $row['service'] ?></td>
                                <td class="px-6 py-4"><?= getStatusBadge($row['status']) ?></td>
                                <td class="px-6 py-4 text-right">
                                    <a href="pesanan_detail.php?id=<?= $row['id'] ?>" class="text-blue-600 hover:underline font-bold">Detail & Proses</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="p-8 text-center text-gray-400">Belum ada pesanan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
                            