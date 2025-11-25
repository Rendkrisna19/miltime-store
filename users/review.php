<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'] ?? '';

if (!$order_id) {
    echo "<script>alert('Pesanan tidak ditemukan'); window.location='history.php';</script>";
    exit;
}

// 2. Ambil Data Item dalam Order Tersebut
// Pastikan order ini milik user yang sedang login
$sql = "SELECT oi.*, p.name as product_name, p.image as product_image, p.id as product_id, 
               s.name as shop_name, s.image as shop_image
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        JOIN shops s ON p.shop_id = s.id
        WHERE oi.order_id = ? AND o.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$order_id, $user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($items) === 0) {
    echo "<script>alert('Data pesanan tidak valid.'); window.location='history.php';</script>";
    exit;
}

// 3. Proses Simpan Review (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviews = $_POST['review'] ?? [];
    
    try {
        $conn->beginTransaction();
        
        $stmtInsert = $conn->prepare("INSERT INTO reviews (order_id, product_id, user_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        
        foreach ($reviews as $prod_id => $data) {
            $rating = intval($data['rating']);
            $comment = trim($data['comment']);
            
            // Validasi rating minimal 1
            if ($rating < 1) $rating = 5; 

            $stmtInsert->execute([$order_id, $prod_id, $user_id, $rating, $comment]);
        }

        // Update status order jadi 'completed' jika belum (Opsional)
        $conn->prepare("UPDATE orders SET status = 'completed' WHERE id = ?")->execute([$order_id]);
        
        $conn->commit();
        
        echo "<script>alert('Terima kasih! Ulasan berhasil dikirim.'); window.location='history.php';</script>";
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        echo "<script>alert('Gagal menyimpan ulasan: " . $e->getMessage() . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Beri Penilaian</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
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
                            yellow: '#ffc107', // Warna Bintang
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f5f5f5; }
        /* Animasi Bintang */
        .star-icon { transition: color 0.2s; cursor: pointer; }
    </style>
</head>
<body class="pb-20">

    <header class="bg-white sticky top-0 z-50 shadow-sm border-b">
        <div class="flex items-center h-14 px-4 gap-4">
            <a href="history.php" class="text-gray-600 text-xl"><i class="bi bi-arrow-left"></i></a>
            <h1 class="text-lg font-medium flex-grow">Beri Penilaian</h1>
            <button type="submit" form="reviewForm" class="text-shopee-primary font-bold text-sm uppercase">Kirim</button>
        </div>
    </header>

    <form id="reviewForm" method="POST" action="" class="max-w-[800px] mx-auto">
        
        <?php foreach ($items as $index => $item): ?>
            <div class="bg-white mt-3 p-4 shadow-sm md:rounded-sm">
                <div class="flex gap-3 mb-4 border-b pb-4">
                    <img src="<?= $item['product_image'] ? '../assets/images/' . $item['product_image'] : 'https://via.placeholder.com/150' ?>" 
                         class="w-14 h-14 object-cover rounded-sm border">
                    <div class="flex-grow">
                        <h3 class="text-sm font-medium line-clamp-1"><?= htmlspecialchars($item['product_name']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Variasi: -</p>
                    </div>
                </div>

                <div class="flex flex-col items-center mb-6">
                    <div class="flex gap-4 text-3xl text-gray-300 mb-2" id="star-container-<?= $item['product_id'] ?>">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <i class="bi bi-star-fill star-icon" 
                               data-value="<?= $i ?>" 
                               onclick="setRating(<?= $item['product_id'] ?>, <?= $i ?>)"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="text-sm text-gray-400 font-medium" id="rating-text-<?= $item['product_id'] ?>">
                        Puas dengan kualitasnya?
                    </div>
                    <input type="hidden" name="review[<?= $item['product_id'] ?>][rating]" id="rating-input-<?= $item['product_id'] ?>" value="5">
                </div>

                <div class="flex gap-3 mb-4 overflow-x-auto">
                    <div class="w-20 h-20 border-2 border-dashed border-shopee-primary/50 bg-shopee-primary/5 rounded flex flex-col items-center justify-center text-shopee-primary text-xs cursor-pointer">
                        <i class="bi bi-camera text-xl mb-1"></i>
                        Tambah Foto
                    </div>
                    <div class="w-20 h-20 border-2 border-dashed border-gray-300 rounded flex flex-col items-center justify-center text-gray-400 text-xs cursor-pointer">
                        <i class="bi bi-camera-video text-xl mb-1"></i>
                        Tambah Video
                    </div>
                </div>

                <div class="relative">
                    <textarea name="review[<?= $item['product_id'] ?>][comment]" 
                              class="w-full bg-gray-50 border border-gray-200 rounded p-3 text-sm focus:outline-none focus:border-gray-400 focus:bg-white transition h-24 resize-none"
                              placeholder="Bagaimana kualitas produk ini? Beritahu pengguna lain."></textarea>
                </div>
                
                <div class="flex items-center justify-between mt-4 pt-4 border-t">
                    <div class="text-xs text-gray-600">Tampilkan username pada penilaian</div>
                    <div class="relative inline-block w-10 mr-2 align-middle select-none transition duration-200 ease-in">
                        <input type="checkbox" name="is_anonymous" id="toggle-<?= $item['product_id'] ?>" class="toggle-checkbox absolute block w-5 h-5 rounded-full bg-white border-4 appearance-none cursor-pointer border-gray-300 checked:right-0 checked:border-shopee-primary"/>
                        <label for="toggle-<?= $item['product_id'] ?>" class="toggle-label block overflow-hidden h-5 rounded-full bg-gray-300 cursor-pointer"></label>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="bg-white mt-3 p-4 shadow-sm md:rounded-sm mb-6">
            <h3 class="font-bold text-sm mb-4">Penilaian Layanan</h3>
            
            <div class="flex justify-between items-center mb-4">
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <i class="bi bi-shop text-gray-400"></i> Pelayanan Penjual
                </div>
                <div class="flex gap-2 text-shopee-yellow text-lg">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                </div>
            </div>
            
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <i class="bi bi-truck text-gray-400"></i> Layanan Pengiriman
                </div>
                <div class="flex gap-2 text-shopee-yellow text-lg">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                </div>
            </div>
        </div>

    </form>

    <script>
        // Logika Bintang Rating
        function setRating(productId, rating) {
            // 1. Update Hidden Input
            document.getElementById('rating-input-' + productId).value = rating;

            // 2. Update Tampilan Bintang
            const container = document.getElementById('star-container-' + productId);
            const stars = container.getElementsByTagName('i');
            
            for (let i = 0; i < stars.length; i++) {
                if (i < rating) {
                    stars[i].classList.remove('text-gray-300');
                    stars[i].classList.add('text-shopee-yellow');
                } else {
                    stars[i].classList.remove('text-shopee-yellow');
                    stars[i].classList.add('text-gray-300');
                }
            }

            // 3. Update Teks Deskripsi Rating
            const textEl = document.getElementById('rating-text-' + productId);
            const texts = [
                "Buruk Sekali", "Kurang Baik", "Biasa Saja", "Baik", "Luar Biasa!"
            ];
            textEl.innerText = texts[rating - 1];
            textEl.className = "text-sm font-medium " + (rating == 5 ? "text-shopee-primary" : "text-gray-600");
        }

        // Initialize all stars to 5 on load
        document.addEventListener("DOMContentLoaded", function() {
            <?php foreach ($items as $item): ?>
                setRating(<?= $item['product_id'] ?>, 5);
            <?php endforeach; ?>
        });
    </script>
    
    <style>
        /* Custom Checkbox Toggle Styles */
        .toggle-checkbox:checked { right: 0; border-color: #ee4d2d; }
        .toggle-checkbox:checked + .toggle-label { background-color: #ee4d2d; }
        .toggle-checkbox { right: 50%; transition: all 0.3s; }
    </style>

</body>
</html>