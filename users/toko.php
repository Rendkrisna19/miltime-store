<?php
session_start();
require_once '../config/database.php';

// 1. Ambil ID Toko dari URL
$shop_id = $_GET['id'] ?? 0;

if (!$shop_id) {
    header("Location: index.php");
    exit;
}

// 2. Ambil Data Toko
$stmtShop = $conn->prepare("SELECT s.*, u.name as owner_name 
                            FROM shops s 
                            JOIN users u ON s.user_id = u.id 
                            WHERE s.id = ? AND s.is_verified = 1");
$stmtShop->execute([$shop_id]);
$shop = $stmtShop->fetch(PDO::FETCH_ASSOC);

// Jika toko tidak ditemukan atau belum verified
if (!$shop) {
    echo "<script>alert('Toko tidak ditemukan atau sedang dinonaktifkan.'); window.location='index.php';</script>";
    exit;
}

// 3. Ambil Produk Toko Ini
$search = $_GET['q'] ?? '';
$sqlProd = "SELECT * FROM products WHERE shop_id = ? AND is_active = 1";
$paramsProd = [$shop_id];

if ($search) {
    $sqlProd .= " AND name LIKE ?";
    $paramsProd[] = "%$search%";
}

$sqlProd .= " ORDER BY created_at DESC";
$stmtProd = $conn->prepare($sqlProd);
$stmtProd->execute($paramsProd);
$products = $stmtProd->fetchAll(PDO::FETCH_ASSOC);

// Hitung Total Produk & Rating (Dummy Rating)
$total_products_count = count($products);
$shop_rating = 4.8; // Nanti bisa diganti query rata-rata review
$join_date = date('M Y', strtotime($shop['created_at']));

// Helper Rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

$cartCount = count($_SESSION['cart'] ?? []);
$userInitials = isset($_SESSION['name']) ? strtoupper(substr($_SESSION['name'], 0, 1)) : 'G';
?>

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($shop['name']) ?> - Miltime Store</title>
    <link rel="icon" type="image/png" href="../assets/logo.png" sizes="32x32">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts: POPPINS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        // Mengatur Poppins sebagai font default
                        sans: ['Poppins', 'sans-serif'],
                        serif: ['Poppins', 'serif'], // Override serif ke Poppins juga biar konsisten
                    },
                    colors: {
                        coklat: { 
                            50: '#fdf8f6', 
                            100: '#f2e8e5', 
                            500: '#ff8400ff', 
                            800: '#ce5900ff', 
                            900: '#d45800ff' 
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Paksa body menggunakan Poppins */
        body { font-family: 'Poppins', sans-serif; }
        .glass-effect { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-coklat-50 text-gray-800 antialiased flex flex-col min-h-screen">

    <!-- NAVBAR -->
    <nav class="fixed w-full z-50 glass-effect border-b border-gray-100 transition-all duration-300 shadow-sm">
        <div class="container mx-auto px-4 md:px-6 h-20 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="index.php" class="text-xl font-bold font-serif tracking-tight text-coklat-900 flex items-center gap-2">
                    <i class="bi bi-arrow-left text-coklat-500"></i> Kembali
                </a>
            </div>

            <!-- Search Toko -->
            <div class="hidden md:block w-1/3">
                <form action="" method="GET" class="relative">
                    <!-- Keep Shop ID in URL -->
                    <input type="hidden" name="id" value="<?= $shop_id ?>">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Cari di toko ini..."
                        class="w-full bg-white border border-gray-200 rounded-full py-2 pl-5 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-coklat-500 focus:border-transparent transition-all shadow-sm">
                    <button type="submit" class="absolute right-2 top-1/2 transform -translate-y-1/2 p-1 bg-coklat-800 rounded-full text-white hover:bg-coklat-900 transition w-8 h-8 flex items-center justify-center">
                        <i class="bi bi-search text-xs"></i>
                    </button>
                </form>
            </div>

            <div class="flex items-center gap-4 md:gap-6">
                <a href="checkout.php" class="relative p-2 text-gray-600 hover:text-coklat-800 transition">
                    <i class="bi bi-cart3 text-xl"></i>
                    <span id="cart-count" class="absolute top-0 right-0 w-5 h-5 bg-red-500 text-white text-[10px] font-bold flex items-center justify-center rounded-full ring-2 ring-white">
                        <?= $cartCount ?>
                    </span>
                </a>
                
                <!-- Profil User (Jika Login) -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="w-8 h-8 bg-coklat-800 rounded-full flex items-center justify-center text-white font-bold text-xs">
                         <?= $userInitials ?>
                    </div>
                <?php else: ?>
                    <a href="../auth/login.php" class="text-sm font-bold text-coklat-600">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- HEADER PROFIL TOKO -->
    <div class="pt-28 pb-8 bg-white border-b border-gray-200">
        <div class="container mx-auto px-4 md:px-6">
            <div class="bg-gray-900 rounded-3xl p-6 md:p-10 text-white shadow-xl relative overflow-hidden">
                
                <!-- Background Pattern -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full blur-3xl -mr-16 -mt-16"></div>
                <div class="absolute bottom-0 left-0 w-40 h-40 bg-coklat-500/20 rounded-full blur-2xl -ml-10 -mb-10"></div>

                <div class="relative z-10 flex flex-col md:flex-row items-center md:items-start gap-6 md:gap-8">
                    
                    <!-- Foto Profil Toko -->
                    <div class="w-24 h-24 md:w-32 md:h-32 rounded-full border-4 border-white/20 overflow-hidden bg-white shadow-lg flex-shrink-0">
                        <?php if($shop['image']): ?>
                            <img src="../assets/images/shops/<?= $shop['image'] ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-coklat-100 text-coklat-800 font-bold text-4xl">
                                <?= substr($shop['name'], 0, 1) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Info Toko -->
                    <div class="flex-1 text-center md:text-left">
                        <div class="flex flex-col md:flex-row items-center gap-2 md:gap-4 mb-2">
                            <h1 class="text-2xl md:text-3xl font-bold font-serif tracking-wide"><?= htmlspecialchars($shop['name']) ?></h1>
                            <?php if($shop['is_verified']): ?>
                                <span class="bg-green-500/20 text-green-400 border border-green-500/30 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider flex items-center gap-1">
                                    <i class="bi bi-patch-check-fill"></i> Official
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-gray-300 text-sm mb-4 max-w-xl mx-auto md:mx-0 line-clamp-2">
                            <?= htmlspecialchars($shop['description'] ?? 'Selamat datang di toko kami! Kami menyediakan berbagai macam kue soes lezat.') ?>
                        </p>

                        <div class="flex flex-wrap justify-center md:justify-start gap-4 text-xs font-medium text-gray-400">
                            <div class="flex items-center gap-1">
                                <i class="bi bi-geo-alt-fill text-coklat-500"></i>
                                <span id="shopCityName">Memuat Lokasi...</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <i class="bi bi-calendar-check text-coklat-500"></i>
                                <span>Bergabung: <?= $join_date ?></span>
                            </div>
                            <div class="flex items-center gap-1">
                                <i class="bi bi-box-seam text-coklat-500"></i>
                                <span><?= $total_products_count ?> Produk</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Kanan -->
                    <div class="flex gap-6 md:border-l md:border-white/10 md:pl-8">
                        <div class="text-center">
                            <p class="text-xl font-bold text-yellow-400 flex items-center justify-center gap-1">
                                4.9 <i class="bi bi-star-fill text-xs"></i>
                            </p>
                            <p class="text-[10px] text-gray-400 uppercase tracking-wider">Rating Toko</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xl font-bold text-white">98%</p>
                            <p class="text-[10px] text-gray-400 uppercase tracking-wider">Chat Dibalas</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- KATALOG PRODUK TOKO -->
    <main class="flex-grow container mx-auto px-4 md:px-6 py-10">
        
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-xl font-bold text-gray-800 border-l-4 border-coklat-800 pl-3">Etalase Toko</h2>
            
            <!-- Filter Sederhana -->
            <div class="flex gap-2">
                <a href="toko.php?id=<?= $shop_id ?>" class="px-4 py-1.5 rounded-full text-sm border border-coklat-800 <?= empty($search) ? 'bg-coklat-800 text-white' : 'text-coklat-800' ?>">Semua</a>
                <a href="#" class="px-4 py-1.5 rounded-full text-sm border border-gray-300 text-gray-500 hover:border-coklat-800 hover:text-coklat-800">Terlaris</a>
            </div>
        </div>

        <?php if (count($products) > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4 md:gap-6">
                <?php foreach ($products as $row): ?>
                    <div class="bg-white rounded-2xl p-3 shadow-sm border border-gray-100 hover:shadow-lg hover:-translate-y-1 transition-all duration-300 group flex flex-col h-full">
                        
                        <!-- Gambar -->
                        <div class="relative rounded-xl overflow-hidden aspect-square mb-3 bg-gray-100">
                            <img src="<?= $row['image'] ? '../assets/images/' . $row['image'] : 'https://via.placeholder.com/400x400?text=No+Image' ?>"
                                alt="<?= htmlspecialchars($row['name']) ?>"
                                class="w-full h-full object-cover transition duration-700 group-hover:scale-110">

                            <?php if ($row['sale_price']): ?>
                                <div class="absolute top-2 left-2 bg-red-500 text-white px-2 py-0.5 rounded text-[10px] font-bold shadow-md">
                                    SALE
                                </div>
                            <?php endif; ?>

                            <button class="add-to-cart-btn absolute bottom-2 right-2 w-8 h-8 bg-white/90 backdrop-blur text-coklat-900 rounded-full shadow-lg hover:bg-coklat-800 hover:text-white transition flex items-center justify-center" data-id="<?= $row['id'] ?>">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>

                        <!-- Info -->
                        <div class="flex flex-col flex-grow">
                            <h3 class="text-sm font-bold text-gray-800 mb-1 line-clamp-2">
                                <a href="product-detail.php?slug=<?= $row['slug'] ?>" class="hover:text-coklat-500 transition">
                                    <?= htmlspecialchars($row['name']) ?>
                                </a>
                            </h3>

                            <div class="mt-auto pt-2">
                                <?php if ($row['sale_price']): ?>
                                    <div class="text-[10px] text-gray-400 line-through"><?= formatRupiah($row['price']) ?></div>
                                    <div class="text-sm font-bold text-coklat-800"><?= formatRupiah($row['sale_price']) ?></div>
                                <?php else: ?>
                                    <div class="text-sm font-bold text-coklat-800"><?= formatRupiah($row['price']) ?></div>
                                <?php endif; ?>
                                
                                <div class="flex items-center gap-1 mt-1 text-[10px] text-gray-400">
                                    <i class="bi bi-star-fill text-yellow-400"></i> 5.0
                                    <span>• Terjual <?= rand(10, 500) ?></span>
                                </div>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-20 bg-white rounded-2xl border border-dashed border-gray-200">
                <i class="bi bi-basket text-4xl text-gray-300 mb-4 block"></i>
                <p class="text-gray-500 font-medium">Toko ini belum memiliki produk.</p>
                <?php if($search): ?>
                    <p class="text-xs text-gray-400 mt-1">Coba kata kunci lain.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </main>

    <!-- Footer Simple -->
    <footer class="bg-white border-t border-gray-200 py-8 mt-auto">
        <div class="container mx-auto px-6 text-center text-xs text-gray-500">
            &copy; <?= date('Y') ?> Miltime Store. Bagian dari Platform Multi-Vendor.
        </div>
    </footer>

    <!-- Notifikasi Cart -->
    <div id="cart-toast" class="fixed bottom-10 left-1/2 transform -translate-x-1/2 bg-black/80 text-white px-6 py-3 rounded-full shadow-2xl hidden z-[100] items-center gap-3 backdrop-blur-sm">
        <i class="bi bi-check-circle-fill text-green-400"></i>
        <span class="text-sm font-medium">Produk masuk keranjang</span>
    </div>

    <script>
        // 1. Load Nama Kota Toko (Dari API RajaOngkir / Dummy)
        const cityId = "<?= $shop['city_id'] ?>";
        const cityElement = document.getElementById('shopCityName');
        
        if(cityId) {
            fetch(`../api/rajaongkir.php?action=city&id=${cityId}`) // Note: API kita mungkin butuh penyesuaian utk get by ID, atau kita fetch all city
            // Workaround: Fetch dummy list city dan cari yg ID-nya cocok
             .then(res => res.json())
             .then(data => {
                 // Karena API dummy kita me-return list, kita cari manual
                 if(data.rajaongkir && data.rajaongkir.results) {
                     const city = data.rajaongkir.results.find(c => c.city_id == cityId);
                     if(city) {
                         cityElement.innerText = `${city.type} ${city.city_name}`;
                     } else {
                         cityElement.innerText = "Lokasi Tidak Diketahui";
                     }
                 }
             })
             .catch(() => { cityElement.innerText = "Indonesia"; });
        }

        // 2. Add To Cart Logic (Sama dengan index.php)
        const cartButtons = document.querySelectorAll('.add-to-cart-btn');
        const cartCountElement = document.getElementById('cart-count');
        const cartToast = document.getElementById('cart-toast');

        cartButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.dataset.id;
                this.innerHTML = '<i class="bi bi-arrow-clockwise animate-spin"></i>';
                
                fetch('../api/cart_manager.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', product_id: productId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        cartCountElement.innerText = data.cartCount;
                        this.innerHTML = '<i class="bi bi-check-lg"></i>';
                        
                        cartToast.classList.remove('hidden');
                        cartToast.classList.add('flex');
                        setTimeout(() => {
                            cartToast.classList.add('hidden');
                            cartToast.classList.remove('flex');
                            this.innerHTML = '<i class="bi bi-plus-lg"></i>';
                        }, 2000);
                    } else {
                        alert(data.message);
                        this.innerHTML = '<i class="bi bi-plus-lg"></i>';
                    }
                });
            });
        });
    </script>

</body>
</html>