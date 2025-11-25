<?php 
session_start();
require_once '../config/database.php';

// 1. CEK LOGIN (WAJIB)
// Jika belum login, tendang ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$userName = $_SESSION['name'] ?? 'Seller';

// 2. CEK DATA TOKO
$stmtShop = $conn->prepare("SELECT * FROM shops WHERE user_id = ?");
$stmtShop->execute([$user_id]);
$shop = $stmtShop->fetch(PDO::FETCH_ASSOC);

// 3. LOGIKA REDIRECT (PENTING)
// Jika user belum punya toko, jangan biarkan masuk dashboard.
// Lempar mereka ke halaman pendaftaran toko di folder users.
if (!$shop) {
    header("Location: ../seller/create_shop.php");
    exit;
}

// --- JIKA SUDAH PUNYA TOKO, LANJUT KE DASHBOARD ---

$is_verified = ($shop['is_verified'] == 1); 
$shop_name = $shop['name'];
$balance = $shop['balance'] ?? 0;

$total_products = 0;
$total_sales = 0;

// 4. AMBIL STATISTIK (Hanya jika toko sudah verified)
if ($is_verified) {
    $shop_id = $shop['id'];
    
    // Hitung Produk
    $stmtProd = $conn->prepare("SELECT COUNT(*) FROM products WHERE shop_id = ?");
    $stmtProd->execute([$shop_id]);
    $total_products = $stmtProd->fetchColumn();

    // Hitung Penjualan (Order Item yg status completed)
    $stmtSales = $conn->prepare("
        SELECT COUNT(oi.id) 
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE p.shop_id = ? AND o.status = 'completed'
    ");
    $stmtSales->execute([$shop_id]);
    $total_sales = $stmtSales->fetchColumn();
}

// Include Template Admin/Seller
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
?>

<div class="flex-1 flex flex-col overflow-hidden bg-orange-50">
    
    <header class="bg-white shadow-sm z-10 h-20 flex items-center justify-between px-6 lg:px-10">
        <button onclick="toggleSidebar()" class="p-2 rounded-md text-orange-600 hover:bg-orange-100 md:hidden focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        <div class="flex flex-col">
            <h2 class="text-xl font-bold text-orange-800">Seller Center</h2>
            <span class="text-xs text-orange-500"><?= htmlspecialchars($shop_name) ?></span>
        </div>

        <div class="flex items-center gap-3">
            <span class="text-sm font-medium text-orange-600">Halo, <?= htmlspecialchars($userName) ?></span>
            <div class="w-8 h-8 bg-orange-900 rounded-full flex items-center justify-center text-white font-bold text-xs">
                <?= substr($userName, 0, 1) ?>
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">

        <!-- ALERT JIKA BELUM VERIFIED -->
        <?php if (!$is_verified): ?>
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 rounded-r-lg shadow-sm mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-lg leading-6 font-bold text-yellow-800">
                            Toko Sedang Ditinjau
                        </h3>
                        <div class="mt-2 text-sm text-yellow-700">
                            <p>Data toko <strong><?= htmlspecialchars($shop_name) ?></strong> sedang diverifikasi Admin. Anda belum bisa upload produk.</p>
                        </div>
                        <div class="mt-4">
                            <a href="pengaturan.php" class="text-sm font-bold text-yellow-800 underline hover:text-yellow-900">
                                Lengkapi Data Toko &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        
        <!-- DASHBOARD STATISTIK (Jika Verified) -->
        <?php else: ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                
                <!-- Card Saldo -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-orange-100 hover:shadow-md transition">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-orange-400 uppercase tracking-wider">Saldo Dompet</p>
                            <h3 class="text-2xl font-bold text-orange-800 mt-1">Rp <?= number_format($balance, 0, ',', '.') ?></h3>
                        </div>
                        <div class="p-2 bg-green-100 text-green-600 rounded-lg">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <a href="keuangan.php" class="text-xs text-orange-600 font-bold mt-4 block hover:underline">Tarik Dana &rarr;</a>
                </div>

                <!-- Card Produk -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-orange-100 hover:shadow-md transition">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-orange-400 uppercase tracking-wider">Total Produk</p>
                            <h3 class="text-2xl font-bold text-orange-800 mt-1"><?= $total_products ?></h3>
                        </div>
                        <div class="p-2 bg-orange-100 text-orange-600 rounded-lg">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                    </div>
                    <a href="produk.php" class="text-xs text-orange-600 font-bold mt-4 block hover:underline">Kelola Produk &rarr;</a>
                </div>

                <!-- Card Penjualan -->
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-orange-100 hover:shadow-md transition">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-orange-400 uppercase tracking-wider">Barang Terjual</p>
                            <h3 class="text-2xl font-bold text-orange-800 mt-1"><?= $total_sales ?></h3>
                        </div>
                        <div class="p-2 bg-purple-100 text-purple-600 rounded-lg">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                        </div>
                    </div>
                    <span class="text-xs text-orange-400 mt-4 block">Total item yang berhasil dikirim</span>
                </div>

            </div>

            <div class="bg-white p-8 rounded-2xl shadow-sm border border-orange-100 text-center">
                <h3 class="text-lg font-bold text-orange-800">Kelola Toko Anda</h3>
                <p class="text-orange-500 text-sm mt-2">Pantau pesanan masuk, update stok, dan atur pengiriman.</p>
                <a href="produk_form.php" class="inline-block mt-4 bg-orange-900 text-white px-6 py-2 rounded-lg font-bold text-sm hover:bg-orange-800 transition">
                    + Tambah Produk Baru
                </a>
            </div>

        <?php endif; ?>

    </main>
</div>

</body>
</html>