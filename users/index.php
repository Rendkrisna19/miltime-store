<?php
session_start();
require_once '../config/database.php';


$search = $_GET['q'] ?? '';

// Query mengambil Produk + Nama Toko + Kota
// Note: Saya tambahkan s.city_id sesuai kode asli Anda
$sql = "SELECT p.*, s.name AS shop_name, s.slug AS shop_slug, s.city_id 
        FROM products p 
        LEFT JOIN shops s ON p.shop_id = s.id 
        WHERE p.is_active = 1";

$params = [];

if ($search) {
    $sql .= " AND p.name LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC LIMIT 18"; 
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatRupiah($angka) {
    return "Rp" . number_format($angka, 0, ',', '.');
}

// Fungsi Helper Terjual
function formatTerjual($count) {
    if ($count > 1000) {
        return number_format($count / 1000, 1, ',', '.') . 'RB+ Terjual';
    }
    return $count . ' Terjual';
}

$cartCount = count($_SESSION['cart'] ?? []);
$isLoggedIn = isset($_SESSION['user_id']);
$userName = isset($_SESSION['name']) ? explode(' ', $_SESSION['name'])[0] : 'Akun';
$userProfileImg = $_SESSION['profile_img'] ?? null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Miltime Store - Jual Beli Online Terlengkap</title>
    <link rel="icon" type="image/png" href="../assets/logo.png" sizes="32x32">
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Roboto', 'Helvetica Neue', 'Helvetica', 'Arial', 'sans-serif'],
                    },
                    colors: {
                        shopee: {
                            primary: '#ee4d2d', // Orange Asli Shopee
                            dark: '#d73211',
                            bg: '#f5f5f5',
                            yellow: '#f69113', 
                        }
                    },
                    boxShadow: {
                        'floating': '0 2px 10px rgba(0,0,0,0.1)'
                    }
                }
            }
        }
    </script>
    <style>
        /* Hide Scrollbar */
        .hide-scroll::-webkit-scrollbar { display: none; }
        .hide-scroll { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Line Clamp Fix */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Fix Dropdown Flickering (Jembatan Transparan) */
        .dropdown-bridge::before {
            content: "";
            position: absolute;
            top: -10px; 
            left: 0;
            width: 100%;
            height: 20px;
            background: transparent;
        }
        
        body { background-color: #f5f5f5; }
    </style>
</head>

<body class="text-gray-800 font-sans flex flex-col min-h-screen pb-[60px] md:pb-0">

    <header class="hidden md:block fixed w-full z-50 top-0 bg-gradient-to-b from-[#f53d2d] to-[#f63]">
        <div class="container mx-auto px-4 max-w-[1200px] h-9 flex justify-between items-center text-white text-xs font-light">
            <div class="flex gap-4">
                <a href="../seller/index.php" class="hover:opacity-80">Seller Centre</a>
                <span class="border-r border-white/40"></span>
                <a href="#" class="hover:opacity-80">Download</a>
                <span class="border-r border-white/40"></span>
                <div class="flex gap-2">
                    <span>Ikuti kami di</span>
                    <i class="bi bi-facebook"></i>
                    <i class="bi bi-instagram"></i>
                </div>
            </div>
            <div class="flex gap-4 items-center font-medium">
                <a href="#" class="flex items-center gap-1 hover:opacity-80"><i class="bi bi-bell"></i> Notifikasi</a>
                <a href="#" class="flex items-center gap-1 hover:opacity-80"><i class="bi bi-question-circle"></i> Bantuan</a>
                
                <?php if ($isLoggedIn): ?>
                    <div class="relative group cursor-pointer ml-2">
                        <div class="flex items-center gap-2 py-2">
                            <?php if ($userProfileImg): ?>
                                <img src="../assets/images/profiles/<?= htmlspecialchars($userProfileImg) ?>" class="w-5 h-5 rounded-full border border-white/50">
                            <?php else: ?>
                                <div class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center"><i class="bi bi-person-fill"></i></div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars($userName) ?></span>
                        </div>
                        
                        <div class="absolute right-0 top-full w-40 bg-white shadow-lg rounded text-gray-800 text-sm hidden group-hover:block dropdown-bridge z-50 animate-fade-in border border-gray-100">
                            <a href="profile.php" class="block px-4 py-2 hover:bg-gray-100 hover:text-shopee-primary">Akun Saya</a>
                            <a href="history.php" class="block px-4 py-2 hover:bg-gray-100 hover:text-shopee-primary">Pesanan Saya</a>
                            <a href="../auth/logout.php" class="block px-4 py-2 hover:bg-gray-100 text-shopee-primary">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <span class="border-r border-white/40 h-4 mx-1"></span>
                    <a href="../auth/register.php" class="font-bold hover:opacity-80">Daftar</a>
                    <span class="border-r border-white/40 h-4 mx-1"></span>
                    <a href="../auth/login.php" class="font-bold hover:opacity-80">Log In</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="container mx-auto px-4 max-w-[1200px] py-4 flex items-center gap-10">
            <a href="index.php" class="flex items-end gap-1 text-white no-underline group">
                <i class="bi bi-bag-check-fill text-4xl"></i>
                <div class="flex flex-col leading-none">
                    <span class="text-3xl font-bold tracking-tighter">Miltime</span>
                    <span class="text-[10px] tracking-widest opacity-90">STORE</span>
                </div>
            </a>

            <div class="flex-grow relative">
                <form action="" method="GET" class="bg-white rounded-sm p-1 flex shadow-sm">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" 
                           class="flex-grow px-3 py-2 outline-none text-sm text-gray-800" 
                           placeholder="Cari produk di Miltime Store...">
                    <button type="submit" class="bg-shopee-primary hover:bg-shopee-dark text-white px-6 py-2 rounded-sm transition">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
                <div class="absolute top-full left-0 mt-2 flex gap-3 text-xs text-white/90 overflow-hidden w-full whitespace-nowrap">
                    <a href="#" class="hover:underline">Baju Wanita</a>
                    <a href="#" class="hover:underline">Kemeja Pria</a>
                    <a href="#" class="hover:underline">Tas Selempang</a>
                    <a href="#" class="hover:underline">Sepatu Sekolah</a>
                </div>
            </div>

            <a href="checkout.php" class="relative text-white text-2xl px-4">
                <i class="bi bi-cart"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="absolute top-0 right-2 bg-white text-shopee-primary text-[10px] border border-shopee-primary font-bold rounded-full px-1.5 min-w-[20px] text-center">
                        <?= $cartCount ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <header class="md:hidden fixed top-0 w-full z-50 bg-gradient-to-r from-[#ee4d2d] to-[#ff7337] shadow-sm pb-1">
        <div class="flex items-center px-3 pt-3 pb-2 gap-3">
            <div class="flex-grow bg-white rounded-sm flex items-center px-2 py-1.5">
                <i class="bi bi-search text-gray-400 text-sm"></i>
                <form action="" method="GET" class="w-full">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" 
                           class="w-full ml-2 text-sm outline-none text-shopee-primary font-medium" 
                           placeholder="Cari di Miltime Store">
                </form>
                <i class="bi bi-camera text-gray-400 text-lg ml-2"></i>
            </div>
            
            <a href="checkout.php" class="relative text-white">
                <i class="bi bi-cart text-2xl"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="absolute -top-1 -right-1 bg-shopee-primary text-white border border-white text-[9px] font-bold rounded-full h-4 w-4 flex items-center justify-center">
                        <?= $cartCount > 9 ? '9+' : $cartCount ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="#" class="text-white">
                <i class="bi bi-chat-dots text-2xl"></i>
            </a>
        </div>
    </header>

    <main class="flex-grow pt-[70px] md:pt-[130px] pb-4 container mx-auto md:px-4 max-w-[1200px]">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mb-4 px-0 md:px-0">
            <div class="md:col-span-2 relative group cursor-pointer bg-gray-200">
                <img src="https://images.unsplash.com/photo-1603532648955-039310d9ed75?q=80&w=800&auto=format&fit=crop" alt="Banner 1" class="w-full h-40 md:h-[300px] object-cover md:rounded-sm">
                <div class="absolute bottom-3 left-1/2 transform -translate-x-1/2 flex gap-1.5">
                    <div class="w-2 h-2 rounded-full bg-white opacity-100"></div>
                    <div class="w-2 h-2 rounded-full bg-white opacity-50"></div>
                    <div class="w-2 h-2 rounded-full bg-white opacity-50"></div>
                </div>
            </div>
            
            <div class="hidden md:flex flex-col gap-2">
                <div class="h-1/2 bg-gray-200 rounded-sm overflow-hidden relative">
                     <img src="https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=400&q=80" class="w-full h-full object-cover">
                     <div class="absolute top-2 right-2 bg-yellow-400 text-xs font-bold px-2 py-0.5 rounded">VOUCHER</div>
                </div>
                <div class="h-1/2 bg-orange-100 rounded-sm overflow-hidden flex items-center justify-center border border-orange-200">
                    <div class="text-center">
                         <p class="font-bold text-shopee-primary">Klaim Voucher</p>
                         <p class="text-xs text-gray-600">Diskon 50%</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white md:rounded-sm shadow-sm p-4 mb-4 overflow-x-auto hide-scroll whitespace-nowrap md:whitespace-normal">
            <div class="flex md:grid md:grid-cols-10 gap-4 md:gap-6 min-w-max md:min-w-0 justify-between px-2">
                <?php 
                $menus = [
                    ['icon' => 'bi-truck', 'color' => 'bg-blue-500', 'label' => 'Gratis Ongkir'],
                    ['icon' => 'bi-phone', 'color' => 'bg-green-500', 'label' => 'Pulsa & Tagihan'],
                    ['icon' => 'bi-basket', 'color' => 'bg-orange-500', 'label' => 'Supermarket'],
                    ['icon' => 'bi-controller', 'color' => 'bg-purple-500', 'label' => 'Hobi & Game'],
                    ['icon' => 'bi-cash-coin', 'color' => 'bg-yellow-500', 'label' => 'Keuangan'],
                    ['icon' => 'bi-shop', 'color' => 'bg-red-500', 'label' => 'Miltime Mall'],
                    ['icon' => 'bi-tag', 'color' => 'bg-indigo-500', 'label' => 'Promo'],
                    ['icon' => 'bi-gift', 'color' => 'bg-pink-500', 'label' => 'Hadiah'],
                    ['icon' => 'bi-watch', 'color' => 'bg-teal-500', 'label' => 'Fashion'],
                    ['icon' => 'bi-grid', 'color' => 'bg-gray-400', 'label' => 'Lihat Semua'],
                ];
                foreach($menus as $menu): ?>
                <div class="flex flex-col items-center gap-1.5 w-16 md:w-auto flex-shrink-0 cursor-pointer hover:opacity-90">
                    <div class="w-10 h-10 md:w-12 md:h-12 rounded-xl border border-gray-100 shadow-sm flex items-center justify-center text-white text-lg md:text-2xl <?= $menu['color'] ?>">
                        <i class="<?= $menu['icon'] ?>"></i>
                    </div>
                    <span class="text-[10px] md:text-xs text-center text-gray-700 leading-tight whitespace-normal w-16 md:w-20 line-clamp-2"><?= $menu['label'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="sticky top-[58px] md:top-[120px] z-30 bg-white py-3 border-b-4 border-gray-100 shadow-sm md:shadow-none md:border-b-4 md:border-shopee-primary mb-2 md:mb-4 px-4">
            <h2 class="text-shopee-primary font-bold text-sm md:text-lg uppercase tracking-wide">
                <i class="bi bi-fire"></i> REKOMENDASI
            </h2>
        </div>

        <?php if (count($products) > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-2 md:gap-2.5 px-2 md:px-0">
                
                <?php foreach ($products as $row): 
                    // --- LOGIKA TAMPILAN PER PRODUK (DARI KODE ANDA) ---
                    $randomSold = rand(5, 5200); // Random karena tidak ada kolom sold real di query Anda
                    $formattedSold = formatTerjual($randomSold);
                    $randomRating = rand(40, 50) / 10;
                    // Fallback lokasi
                    $location = isset($row['city_name']) ? $row['city_name'] : 'Jakarta Pusat'; 
                ?>
                
                    <a href="product-detail.php?slug=<?= $row['slug'] ?>" class="bg-white border border-transparent hover:border-shopee-primary hover:shadow-floating transition duration-200 flex flex-col h-full rounded-sm overflow-hidden relative group">
                        
                        <div class="relative w-full pt-[100%] bg-gray-100">
                            <img src="<?= $row['image'] ? '../assets/images/' . $row['image'] : 'https://via.placeholder.com/300x300?text=No+Image' ?>" 
                                 alt="<?= htmlspecialchars($row['name']) ?>"
                                 class="absolute inset-0 w-full h-full object-cover transition group-hover:opacity-95">
                            
                            <?php if($randomRating >= 4.8): ?>
                            <div class="absolute top-2 left-[-4px] bg-shopee-primary text-white text-[10px] px-2 py-0.5 rounded-r-sm shadow-md font-medium">
                                Star+
                                <div class="absolute left-0 bottom-[-4px] border-l-4 border-l-transparent border-t-4 border-t-shopee-dark"></div>
                            </div>
                            <?php endif; ?>

                            <?php if ($row['sale_price']): ?>
                                <div class="absolute top-0 right-0 bg-yellow-300 text-shopee-primary w-9 h-10 flex flex-col items-center justify-center text-[10px] font-bold leading-none px-1">
                                    <span><?= number_format((($row['price'] - $row['sale_price']) / $row['price']) * 100, 0) ?>%</span>
                                    <span class="text-white uppercase font-semibold text-[9px]">OFF</span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="absolute bottom-0 left-0 w-full bg-black/10 h-6"></div>
                            <img src="https://deo.shopeemobile.com/shopee/shopee-pcmall-live-sg/productdetailspage/4c26a57582b1c60d7045.png" class="absolute bottom-0 left-0 h-6 w-full object-contain object-left p-1" alt="Overlay">
                        </div>

                        <div class="p-2 flex flex-col flex-grow">
                            <h3 class="text-xs md:text-sm text-gray-800 line-clamp-2 min-h-[34px] mb-1 leading-relaxed">
                                <?= htmlspecialchars($row['name']) ?>
                            </h3>

                            <div class="flex gap-1 mb-2">
                                <span class="border border-shopee-primary text-shopee-primary text-[9px] px-1 h-4 flex items-center">Grosir</span>
                                <span class="bg-green-500 text-white text-[9px] px-1 h-4 flex items-center rounded-sm">COD</span>
                            </div>

                            <div class="mt-auto">
                                <?php if ($row['sale_price']): ?>
                                    <div class="flex flex-col md:flex-row md:items-baseline md:gap-1">
                                        <span class="text-[10px] text-gray-400 line-through decoration-gray-400"><?= formatRupiah($row['price']) ?></span>
                                        <span class="text-sm md:text-base font-bold text-shopee-primary"><?= formatRupiah($row['sale_price']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-sm md:text-base font-bold text-shopee-primary"><?= formatRupiah($row['price']) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center gap-2 mt-2 text-[10px] text-gray-500">
                                <div class="flex items-center text-shopee-yellow">
                                    <i class="bi bi-star-fill text-[8px] mr-[1px]"></i>
                                    <span><?= $randomRating ?></span>
                                </div>
                                <div class="w-[1px] h-2 bg-gray-300"></div>
                                <span><?= $formattedSold ?></span>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-[10px] text-gray-400">
                                <span class="truncate max-w-[70%]">
                                    <?php if (!empty($row['shop_name'])): ?>
                                        <i class="bi bi-shop"></i> <?= htmlspecialchars($row['shop_name']) ?>
                                    <?php else: ?>
                                        Miltime Offc.
                                    <?php endif; ?>
                                </span>
                                <span class="truncate"><?= $location ?></span>
                            </div>
                        </div>
                        
                        <div class="absolute bottom-0 left-0 w-full bg-shopee-primary text-white text-center py-2 text-sm opacity-0 group-hover:opacity-100 transition duration-200 hidden md:block cursor-pointer add-to-cart-btn z-20" data-id="<?= $row['id'] ?>">
                            <i class="bi bi-cart-plus"></i> Masukkan Keranjang
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-8 text-center pb-8">
                <button class="bg-white border border-gray-300 text-gray-600 px-16 py-2 rounded hover:bg-gray-50 text-sm transition">
                    Lihat Lainnya
                </button>
            </div>
        <?php else: ?>
            <div class="bg-white p-12 text-center rounded shadow-sm">
                <img src="https://deo.shopeemobile.com/shopee/shopee-pcmall-live-sg/assets/a60759ad1dabe909c46a817ecbf71878.png" class="w-32 mx-auto mb-4 opacity-50">
                <p class="text-gray-500">Produk tidak ditemukan.</p>
            </div>
        <?php endif; ?>

    </main>

    <nav class="md:hidden fixed bottom-0 w-full bg-white border-t border-gray-200 z-50 flex justify-around items-center pb-1 pt-2 safe-area-bottom">
        <a href="index.php" class="flex flex-col items-center gap-0.5 text-shopee-primary w-1/5">
            <i class="bi bi-house-door-fill text-xl"></i>
            <span class="text-[10px] font-medium">Beranda</span>
        </a>
        <a href="#" class="flex flex-col items-center gap-0.5 text-gray-400 w-1/5 hover:text-shopee-primary">
            <i class="bi bi-camera-video text-xl"></i>
            <span class="text-[10px]">Live</span>
        </a>
        <a href="#" class="flex flex-col items-center gap-0.5 text-gray-400 w-1/5 hover:text-shopee-primary">
            <i class="bi bi-play-circle text-xl"></i>
            <span class="text-[10px]">Video</span>
        </a>
        <a href="#" class="flex flex-col items-center gap-0.5 text-gray-400 w-1/5 hover:text-shopee-primary relative">
            <i class="bi bi-bell text-xl"></i>
            <span class="text-[10px]">Notifikasi</span>
            <span class="absolute top-0 right-4 w-2 h-2 bg-shopee-primary rounded-full border border-white"></span>
        </a>
        <a href="profile.php" class="flex flex-col items-center gap-0.5 text-gray-400 w-1/5 hover:text-shopee-primary">
            <i class="bi bi-person text-xl"></i>
            <span class="text-[10px]">Saya</span>
        </a>
    </nav>

    <footer class="hidden md:block bg-white border-t-4 border-shopee-primary mt-auto text-gray-600 text-sm">
        <div class="container mx-auto px-4 py-10 max-w-[1200px]">
            <div class="grid grid-cols-4 gap-8">
                <div>
                    <h4 class="font-bold text-gray-800 mb-4 uppercase text-xs">Layanan Pelanggan</h4>
                    <ul class="space-y-2 text-xs text-gray-500">
                        <li><a href="#" class="hover:text-shopee-primary">Bantuan</a></li>
                        <li><a href="#" class="hover:text-shopee-primary">Metode Pembayaran</a></li>
                        <li><a href="#" class="hover:text-shopee-primary">Garansi Miltime</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 mb-4 uppercase text-xs">Jelajahi Miltime</h4>
                    <ul class="space-y-2 text-xs text-gray-500">
                        <li><a href="#" class="hover:text-shopee-primary">Tentang Kami</a></li>
                        <li><a href="#" class="hover:text-shopee-primary">Kebijakan Privasi</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 mb-4 uppercase text-xs">Pembayaran</h4>
                    <div class="flex gap-2 flex-wrap">
                        <div class="h-6 border px-2 py-1 rounded text-xs font-bold flex items-center">BCA</div>
                        <div class="h-6 border px-2 py-1 rounded text-xs font-bold flex items-center">MANDIRI</div>
                        <div class="h-6 border px-2 py-1 rounded text-xs font-bold flex items-center">XENDIT</div>
                    </div>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 mb-4 uppercase text-xs">Ikuti Kami</h4>
                    <div class="flex gap-4">
                        <i class="bi bi-facebook text-2xl text-gray-400"></i>
                        <i class="bi bi-instagram text-2xl text-gray-400"></i>
                    </div>
                </div>
            </div>
            <div class="border-t mt-10 pt-6 text-center text-xs text-gray-400">
                &copy; 2024 - 2025 Miltime Store. Hak Cipta Dilindungi.
            </div>
        </div>
    </footer>

    <div id="cart-toast" class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-black/70 text-white px-6 py-4 rounded-lg flex flex-col items-center z-[100] hidden transition-opacity duration-300">
        <i class="bi bi-check-circle-fill text-4xl text-green-400 mb-2"></i>
        <span class="font-medium">Dimasukkan ke Keranjang</span>
    </div>

    <script>
        // --- CART LOGIC (TETAP SAMA) ---
        const cartButtons = document.querySelectorAll('.add-to-cart-btn');
        const cartToast = document.getElementById('cart-toast');

        cartButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.dataset.id;
                
                // Fetch API
                fetch('../api/cart_manager.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', product_id: productId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Tampilkan Toast
                        cartToast.classList.remove('hidden');
                        cartToast.classList.add('flex');
                        setTimeout(() => {
                            cartToast.classList.add('hidden');
                            cartToast.classList.remove('flex');
                            location.reload(); 
                        }, 1000);
                    } else {
                        alert('Gagal: ' + data.message);
                    }
                })
                .catch(err => console.error(err));
            });
        });
    </script>
</body>
</html>