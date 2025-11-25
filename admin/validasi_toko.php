<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Ambil daftar toko yang BELUM diverifikasi
$stmt = $conn->query("SELECT s.*, u.email, u.name as owner_name 
                      FROM shops s 
                      JOIN users u ON s.user_id = u.id 
                      WHERE s.is_verified = 0 
                      ORDER BY s.created_at ASC");
$pending_shops = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Validasi Toko Baru</h2>
        <p class="text-sm text-gray-500">Verifikasi data seller sebelum mereka bisa berjualan.</p>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">

        <!-- Notifikasi -->
        <?php if(isset($_GET['msg'])): ?>
            <div class="mb-6 p-4 rounded-xl bg-green-100 text-green-700 border border-green-200">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <?php if (count($pending_shops) > 0): ?>
            <div class="grid grid-cols-1 gap-6">
                <?php foreach ($pending_shops as $shop): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-50 flex justify-between items-start">
                            <div class="flex gap-4">
                                <img src="<?= $shop['image'] ? '../assets/images/shops/'.$shop['image'] : 'https://via.placeholder.com/100' ?>" 
                                     class="w-16 h-16 rounded-lg object-cover bg-gray-100 border">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($shop['name']) ?></h3>
                                    <p class="text-sm text-gray-500">Pemilik: <?= htmlspecialchars($shop['owner_name']) ?> (<?= $shop['email'] ?>)</p>
                                    <p class="text-xs text-gray-400 mt-1">Diajukan: <?= date('d M Y', strtotime($shop['created_at'])) ?></p>
                                </div>
                            </div>
                            <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-bold">Menunggu Persetujuan</span>
                        </div>
                        
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
                            <!-- Info Toko & Bank -->
                            <div class="space-y-3 text-sm">
                                <div>
                                    <span class="block text-xs font-bold text-gray-400 uppercase">Alamat Toko</span>
                                    <p class="text-gray-800"><?= htmlspecialchars($shop['address_detail']) ?></p>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold text-gray-400 uppercase">Rekening Pencairan</span>
                                    <p class="text-gray-800 font-mono">
                                        <?= htmlspecialchars($shop['bank_name']) ?> - <?= htmlspecialchars($shop['bank_account']) ?>
                                        <br>a.n <?= htmlspecialchars($shop['bank_holder']) ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Bukti KTP -->
                            <div>
                                <span class="block text-xs font-bold text-gray-400 uppercase mb-2">Foto KTP Pemilik</span>
                                <?php if($shop['ktp_image']): ?>
                                    <a href="../assets/images/ktp/<?= $shop['ktp_image'] ?>" target="_blank" class="block group relative w-full h-32 rounded-lg overflow-hidden border border-gray-200">
                                        <img src="../assets/images/ktp/<?= $shop['ktp_image'] ?>" class="w-full h-full object-cover group-hover:scale-105 transition">
                                        <div class="absolute inset-0 bg-black/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                                            <span class="text-white text-xs font-bold">Lihat Full</span>
                                        </div>
                                    </a>
                                <?php else: ?>
                                    <div class="w-full h-32 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 text-xs">
                                        Belum upload KTP
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3">
                            <form action="validasi_toko_proses.php" method="POST" onsubmit="return confirm('Tolak toko ini?');">
                                <input type="hidden" name="shop_id" value="<?= $shop['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="px-4 py-2 border border-red-200 text-red-600 rounded-lg text-sm font-bold hover:bg-red-50 transition">
                                    Tolak
                                </button>
                            </form>

                            <form action="validasi_toko_proses.php" method="POST" onsubmit="return confirm('Verifikasi toko ini? Seller akan bisa mulai berjualan.');">
                                <input type="hidden" name="shop_id" value="<?= $shop['id'] ?>">
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700 transition shadow-lg shadow-green-600/20">
                                    Terima & Verifikasi
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-20 bg-white rounded-2xl shadow-sm border border-gray-100">
                <div class="bg-green-50 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-green-600">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Semua Aman!</h3>
                <p class="text-gray-500 text-sm">Tidak ada pengajuan toko baru yang perlu diverifikasi saat ini.</p>
            </div>
        <?php endif; ?>

    </main>
</div>

<?php include 'templates/footer.php'; ?>