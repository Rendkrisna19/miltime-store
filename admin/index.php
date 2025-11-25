<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// --- DATA ANALITIK SUPER ADMIN ---

// 1. Total Omzet Gross (GMV - Gross Merchandise Value)
// Total uang yang berputar di platform (sebelum potongan)
$stmt_gmv = $conn->query("SELECT SUM(grand_total) FROM orders WHERE status = 'completed'");
$gmv = $stmt_gmv->fetchColumn() ?? 0;

// 2. Total Pendapatan Bersih Admin (Komisi Aplikasi)
// Kita hitung dari log 'in' di shop_balance_logs, tapi karena log itu mencatat saldo masuk ke TOKO,
// Maka pendapatan Admin adalah (GMV - Saldo Masuk Toko).
// ATAU lebih akurat: Hitung 5% dari total sales completed.
$commission_rate = 5; // 5%
$admin_revenue = $gmv * ($commission_rate / 100);

// 3. Total Toko Terdaftar & Aktif
$stmt_shops = $conn->query("SELECT COUNT(*) FROM shops WHERE is_verified = 1");
$total_shops = $stmt_shops->fetchColumn();

// 4. Total Penarikan Pending (Perlu diproses admin)
$stmt_wd = $conn->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'");
$pending_wd = $stmt_wd->fetchColumn();

// 5. Top 5 Toko Terlaris (Berdasarkan Total Penjualan Selesai)
$stmt_top_shops = $conn->query("
    SELECT s.name, s.image, SUM(o.grand_total) as omzet, COUNT(o.id) as total_order
    FROM shops s
    JOIN products p ON p.shop_id = s.id
    JOIN order_items oi ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status = 'completed'
    GROUP BY s.id
    ORDER BY omzet DESC
    LIMIT 5
");
$top_shops = $stmt_top_shops->fetchAll(PDO::FETCH_ASSOC);

// 6. Transaksi Terbaru Sistem (Global)
$stmt_recent = $conn->query("
    SELECT o.*, 
           ANY_VALUE(u.name) as customer_name, 
           ANY_VALUE(s.name) as shop_name 
    FROM orders o
    JOIN users u ON o.user_id = u.id
    -- Kita perlu join ke shop via item pertama untuk tahu ini order toko mana
    JOIN order_items oi ON o.id = oi.order_id 
    JOIN products p ON oi.product_id = p.id
    JOIN shops s ON p.shop_id = s.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recent_orders = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

function rp($angka){ return "Rp " . number_format($angka, 0, ',', '.'); }
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 h-20 flex items-center justify-between px-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">Dashboard Admin</h2>
            <p class="text-sm text-gray-500">Monitoring Performa Platform Miltime Store</p>
        </div>
        <div class="flex items-center gap-4">
            <div class="text-right hidden md:block">
                <p class="text-sm font-bold text-gray-800">Super Admin</p>
                <p class="text-xs text-green-600 font-medium">Online</p>
            </div>
            <div class="w-10 h-10 bg-gray-900 rounded-full flex items-center justify-center text-white font-bold shadow-lg">
                SA
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            
            <div class="bg-gray-900 text-white rounded-2xl p-6 shadow-lg relative overflow-hidden">
                <div class="absolute right-0 top-0 opacity-10 transform translate-x-2 -translate-y-2">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z" /><path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h14a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd" /></svg>
                </div>
                <p class="text-gray-400 text-sm font-medium uppercase tracking-wider mb-1">Pendapatan Bersih (<?= $commission_rate ?>%)</p>
                <h3 class="text-3xl font-bold"><?= rp($admin_revenue) ?></h3>
                <p class="text-xs text-gray-400 mt-2">Total komisi dari semua transaksi</p>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Total Transaksi (GMV)</h3>
                    <span class="p-2 bg-blue-100 text-blue-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </span>
                </div>
                <p class="text-2xl font-bold text-gray-800"><?= rp($gmv) ?></p>
                <p class="text-xs text-green-600 mt-2 font-medium flex items-center gap-1">
                    <i class="bi bi-arrow-up"></i> Perputaran uang di platform
                </p>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Toko Terverifikasi</h3>
                    <span class="p-2 bg-purple-100 text-purple-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </span>
                </div>
                <p class="text-3xl font-bold text-gray-800"><?= $total_shops ?></p>
                <p class="text-xs text-gray-400 mt-2">Mitra penjual aktif</p>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 relative overflow-hidden">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Request Penarikan</h3>
                    <span class="p-2 bg-red-100 text-red-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                </div>
                <p class="text-3xl font-bold text-gray-800"><?= $pending_wd ?></p>
                <p class="text-xs text-red-500 mt-2 font-bold">Perlu persetujuan segera!</p>
                <?php if($pending_wd > 0): ?>
                    <a href="penarikan.php" class="absolute bottom-4 right-4 text-xs text-blue-600 hover:underline">Proses &rarr;</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800">Transaksi Live (Semua Toko)</h3>
                    <a href="pesanan.php" class="text-xs text-blue-600 hover:underline">Lihat Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-6 py-4">Invoice</th>
                                <th class="px-6 py-4">Toko</th>
                                <th class="px-6 py-4">Total</th>
                                <th class="px-6 py-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <?php foreach($recent_orders as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 font-medium"><?= $row['invoice_number'] ?></td>
                                <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['shop_name']) ?></td>
                                <td class="px-6 py-4 font-bold"><?= rp($row['grand_total']) ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 rounded text-xs font-bold 
                                        <?= $row['status'] == 'completed' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-6">Top 5 Toko Terlaris</h3>
                <div class="space-y-6">
                    <?php if(count($top_shops) > 0): ?>
                        <?php foreach($top_shops as $index => $shop): ?>
                        <div class="flex items-center gap-4">
                            <div class="flex-shrink-0 font-bold text-gray-400 w-4 text-center"><?= $index + 1 ?></div>
                            
                            <?php if($shop['image']): ?>
                                <img src="../assets/images/shops/<?= $shop['image'] ?>" class="w-10 h-10 rounded-full object-cover border border-gray-200">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs">
                                    <?= substr($shop['name'], 0, 2) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars($shop['name']) ?></h4>
                                <p class="text-xs text-gray-500"><?= $shop['total_order'] ?> Pesanan Sukses</p>
                            </div>
                            
                            <div class="text-right">
                                <p class="font-bold text-green-600 text-sm"><?= rp($shop['omzet']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-center text-gray-400 text-sm py-4">Belum ada data toko.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </main>
</div>

<?php include 'templates/footer.php'; ?>