<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// ADMIN: Melihat SEMUA produk dari SEMUA toko (Monitoring)
$sql = "SELECT p.*, s.name as shop_name 
        FROM products p 
        JOIN shops s ON p.shop_id = s.id 
        ORDER BY p.created_at DESC";
$stmt = $conn->query($sql);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6">
        <div class="flex flex-col">
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">Monitoring Produk</h2>
            <p class="text-sm text-gray-500">Pantau semua produk yang diupload oleh Seller.</p>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-4">Produk</th>
                            <th class="px-6 py-4">Toko (Seller)</th>
                            <th class="px-6 py-4 text-right">Harga</th>
                            <th class="px-6 py-4 text-center">Stok</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(count($products) > 0): ?>
                            <?php foreach($products as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <!-- Info Produk -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0 border border-gray-200">
                                            <img src="<?= $row['image'] ? '../assets/images/'.$row['image'] : 'https://via.placeholder.com/100' ?>" class="w-full h-full object-cover">
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-sm"><?= htmlspecialchars($row['name']) ?></p>
                                            <p class="text-xs text-gray-400">ID: #<?= $row['id'] ?></p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Nama Toko -->
                                <td class="px-6 py-4">
                                    <span class="flex items-center gap-2 font-medium text-gray-700">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                        <?= htmlspecialchars($row['shop_name']) ?>
                                    </span>
                                </td>

                                <!-- Harga -->
                                <td class="px-6 py-4 text-right font-mono">
                                    Rp <?= number_format($row['price'], 0, ',', '.') ?>
                                </td>

                                <!-- Stok -->
                                <td class="px-6 py-4 text-center">
                                    <?= $row['stock'] ?>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2 py-1 text-xs rounded font-bold <?= $row['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= $row['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>

                                <!-- Aksi (Hanya Hapus/Takedown) -->
                                <td class="px-6 py-4 text-right">
                                    <a href="produk_proses.php?action=delete&id=<?= $row['id'] ?>" onclick="return confirm('Hapus paksa produk ini? (Tindakan Moderasi)')" class="text-red-600 hover:text-red-800 text-xs font-bold uppercase hover:underline">
                                        Hapus (Moderasi)
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="p-8 text-center text-gray-400">Belum ada produk dari seller manapun.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include 'templates/footer.php'; ?>