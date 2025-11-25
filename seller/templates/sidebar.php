<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">

<style>
    /* Paksa seluruh sidebar menggunakan font Poppins */
    #sidebar {
        font-family: 'Poppins', sans-serif;
    }
    
    /* Scrollbar halus */
    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background-color: #e5e7eb;
        border-radius: 10px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background-color: #ee4d2d;
    }
</style>

<div id="sidebarOverlay" class="fixed inset-0 bg-black/40 z-40 hidden transition-opacity opacity-0 backdrop-blur-sm" onclick="toggleSidebar()"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-2xl transform -translate-x-full transition-transform duration-300 ease-out md:translate-x-0 md:static md:inset-0 flex flex-col border-r border-gray-100">
    
    <div class="h-16 flex items-center gap-3 px-6 border-b border-gray-100 flex-shrink-0 bg-white">
        <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-[#ee4d2d] text-white shadow-md shadow-orange-200">
            <i class="ri-shopping-bag-3-fill text-xl"></i>
        </div>
        <div class="leading-none">
            <h1 class="font-bold text-lg text-[#ee4d2d] tracking-tight">Seller Centre</h1>
            <span class="text-[10px] text-gray-400 font-medium tracking-wider uppercase">Kelola Toko</span>
        </div>
    </div>

    <div class="px-5 py-6 bg-[#fffdfc] border-b border-dashed border-gray-200">
        <div class="flex items-center gap-3">
            <div class="relative">
                <div class="w-12 h-12 rounded-full border-2 border-white shadow-sm overflow-hidden bg-gray-50 ring-2 ring-[#ee4d2d]/10">
                    <?php if(!empty($shop_logo)): ?>
                        <img src="../assets/images/shops/<?= $shop_logo ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-[#fef6f5] text-[#ee4d2d] font-bold text-xl">
                            <?= strtoupper(substr($shop_name ?? 'M', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if($is_verified): ?>
                    <div class="absolute -bottom-1 -right-1 bg-[#ee4d2d] text-white text-[10px] w-5 h-5 flex items-center justify-center rounded-full border-2 border-white shadow-sm" title="Terverifikasi">
                        <i class="ri-check-line font-bold"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-gray-800 truncate leading-tight mb-1"><?= htmlspecialchars($shop_name ?? 'Nama Toko') ?></h3>
                <div class="flex items-center gap-1.5">
                    <span class="flex h-2 w-2">
                      <span class="animate-ping absolute inline-flex h-2 w-2 rounded-full opacity-75 <?= $is_verified ? 'bg-green-400' : 'bg-gray-400' ?>"></span>
                      <span class="relative inline-flex rounded-full h-2 w-2 <?= $is_verified ? 'bg-green-500' : 'bg-gray-400' ?>"></span>
                    </span>
                    <p class="text-[10px] font-medium text-gray-500 truncate"><?= $is_verified ? 'Verified Merchant' : 'Menunggu Verifikasi' ?></p>
                </div>
            </div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto py-5 px-3 custom-scrollbar space-y-1">
        
        <?php 
            /**
             * Helper Function: Render Menu Item
             * Otomatis memilih icon Fill (jika aktif) atau Line (jika tidak)
             */
            function renderMenu($link, $label, $iconName, $verified) {
                $current_page = basename($_SERVER['PHP_SELF']);
                $isActive = ($current_page == $link);
                $isDisabled = !$verified && $link != 'index.php' && $link != 'pengaturan.php';
                
                // URL Handling
                $href = $isDisabled ? '#' : $link;
                
                // Styling Classes
                $baseClass = "group flex items-center gap-3 px-4 py-3 text-sm font-medium rounded-lg transition-all duration-200 select-none";
                
                if ($isDisabled) {
                    $styleClass = "text-gray-300 cursor-not-allowed opacity-60";
                    $iconType = "-line"; // Icon garis untuk disabled
                } elseif ($isActive) {
                    $styleClass = "bg-[#fef6f5] text-[#ee4d2d]";
                    $iconType = "-fill"; // Icon solid untuk active
                } else {
                    $styleClass = "text-gray-500 hover:bg-gray-50 hover:text-[#ee4d2d]";
                    $iconType = "-line"; // Icon garis untuk inactive
                }

                // Render HTML
                echo "<a href='$href' class='$baseClass $styleClass'>";
                    // Icon logic: Nama icon + tipe (fill/line)
                    echo "<i class='text-lg leading-none ri-{$iconName}{$iconType} " . ($isActive ? "" : "text-gray-400 group-hover:text-[#ee4d2d]") . "'></i>";
                    echo "<span>$label</span>";
                    
                    // Indikator panah kecil jika aktif (opsional, pemanis)
                    if ($isActive) {
                        echo "<i class='ri-arrow-right-s-line ml-auto text-lg opacity-50'></i>";
                    }
                echo "</a>";
            }
        ?>

        <div class="px-4 mb-2 mt-1">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Utama</span>
        </div>
        
        <?php renderMenu('index.php', 'Dashboard', 'dashboard-3', true); ?>
        <?php renderMenu('pengaturan.php', 'Pengaturan Toko', 'store-2', true); ?>

        <div class="px-4 mb-2 mt-6">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Penjualan</span>
        </div>

        <?php renderMenu('pesanan.php', 'Pesanan Saya', 'file-list-3', $is_verified); ?>
        <?php renderMenu('pengembalian.php', 'Pengembalian', 'refund-2', $is_verified); ?>

        <div class="px-4 mb-2 mt-6">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Produk</span>
        </div>

        <?php renderMenu('produk.php', 'Produk Saya', 'box-3', $is_verified); ?>
        <?php renderMenu('produk_form.php', 'Tambah Produk', 'add-box', $is_verified); ?>

        <div class="px-4 mb-2 mt-6">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Keuangan</span>
        </div>

        <?php renderMenu('keuangan.php', 'Saldo Penjual', 'wallet-3', $is_verified); ?>
        <?php renderMenu('laporan.php', 'Laporan Saya', 'pie-chart-2', $is_verified); ?>

    </nav>

    <div class="p-4 border-t border-gray-100">
        <a href="../users/index.php" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-gray-500 hover:text-[#ee4d2d] hover:bg-gray-50 rounded-lg transition mb-1 group">
            <i class="ri-arrow-left-circle-line text-lg group-hover:text-[#ee4d2d]"></i>
            Kembali Belanja
        </a>
        <a href="../auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-red-500 hover:bg-red-50 rounded-lg transition group">
            <i class="ri-logout-box-line text-lg group-hover:text-red-600"></i>
            Logout
        </a>
    </div>
</aside>

<script>
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        if (sidebarOverlay.classList.contains('hidden')) {
            sidebarOverlay.classList.remove('hidden');
            setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
        } else {
            sidebarOverlay.classList.add('opacity-0');
            setTimeout(() => sidebarOverlay.classList.add('hidden'), 300);
        }
    }
</script>