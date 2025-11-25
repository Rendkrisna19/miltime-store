<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Ambil Semua Data Toko
$stmt = $conn->query("
    SELECT s.*, u.email, u.name as owner_name,
    (SELECT COUNT(*) FROM products p WHERE p.shop_id = s.id) as total_products,
    (SELECT COUNT(*) FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN products p ON oi.product_id = p.id WHERE p.shop_id = s.id AND o.status = 'completed') as total_sales
    FROM shops s 
    JOIN users u ON s.user_id = u.id 
    ORDER BY s.is_verified ASC, s.created_at DESC
");
$shops = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil Setting Komisi untuk Info
$stmtComm = $conn->query("SELECT setting_value FROM admin_settings WHERE setting_key = 'app_commission_percent'");
$commission = $stmtComm->fetchColumn();
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6 flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">Daftar Mitra Toko</h2>
            <p class="text-sm text-gray-500">Total Toko: <?= count($shops) ?> | Komisi Aplikasi Saat Ini: <span class="font-bold text-green-600"><?= $commission ?>%</span></p>
        </div>
        <a href="validasi_toko.php" class="text-sm text-blue-600 hover:underline">Cek Pengajuan Baru &rarr;</a>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="grid grid-cols-1 gap-6">
            <?php foreach($shops as $shop): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition flex flex-col md:flex-row">
                    
                    <!-- Bagian Kiri: Info Toko -->
                    <div class="p-6 flex-1 flex gap-4 items-start">
                        <div class="w-16 h-16 rounded-xl bg-gray-100 overflow-hidden flex-shrink-0 border">
                            <?php if($shop['image']): ?>
                                <img src="../assets/images/shops/<?= $shop['image'] ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="flex items-center justify-center h-full text-gray-300"><svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20"><path d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"></path></svg></div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($shop['name']) ?></h3>
                                <?php if($shop['is_verified']): ?>
                                    <span class="bg-green-100 text-green-700 text-[10px] px-2 py-0.5 rounded-full font-bold uppercase">Verified</span>
                                <?php else: ?>
                                    <span class="bg-yellow-100 text-yellow-700 text-[10px] px-2 py-0.5 rounded-full font-bold uppercase">Pending</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-gray-500 mt-1">Pemilik: <?= htmlspecialchars($shop['owner_name']) ?></p>
                            <p class="text-xs text-gray-400 mt-1">Bergabung: <?= date('d M Y', strtotime($shop['created_at'])) ?></p>
                        </div>
                    </div>

                    <!-- Bagian Tengah: Statistik -->
                    <div class="p-6 border-t md:border-t-0 md:border-l border-gray-100 flex items-center justify-around md:w-1/3 bg-gray-50/50">
                        <div class="text-center">
                            <p class="text-xs text-gray-500 font-bold uppercase">Produk</p>
                            <p class="text-xl font-bold text-gray-800"><?= $shop['total_products'] ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-500 font-bold uppercase">Terjual</p>
                            <p class="text-xl font-bold text-gray-800"><?= $shop['total_sales'] ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-500 font-bold uppercase">Saldo</p>
                            <p class="text-lg font-bold text-green-600">Rp <?= number_format($shop['balance'], 0, ',', '.') ?></p>
                        </div>
                    </div>

                    <!-- Bagian Kanan: Aksi -->
                    <div class="p-6 border-t md:border-t-0 md:border-l border-gray-100 flex items-center justify-center md:w-40">
                        <div class="flex flex-col gap-2 w-full">
                            <a href="../users/toko.php?id=<?= $shop['id'] ?>" target="_blank" class="text-center px-4 py-2 bg-white border border-gray-200 text-gray-600 rounded-lg text-sm font-bold hover:bg-gray-50">
                                Lihat Toko
                            </a>
                            <!-- Tombol Blokir / Suspend (Opsional logic) -->
                            <button onclick="alert('Fitur blokir toko belum dibuat')" class="text-center px-4 py-2 bg-red-50 text-red-600 rounded-lg text-sm font-bold hover:bg-red-100">
                                Blokir
                            </button>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>
<?php include 'templates/footer.php'; ?>

