<?php
// Mulai session jika belum ada (diperlukan untuk $_SESSION['name'])
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Panggil koneksi DB untuk menghitung pesanan
require_once '../config/database.php';

// Ambil jumlah pesanan baru (yang perlu dikemas)
$stmt_new_orders = $conn->query("
    SELECT COUNT(id) as new_orders 
    FROM orders 
    WHERE status IN ('paid', 'processing')
");
$new_orders_count = $stmt_new_orders->fetch(PDO::FETCH_ASSOC)['new_orders'] ?? 0;

// Ambil nama foto profil dari Session (di-set saat login/update)
$profile_img = $_SESSION['profile_img'] ?? null;
?>
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden md:hidden transition-opacity opacity-0"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-gray-900 text-white transform -translate-x-full transition-transform duration-300 ease-in-out md:translate-x-0 md:static md:inset-0 flex flex-col shadow-2xl font-poppins">
    
    <!-- Logo Area -->
   <div class="flex items-center justify-center h-20 border-b border-gray-800 bg-gray-900 flex-shrink-0">
        <div class="flex items-center gap-3">
            <!-- LOGO IMAGE (Ganti SVG dengan PNG) -->
            <div class="bg-white p-1.5 rounded-full overflow-hidden">
                <img src="../assets/logo.png" alt="Logo" class="w-8 h-8 object-contain">
            </div>
            <h1 class="text-xl font-bold tracking-wide">Miltime<span class="font-light text-gray-400">Store</span></h1>
        </div>
    </div>
    <!-- Navigasi -->
    <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto custom-scrollbar">
        
        <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Main Menu</p>

        <!-- Dashboard -->  
        <a href="index.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            Dashboard
        </a>

        <!-- Manajemen User Dropdown -->
        <?php 
        $isUserPage = basename($_SERVER['PHP_SELF']) == 'users.php' || basename($_SERVER['PHP_SELF']) == 'users_form.php';
        ?>
        <div>
            <button onclick="toggleMenu('submenu-users')" class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-colors duration-200 <?= $isUserPage ? 'text-white bg-gray-800' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                <div class="flex items-center">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <span>Manajemen User</span>
                </div>
                <svg id="icon-submenu-users" class="w-4 h-4 transition-transform duration-200 <?= $isUserPage ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div id="submenu-users" class="<?= $isUserPage ? 'block' : 'hidden' ?> mt-1 space-y-1 pl-12 pr-2">
                <a href="users.php?role=user" class="block px-4 py-2 text-sm rounded-lg transition <?= ($_GET['role'] ?? '') == 'user' ? 'text-white bg-blue-600' : 'text-gray-500 hover:text-white hover:bg-gray-700' ?>">
                    Customer
                </a>
                <a href="users.php?role=staff" class="block px-4 py-2 text-sm rounded-lg transition <?= ($_GET['role'] ?? '') == 'staff' ? 'text-white bg-blue-600' : 'text-gray-500 hover:text-white hover:bg-gray-700' ?>">
                    Staff
                </a>
                <a href="users.php?role=admin" class="block px-4 py-2 text-sm rounded-lg transition <?= ($_GET['role'] ?? '') == 'admin' ? 'text-white bg-blue-600' : 'text-gray-500 hover:text-white hover:bg-gray-700' ?>">
                    Administrator
                </a>
            </div>
        </div>
<a href="penarikan.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'penarikan.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
    Penarikan Dana
</a>
       
<!-- MENU MITRA TOKO -->
<p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2 mt-6">Mitra Seller</p>

<a href="daftar_toko.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'daftar_toko.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
    Daftar Toko
</a>

<a href="validasi_toko.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'validasi_toko.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    Validasi Toko
    <?php if(isset($pendingCount) && $pendingCount > 0): ?>
        <span class="ml-auto bg-red-500 text-white py-0.5 px-2 rounded-full text-xs font-bold animate-pulse"><?= $pendingCount ?></span>
    <?php endif; ?>
</a>

<a href="pengaturan_komisi.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'pengaturan_komisi.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    Komisi & Fee
</a>

        <!-- Data Produk -->
        <a href="produk.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'produk.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            Data Produk
        </a>

        <!-- Pesanan Masuk (Badge Real-time) -->
        <a href="pesanan.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'pesanan.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            Pesanan Masuk
            <?php if ($new_orders_count > 0): ?>
                <span class="ml-auto bg-red-500 text-white py-0.5 px-2 rounded-full text-xs font-bold">
                    <?= $new_orders_count ?>
                </span>
            <?php endif; ?>
        </a>

        <!-- Laporan -->
        <a href="laporan.php" class="flex items-center px-4 py-3 rounded-xl transition-colors duration-200 <?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'bg-white text-gray-900 font-semibold shadow-md' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
            Laporan
        </a>
        
    </nav>

    <!-- Profile Card (Dengan Foto Asli) -->
    <div class="p-4 border-t border-gray-800 bg-gray-900">
        <div class="relative" id="profileDropdownContainer">
            
            <div id="profileMenu" class="hidden absolute bottom-full left-0 w-full mb-3 bg-gray-800 border border-gray-700 rounded-xl shadow-xl overflow-hidden transform transition-all duration-200 origin-bottom">
                <a href="profil.php" class="flex items-center px-4 py-3 text-sm text-gray-300 hover:bg-gray-700 hover:text-white transition">
                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    Edit Profile
                </a>
                <div class="border-t border-gray-700"></div>
                <a href="../auth/logout.php" class="flex items-center px-4 py-3 text-sm text-red-400 hover:bg-gray-700 hover:text-red-300 transition">
                    <svg class="w-4 h-4 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    Logout
                </a>
            </div>

            <button onclick="toggleProfileMenu()" class="flex items-center w-full p-2 rounded-xl hover:bg-gray-800 transition-colors group focus:outline-none">
                <div class="relative">
                    <?php if ($profile_img): ?>
                        <!-- Tampilkan Foto Profil jika ada -->
                        <img src="../assets/images/profiles/<?= htmlspecialchars($profile_img) ?>" 
                             alt="Avatar" class="w-10 h-10 rounded-full border border-gray-600 object-cover">
                    <?php else: ?>
                        <!-- Fallback ke UI Avatars jika tidak ada foto -->
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['name'] ?? 'Admin') ?>&background=374151&color=fff&bold=true" 
                             alt="Avatar" class="w-10 h-10 rounded-full border border-gray-600">
                    <?php endif; ?>
                    <span class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-gray-900 rounded-full"></span>
                </div>
                
                <div class="ml-3 text-left flex-1">
                    <p class="text-sm font-bold text-white group-hover:text-blue-400 transition"><?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?></p>
                    <p class="text-xs text-gray-500">Super Admin</p>
                </div>

                <svg id="chevronIcon" class="w-4 h-4 text-gray-500 group-hover:text-white transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path>
                </svg>
            </button>
        </div>
    </div>
</aside>

<!-- Script Dropdown (Sertakan toggleMenu) -->
<script>
    function toggleProfileMenu() {
        const menu = document.getElementById('profileMenu');
        const chevron = document.getElementById('chevronIcon');
        menu.classList.toggle('hidden');
        if (menu.classList.contains('hidden')) {
            chevron.style.transform = 'rotate(0deg)';
        } else {
            chevron.style.transform = 'rotate(180deg)';
        }
    }
    
    function toggleMenu(id) {
        const menu = document.getElementById(id);
        const icon = document.getElementById('icon-' + id);
        if (menu.classList.contains('hidden')) {
            menu.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            menu.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }

    document.addEventListener('click', function(event) {
        const container = document.getElementById('profileDropdownContainer');
        const menu = document.getElementById('profileMenu');
        const chevron = document.getElementById('chevronIcon');
        if (container && !container.contains(event.target)) {
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                chevron.style.transform = 'rotate(0deg)';
            }
        }
    });
</script>