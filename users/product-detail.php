<?php
session_start();
require_once '../config/database.php';

// 1. Ambil Slug dari URL
$slug = $_GET['slug'] ?? '';

if (!$slug) {
    header("Location: index.php");
    exit;
}

// 2. Query Data Produk + Toko
$sql = "SELECT p.*, s.name AS shop_name, s.slug AS shop_slug, s.image AS shop_image, s.city_id 
        FROM products p 
        LEFT JOIN shops s ON p.shop_id = s.id 
        WHERE p.slug = ? AND p.is_active = 1";

$stmt = $conn->prepare($sql);
$stmt->execute([$slug]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "Produk tidak ditemukan.";
    exit;
}

// --- LOGIKA BARU: AMBIL REVIEW ---
$stmtRev = $conn->prepare("
    SELECT r.*, u.name as user_name, u.profile_img 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? 
    ORDER BY r.created_at DESC
");
$stmtRev->execute([$product['id']]);
$reviews = $stmtRev->fetchAll(PDO::FETCH_ASSOC);

// Hitung Statistik Rating
$totalReviews = count($reviews);
$sumRating = 0;
foreach ($reviews as $r) $sumRating += $r['rating'];
$avgRating = $totalReviews > 0 ? round($sumRating / $totalReviews, 1) : 0; // Default 0 jika belum ada review

// Helper Format Rupiah
function formatRupiah($angka) {
    return "Rp" . number_format($angka, 0, ',', '.');
}

// Helper Masking Username (Budi -> b***i)
function maskUsername($name) {
    $len = strlen($name);
    if ($len <= 2) return $name;
    return substr($name, 0, 1) . str_repeat('*', $len - 2) . substr($name, -1);
}

// Hitung Diskon
$discountPercent = 0;
if ($product['sale_price'] && $product['sale_price'] < $product['price']) {
    $discountPercent = round((($product['price'] - $product['sale_price']) / $product['price']) * 100);
}

$cartCount = count($_SESSION['cart'] ?? []);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($product['name']) ?> | Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Roboto', 'sans-serif'] },
                    colors: {
                        shopee: {
                            primary: '#ee4d2d',
                            hover: '#d73211',
                            bg: '#f5f5f5',
                            yellow: '#ffc107',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f5f5f5; }
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
</head>

<body class="text-gray-800 pb-[80px] md:pb-0">

    <header class="bg-gradient-to-r from-[#ee4d2d] to-[#ff7337] sticky top-0 z-50 shadow-sm">
        <div class="container mx-auto px-4 max-w-[1200px] h-16 flex items-center justify-between gap-4">
            <a href="index.php" class="md:hidden text-white text-xl"><i class="bi bi-arrow-left"></i></a>

            <a href="index.php" class="hidden md:flex items-center gap-2 text-white no-underline">
                <i class="bi bi-bag-check-fill text-3xl"></i>
                <div class="flex flex-col leading-none">
                    <span class="text-2xl font-bold">Miltime</span>
                </div>
            </a>

            <div class="flex-grow relative max-w-2xl">
                <form action="index.php" method="GET" class="bg-white rounded-sm flex p-1">
                    <input type="text" name="q" class="flex-grow px-3 py-1.5 outline-none text-sm" placeholder="Cari di Miltime Store">
                    <button type="submit" class="bg-shopee-primary px-4 py-1 rounded-sm text-white"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <a href="checkout.php" class="text-white text-2xl relative px-2">
                <i class="bi bi-cart"></i>
                <span id="cart-badge" class="<?= $cartCount > 0 ? '' : 'hidden' ?> absolute -top-1 right-0 bg-white text-shopee-primary text-[10px] font-bold rounded-full px-1.5 border border-shopee-primary">
                    <?= $cartCount ?>
                </span>
            </a>
        </div>
    </header>

    <main class="container mx-auto px-0 md:px-4 py-0 md:py-6 max-w-[1200px]">
        
        <div class="hidden md:flex items-center text-sm text-gray-500 mb-4 gap-2">
            <a href="index.php" class="text-blue-500 hover:underline">Beranda</a>
            <i class="bi bi-chevron-right text-xs"></i>
            <span class="truncate max-w-[300px]"><?= htmlspecialchars($product['name']) ?></span>
        </div>

        <div class="bg-white md:rounded shadow-sm overflow-hidden">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-0 md:gap-8 p-0 md:p-6">
                
                <div class="md:col-span-5">
                    <div class="relative w-full pt-[100%] bg-gray-100 md:rounded overflow-hidden">
                        <img id="main-image" src="<?= $product['image'] ? '../assets/images/' . $product['image'] : 'https://via.placeholder.com/500' ?>" 
                             class="absolute inset-0 w-full h-full object-cover">
                    </div>
                    <div class="flex gap-2 mt-2 px-2 md:px-0 overflow-x-auto hide-scroll">
                        <?php for($i=0; $i<4; $i++): ?>
                        <div class="w-20 h-20 flex-shrink-0 cursor-pointer border hover:border-shopee-primary rounded-sm overflow-hidden" onclick="changeImage(this)">
                            <img src="<?= $product['image'] ? '../assets/images/' . $product['image'] : 'https://via.placeholder.com/150' ?>" class="w-full h-full object-cover">
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="md:col-span-7 p-4 md:p-0">
                    <h1 class="text-lg md:text-xl font-medium leading-snug mb-2 break-words">
                        <?= htmlspecialchars($product['name']) ?>
                    </h1>

                    <div class="flex items-center gap-4 text-sm text-gray-500 mb-4 divide-x divide-gray-300">
                        <div class="flex items-center gap-1 text-shopee-primary pr-4">
                            <span class="underline font-bold text-lg border-b border-shopee-primary"><?= $avgRating > 0 ? $avgRating : 'New' ?></span>
                            <div class="flex text-xs ml-1">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="bi bi-star-fill <?= $i <= floor($avgRating) ? 'text-shopee-primary' : 'text-gray-300' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="px-4">
                            <span class="font-bold text-gray-800 border-b border-black"><?= $totalReviews ?></span> Penilaian
                        </div>
                        <div class="px-4">
                            <span class="font-bold text-gray-800 border-b border-black"><?= rand(50, 500) ?></span> Terjual
                        </div>
                    </div>

                    <div class="bg-gray-50 p-4 mb-6 flex flex-col md:flex-row items-baseline gap-2 md:gap-4">
                        <?php if($discountPercent > 0): ?>
                            <span class="text-gray-400 line-through text-sm"><?= formatRupiah($product['price']) ?></span>
                            <div class="flex items-center gap-2">
                                <span class="text-3xl font-bold text-shopee-primary"><?= formatRupiah($product['sale_price']) ?></span>
                                <span class="bg-shopee-primary text-white text-xs font-bold px-1 py-0.5 rounded-sm uppercase"><?= $discountPercent ?>% OFF</span>
                            </div>
                        <?php else: ?>
                            <span class="text-3xl font-bold text-shopee-primary"><?= formatRupiah($product['price']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="space-y-6">
                        <div class="grid grid-cols-12 text-sm items-center">
                            <div class="col-span-3 text-gray-500">Pengiriman</div>
                            <div class="col-span-9 flex items-center gap-2">
                                <i class="bi bi-truck text-shopee-primary"></i>
                                <div>
                                    <p class="text-gray-800">Gratis Ongkir</p>
                                    <p class="text-gray-400 text-xs">Ke Kota Jakarta Pusat</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-12 text-sm items-center mt-6">
                            <div class="col-span-3 text-gray-500">Kuantitas</div>
                            <div class="col-span-9 flex items-center gap-3">
                                <div class="flex items-center border border-gray-300 rounded-sm">
                                    <button onclick="updateQty(-1)" class="w-8 h-8 flex items-center justify-center border-r bg-white hover:bg-gray-50 text-gray-600">-</button>
                                    <input type="number" id="qty" value="1" min="1" max="<?= $product['stock'] ?>" class="w-12 h-8 text-center outline-none text-gray-700 font-medium bg-white" readonly>
                                    <button onclick="updateQty(1)" class="w-8 h-8 flex items-center justify-center border-l bg-white hover:bg-gray-50 text-gray-600">+</button>
                                </div>
                                <span class="text-gray-500 text-xs">Tersedia <?= $product['stock'] ?> stok</span>
                            </div>
                        </div>
                    </div>

                    <div class="hidden md:flex items-center gap-4 mt-8">
                        <button onclick="addToCart(false)" class="flex-1 bg-shopee-primary/10 border border-shopee-primary text-shopee-primary px-6 py-3 rounded-sm font-medium hover:bg-shopee-primary/20 transition flex items-center justify-center gap-2">
                            <i class="bi bi-cart-plus text-lg"></i> Masukkan Keranjang
                        </button>
                        <button onclick="addToCart(true)" class="flex-1 bg-shopee-primary text-white border border-shopee-primary px-6 py-3 rounded-sm font-medium hover:bg-shopee-hover transition">
                            Beli Sekarang
                        </button>
                    </div>

                    <div class="mt-8 border-t pt-6 flex items-center gap-6 text-sm text-gray-600">
                        <div class="flex items-center gap-1"><i class="bi bi-shield-check text-shopee-primary text-lg"></i> Garansi Miltime</div>
                        <div class="flex items-center gap-1"><i class="bi bi-check-circle text-shopee-primary text-lg"></i> Original</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white md:rounded shadow-sm mt-4 p-4">
            <div class="flex items-center gap-4">
                <div class="relative">
                    <?php if (!empty($product['shop_image'])): ?>
                        <img src="../assets/images/shops/<?= htmlspecialchars($product['shop_image']) ?>" 
                             class="w-16 h-16 rounded-full border border-gray-200 object-cover">
                    <?php else: ?>
                        <div class="w-16 h-16 rounded-full border border-gray-200 bg-gray-100 flex items-center justify-center text-gray-400">
                            <i class="bi bi-shop text-2xl"></i>
                        </div>
                    <?php endif; ?>
                    <div class="absolute bottom-0 right-0 bg-shopee-primary text-white text-[9px] px-1 rounded-sm">Official</div>
                </div>
                
                <div class="flex-grow border-r pr-4">
                    <h3 class="font-medium text-gray-800"><?= htmlspecialchars($product['shop_name']) ?></h3>
                    <p class="text-xs text-gray-500">Aktif 5 menit yang lalu</p>
                    <div class="flex gap-2 mt-2">
                        <button class="bg-shopee-primary/10 text-shopee-primary border border-shopee-primary px-3 py-1 rounded-sm text-xs font-medium hover:bg-shopee-primary/20 transition">
                            <i class="bi bi-chat-dots"></i> Chat
                        </button>
                        <a href="#" class="bg-white text-gray-600 border border-gray-300 px-3 py-1 rounded-sm text-xs font-medium hover:bg-gray-50 transition">
                            <i class="bi bi-shop"></i> Kunjungi Toko
                        </a>
                    </div>
                </div>

                <div class="hidden md:grid grid-cols-3 gap-6 pl-8 text-sm text-gray-500 w-1/3">
                    <div><span class="text-shopee-primary font-medium"><?= $product['stock'] ?></span> Produk</div>
                    <div><span class="text-shopee-primary font-medium"><?= $avgRating > 0 ? $avgRating : '-' ?></span> Penilaian</div>
                    <div><span class="text-shopee-primary font-medium">98%</span> Chat Dibalas</div>
                </div>
            </div>
        </div>

        <div class="bg-white md:rounded shadow-sm mt-4 p-6">
            <div class="bg-gray-50 p-3 mb-4 rounded-sm">
                <h3 class="font-bold text-gray-700 text-lg uppercase">Spesifikasi Produk</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2 text-sm mb-6">
                <div class="md:col-span-2 text-gray-500">Merek</div>
                <div class="md:col-span-10 text-gray-800">Tidak Ada Merek</div>
                <div class="md:col-span-2 text-gray-500">Stok</div>
                <div class="md:col-span-10 text-gray-800"><?= $product['stock'] ?></div>
                <div class="md:col-span-2 text-gray-500">Dikirim Dari</div>
                <div class="md:col-span-10 text-gray-800">Kota Jakarta Pusat</div>
            </div>

            <div class="bg-gray-50 p-3 mb-4 rounded-sm">
                <h3 class="font-bold text-gray-700 text-lg uppercase">Deskripsi Produk</h3>
            </div>
            <div class="text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                <?= htmlspecialchars($product['description']) ?>
            </div>
        </div>

        <div class="bg-white md:rounded shadow-sm mt-4 p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Penilaian Produk</h3>
            
            <div class="bg-shopee-primary/5 border border-shopee-primary/20 p-6 flex flex-col md:flex-row items-center gap-6 md:gap-10 mb-6 rounded-sm">
                <div class="text-center md:text-left">
                    <div class="text-shopee-primary">
                        <span class="text-3xl md:text-4xl font-bold"><?= $avgRating > 0 ? $avgRating : 0 ?></span>
                        <span class="text-lg md:text-xl text-shopee-primary/60">/ 5</span>
                    </div>
                    <div class="text-shopee-yellow text-xl mt-1">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <i class="bi bi-star-fill <?= $i <= floor($avgRating) ? '' : 'text-gray-300' ?>"></i>
                        <?php endfor; ?>
                    </div>
                </div>
                
                <div class="flex flex-wrap gap-2">
                    <button class="bg-white border border-shopee-primary/30 text-shopee-primary px-4 py-1.5 rounded-sm text-sm font-medium">Semua</button>
                    <button class="bg-white border border-gray-200 text-gray-600 px-4 py-1.5 rounded-sm text-sm hover:border-shopee-primary/30 hover:text-shopee-primary">5 Bintang (<?= $totalReviews ?>)</button>
                    <button class="bg-white border border-gray-200 text-gray-600 px-4 py-1.5 rounded-sm text-sm hover:border-shopee-primary/30 hover:text-shopee-primary">Dengan Komentar</button>
                    <button class="bg-white border border-gray-200 text-gray-600 px-4 py-1.5 rounded-sm text-sm hover:border-shopee-primary/30 hover:text-shopee-primary">Dengan Media</button>
                </div>
            </div>

            <div class="space-y-6 divide-y">
                <?php if (count($reviews) > 0): ?>
                    <?php foreach ($reviews as $r): ?>
                    <div class="flex gap-4 pt-4 first:pt-0">
                        <div class="flex-shrink-0">
                            <?php if (!empty($r['profile_img'])): ?>
                                <img src="../assets/images/profiles/<?= htmlspecialchars($r['profile_img']) ?>" class="w-10 h-10 rounded-full object-cover">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                    <i class="bi bi-person-fill text-xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="flex-grow">
                            <div class="text-xs text-gray-800 mb-1"><?= maskUsername($r['user_name']) ?></div>
                            
                            <div class="flex text-shopee-yellow text-[10px] mb-2">
                                <?php for($k=1; $k<=5; $k++): ?>
                                    <i class="bi bi-star-fill <?= $k <= $r['rating'] ? '' : 'text-gray-200' ?>"></i>
                                <?php endfor; ?>
                            </div>

                            <div class="text-[10px] text-gray-400 mb-3">
                                <?= date('d-m-Y H:i', strtotime($r['created_at'])) ?> | Variasi: Original
                            </div>

                            <p class="text-sm text-gray-700 leading-relaxed mb-3">
                                <?= nl2br(htmlspecialchars($r['comment'])) ?>
                            </p>
                            
                            </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="py-10 text-center text-gray-400">
                        <i class="bi bi-chat-square-dots text-4xl mb-2 block"></i>
                        Belum ada penilaian.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>

    <div class="md:hidden fixed bottom-0 w-full bg-white border-t z-50 flex h-[60px]">
        <div class="flex w-[40%]">
            <div class="flex-1 flex flex-col items-center justify-center border-r bg-gray-50 text-gray-600 text-[10px] cursor-pointer hover:bg-gray-100">
                <i class="bi bi-chat-dots text-lg mb-0.5"></i> Chat
            </div>
            <div class="flex-1 flex flex-col items-center justify-center border-r bg-gray-50 text-gray-600 text-[10px] cursor-pointer hover:bg-gray-100">
                <i class="bi bi-shop text-lg mb-0.5"></i> Toko
            </div>
        </div>
        <div class="flex w-[60%]">
            <button onclick="addToCart(false)" class="flex-1 bg-[#26aa99] text-white text-sm font-medium flex flex-col items-center justify-center hover:opacity-90">
                <i class="bi bi-cart-plus text-lg"></i>
            </button>
            <button onclick="addToCart(true)" class="flex-[2] bg-shopee-primary text-white text-sm font-medium flex items-center justify-center hover:bg-shopee-hover">
                Beli Sekarang
            </button>
        </div>
    </div>

    <div id="toast" class="fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-black/75 text-white px-6 py-4 rounded-lg flex flex-col items-center z-[100] hidden">
        <i class="bi bi-check-circle-fill text-4xl text-green-400 mb-2"></i>
        <span class="font-medium text-center" id="toast-msg">Berhasil ditambahkan</span>
    </div>

    <script>
        function changeImage(el) {
            const src = el.querySelector('img').src;
            document.getElementById('main-image').src = src;
        }

        function updateQty(change) {
            const input = document.getElementById('qty');
            let val = parseInt(input.value);
            const max = parseInt(input.max);
            val += change;
            if (val < 1) val = 1;
            if (val > max) val = max;
            input.value = val;
        }

        function addToCart(isBuyNow) {
            const qty = document.getElementById('qty').value;
            const productId = <?= $product['id'] ?>;

            fetch('../api/cart_manager.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'add',
                    product_id: productId,
                    qty: qty
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (isBuyNow) {
                        window.location.href = 'checkout.php';
                    } else {
                        const toast = document.getElementById('toast');
                        toast.classList.remove('hidden');
                        setTimeout(() => { toast.classList.add('hidden'); }, 1500);
                        setTimeout(() => { location.reload(); }, 1600);
                    }
                } else {
                    alert('Gagal: ' + data.message);
                    if (data.message.includes('Login')) {
                        window.location.href = '../auth/login.php';
                    }
                }
            })
            .catch(err => console.error(err));
        }
    </script>
</body>
</html>