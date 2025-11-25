<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

// Pastikan $shop sudah diload dari header.php
$shop_id = $shop['id'] ?? 0;

// Ambil data produk KHUSUS milik toko ini
$stmt = $conn->prepare("SELECT * FROM products WHERE shop_id = ? ORDER BY created_at DESC");
$stmt->execute([$shop_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <!-- Header Konten -->
    <header class="bg-white shadow-sm z-10 p-6 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">Produk Saya</h2>
            <p class="text-sm text-gray-500">Kelola katalog barang toko Anda</p>
        </div>
        
        <?php if($is_verified): ?>
            <a href="produk_form.php" class="bg-gray-900 text-white px-6 py-2.5 rounded-xl font-medium hover:bg-gray-800 transition shadow-lg flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Tambah Produk
            </a>
        <?php else: ?>
            <button disabled class="bg-gray-300 text-gray-500 px-6 py-2.5 rounded-xl font-medium cursor-not-allowed flex items-center gap-2" title="Toko belum diverifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                Tambah Terkunci
            </button>
        <?php endif; ?>
    </header>

    <!-- Konten Tabel -->
    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <?php if(!$is_verified): ?>
            <div class="mb-6 bg-yellow-50 border-l-4 border-yellow-400 p-4 text-yellow-800 text-sm">
                <strong>Perhatian!</strong> Anda belum bisa menambahkan produk karena toko sedang dalam proses verifikasi Admin.
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-4">Info Produk</th>
                            <th class="px-6 py-4">Harga</th>
                            <th class="px-6 py-4 text-center">Stok</th>
                            <th class="px-6 py-4 text-center">Terjual</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(count($products) > 0): ?>
                            <?php foreach($products as $row): ?>
                            <tr class="hover:bg-gray-50 transition group">
                                <!-- Info Produk + Gambar -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0 border border-gray-200">
                                            <?php if($row['image']): ?>
                                                <img src="../assets/images/<?= $row['image'] ?>" alt="Img" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="flex items-center justify-center h-full text-xs text-gray-400">No Img</div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800"><?= htmlspecialchars($row['name']) ?></p>
                                            <p class="text-xs text-gray-500"><?= number_format($row['weight']) ?> gram</p>
                                        </div>
                                    </div>
                                </td>
                                
                                <!-- Harga -->
                                <td class="px-6 py-4">
                                    <?php if($row['sale_price'] > 0): ?>
                                        <div class="flex flex-col">
                                            <span class="text-xs text-gray-400 line-through">Rp <?= number_format($row['price'],0,',','.') ?></span>
                                            <span class="font-bold text-red-500">Rp <?= number_format($row['sale_price'],0,',','.') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="font-bold text-gray-800">Rp <?= number_format($row['price'],0,',','.') ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Stok -->
                                <td class="px-6 py-4 text-center">
                                    <?php 
                                    $stok = $row['stock'] ?? 0; 
                                    $bgStock = $stok < 5 ? 'bg-red-100 text-red-600' : 'bg-green-100 text-green-600';
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-bold <?= $bgStock ?>">
                                        <?= $stok ?> Pcs
                                    </span>
                                </td>

                                <!-- Terjual -->
                                <td class="px-6 py-4 text-center text-gray-600 font-bold">
                                    <?= $row['sold_count'] ?? 0 ?>
                                </td>

                                <!-- Status -->
                                <td class="px-6 py-4 text-center">
                                    <div class="flex justify-center">
                                        <?php if($row['is_active']): ?>
                                            <span class="px-2 py-1 bg-blue-50 text-blue-600 rounded text-xs font-bold">Aktif</span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 bg-gray-100 text-gray-500 rounded text-xs font-bold">Arsip</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Aksi (Dikunci jika belum verified, meski secara logika halaman ini harusnya ga bisa akses) -->
                                <td class="px-6 py-4 text-right">
                                    <?php if($is_verified): ?>
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="produk_form.php?id=<?= $row['id'] ?>" class="p-2 bg-white border border-gray-200 rounded-lg text-gray-600 hover:text-blue-600 hover:border-blue-600 transition">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </a>
                                            <a href="produk_proses.php?action=delete&id=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus produk ini?')" class="p-2 bg-white border border-gray-200 rounded-lg text-gray-600 hover:text-red-600 hover:border-red-600 transition">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400"><i class="bi bi-lock-fill"></i></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-400">
                                    Belum ada produk. Yuk mulai jualan!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

