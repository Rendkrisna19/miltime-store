<?php 
// 1. Include Header dari folder Admin (Path mundur satu langkah '../')
include '../admin/templates/header.php'; 

// 2. Include Sidebar dari folder Admin
include '../admin/templates/sidebar.php'; 

// 3. Koneksi Database
require_once '../config/database.php';

// --- DATA REAL-TIME KHUSUS STAFF ---
// (Biasanya staff fokus pada order yang perlu diproses hari ini)

// Order Baru (Perlu Dikemas)
$stmt_processing = $conn->query("SELECT COUNT(id) as total FROM orders WHERE status = 'processing'");
$processing_count = $stmt_processing->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Order Siap Kirim (Sudah di-packing tapi belum input resi - Opsional logic)
$stmt_paid = $conn->query("SELECT COUNT(id) as total FROM orders WHERE status = 'paid'");
$paid_count = $stmt_paid->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Total Produk Aktif
$stmt_products = $conn->query("SELECT COUNT(id) as total FROM products WHERE is_active = 1");
$product_count = $stmt_products->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// List Pesanan Perlu Segera Dikirim (Priority Task)
$stmt_priority = $conn->query("
    SELECT o.*, u.name as customer_name 
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.status IN ('paid', 'processing')
    ORDER BY o.created_at ASC 
    LIMIT 5
");
$tasks = $stmt_priority->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- KONTEN UTAMA STAFF -->
<div class="flex-1 flex flex-col overflow-hidden">
    
    <!-- Top Bar (Sama seperti Admin tapi judul beda) -->
    <header class="bg-white shadow-sm z-10 h-20 flex items-center justify-between px-6 lg:px-10">
        <button id="sidebarToggle" class="p-2 rounded-md text-gray-600 hover:bg-gray-100 md:hidden focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        <div class="flex flex-col">
            <h2 class="text-xl font-bold text-gray-800">Staff Area</h2>
            <p class="text-sm text-gray-500">Semangat bekerja, <?= htmlspecialchars($_SESSION['name']) ?> 💪</p>
        </div>

        <!-- Profile Area (Sama) -->
        <div class="flex items-center gap-4">
             <div class="flex items-center gap-3 pl-4 border-l">
                <?php if (isset($_SESSION['profile_img']) && $_SESSION['profile_img']): ?>
                    <img src="../assets/images/profiles/<?= htmlspecialchars($_SESSION['profile_img']) ?>" alt="Staff" class="w-10 h-10 rounded-full shadow-sm object-cover">
                <?php else: ?>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['name']) ?>&background=111827&color=fff" alt="Staff" class="w-10 h-10 rounded-full shadow-sm">
                <?php endif; ?>
                <div class="hidden md:block text-right">
                    <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($_SESSION['name']) ?></p>
                    <p class="text-xs text-gray-500 capitalize"><?= $_SESSION['role'] ?></p>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6 lg:p-10">
        
        <!-- INFO CARD OPERASIONAL -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            
            <!-- Card: Perlu Dikemas -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition border-l-4 border-l-blue-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Perlu Dikemas</h3>
                    <span class="p-2 bg-blue-100 text-blue-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                    </span>
                </div>
                <p class="text-3xl font-bold text-gray-800"><?= $processing_count ?></p>
                <p class="text-xs text-gray-400 mt-2">Pesanan sudah dibayar</p>
            </div>

            <!-- Card: Menunggu Pembayaran -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition border-l-4 border-l-yellow-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Pembayaran Baru Masuk</h3>
                    <span class="p-2 bg-yellow-100 text-yellow-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                </div>
                <p class="text-3xl font-bold text-gray-800"><?= $paid_count ?></p>
                <p class="text-xs text-gray-400 mt-2">Verifikasi segera</p>
            </div>

            <!-- Card: Stok Produk -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition border-l-4 border-l-green-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-gray-500 text-sm font-medium">Total Produk Aktif</h3>
                    <span class="p-2 bg-green-100 text-green-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                    </span>
                </div>
                <p class="text-3xl font-bold text-gray-800"><?= $product_count ?></p>
                <p class="text-xs text-gray-400 mt-2">Item siap jual</p>
            </div>
        </div>

        <!-- TODO LIST (Pesanan Prioritas) -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800">Tugas Pengiriman (Prioritas)</h3>
                <a href="pesanan.php" class="text-sm text-blue-600 font-medium hover:underline">Lihat Semua Pesanan</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                        <tr>
                            <th class="px-6 py-4">Invoice</th>
                            <th class="px-6 py-4">Kurir</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(empty($tasks)): ?>
                            <tr><td colspan="4" class="p-6 text-center text-gray-400">Tidak ada tugas pengiriman saat ini. Bagus!</td></tr>
                        <?php else: ?>
                            <?php foreach($tasks as $task): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-bold"><?= $task['invoice_number'] ?></td>
                                <td class="px-6 py-4 uppercase"><?= $task['courier'] ?> - <?= $task['service'] ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-700 rounded-full text-xs font-bold">
                                        <?= strtoupper($task['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="pesanan_detail.php?id=<?= $task['id'] ?>" class="text-blue-600 hover:underline font-medium">Proses</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- Gunakan Footer Admin juga -->
<?php include '../admin/templates/footer.php'; ?>