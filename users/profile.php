<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. Ambil data terbaru
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. URL Foto Profil
$profile_img_url = 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=ee4d2d&color=fff';
if (!empty($user['profile_img'])) {
    // Sesuaikan path ini dengan struktur folder Anda
    $profile_img_url = '../assets/images/profiles/' . htmlspecialchars($user['profile_img']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profil Saya | Miltime Store</title>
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
                            border: '#e5e7eb',
                            text: '#333333'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f5f5f5; }
        .sidebar-link.active { color: #ee4d2d; font-weight: 500; }
    </style>
</head>

<body class="text-gray-800 pb-10">

    <header class="bg-gradient-to-r from-[#ee4d2d] to-[#ff7337] sticky top-0 z-50 shadow-sm">
        <div class="container mx-auto px-4 max-w-[1200px] h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="index.php" class="text-white text-2xl"><i class="bi bi-arrow-left"></i></a>
                <span class="text-white text-lg font-medium">Pengaturan Akun</span>
            </div>
            <a href="index.php" class="text-white/90 text-sm hover:text-white">Beranda</a>
        </div>
    </header>

    <main class="container mx-auto px-0 md:px-4 py-6 max-w-[1200px] flex flex-col md:flex-row gap-6">

        <aside class="w-full md:w-[250px] flex-shrink-0 hidden md:block">
            <div class="flex items-center gap-3 mb-6 pl-2">
                <img src="<?= $profile_img_url ?>" class="w-12 h-12 rounded-full border border-gray-200 object-cover">
                <div class="overflow-hidden">
                    <div class="font-bold truncate text-sm"><?= htmlspecialchars($user['name']) ?></div>
                    <a href="#" class="text-gray-500 text-xs flex items-center gap-1"><i class="bi bi-pencil"></i> Ubah Profil</a>
                </div>
            </div>
            
            <div class="space-y-4">
                <div>
                    <div class="flex items-center gap-2 text-gray-800 font-medium mb-2 cursor-pointer">
                        <i class="bi bi-person text-blue-600"></i> Akun Saya
                    </div>
                    <ul class="pl-8 space-y-2 text-sm">
                        <li><a href="#" class="sidebar-link active block">Profil</a></li>
                        <li><a href="#" class="text-gray-600 hover:text-shopee-primary block">Bank & Kartu</a></li>
                        <li><a href="#" class="text-gray-600 hover:text-shopee-primary block">Ubah Password</a></li>
                    </ul>
                </div>
                <div>
                    <a href="history.php" class="flex items-center gap-2 text-gray-600 hover:text-shopee-primary">
                        <i class="bi bi-receipt text-green-600"></i> Pesanan Saya
                    </a>
                </div>
                <div>
                    <a href="#" class="flex items-center gap-2 text-gray-600 hover:text-shopee-primary">
                        <i class="bi bi-bell text-shopee-primary"></i> Notifikasi
                    </a>
                </div>
            </div>
        </aside>

        <div class="flex-grow bg-white md:rounded shadow-sm pb-10 relative">
            
            <div class="px-6 py-5 border-b border-gray-100">
                <h1 class="text-lg font-medium text-gray-800">Profil Saya</h1>
                <p class="text-sm text-gray-500 mt-1">Kelola informasi profil Anda untuk mengontrol, melindungi dan mengamankan akun</p>
            </div>

            <?php if(isset($_GET['status'])): ?>
                <div class="mx-6 mt-4 p-3 rounded-sm text-sm flex items-center gap-2 <?= $_GET['status']=='success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' ?>">
                    <i class="bi <?= $_GET['status']=='success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                    <?= htmlspecialchars($_GET['msg']) ?>
                </div>
            <?php endif; ?>

            <form action="profile_proses.php" method="POST" enctype="multipart/form-data" class="px-6 py-8">
                <div class="flex flex-col-reverse md:flex-row gap-8">
                    
                    <div class="flex-grow space-y-6 md:pr-12 md:border-r border-gray-100">
                        
                        <div class="grid grid-cols-1 md:grid-cols-4 items-center gap-2">
                            <label class="text-sm text-gray-500 text-right hidden md:block">Nama</label>
                            <label class="text-sm text-gray-500 md:hidden">Nama Lengkap</label>
                            <div class="md:col-span-3">
                                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 focus:shadow-sm outline-none text-sm transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 items-center gap-2">
                            <label class="text-sm text-gray-500 text-right hidden md:block">Email</label>
                            <label class="text-sm text-gray-500 md:hidden">Email</label>
                            <div class="md:col-span-3">
                                <div class="flex items-center gap-2">
                                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 focus:shadow-sm outline-none text-sm transition">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 items-center gap-2">
                            <label class="text-sm text-gray-500 text-right hidden md:block">Nomor Telepon</label>
                            <label class="text-sm text-gray-500 md:hidden">Nomor Telepon</label>
                            <div class="md:col-span-3">
                                <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="Belum diatur"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 focus:shadow-sm outline-none text-sm transition">
                            </div>
                        </div>

                        <div class="pt-4 border-t border-dashed border-gray-200">
                            <p class="text-sm font-medium text-gray-800 mb-4">Ubah Password <span class="text-gray-400 font-normal">(Opsional)</span></p>
                            
                            <div class="grid grid-cols-1 md:grid-cols-4 items-center gap-2 mb-3">
                                <label class="text-sm text-gray-500 text-right hidden md:block">Password Baru</label>
                                <label class="text-sm text-gray-500 md:hidden">Password Baru</label>
                                <div class="md:col-span-3">
                                    <input type="password" name="new_password" placeholder="Biarkan kosong jika tidak ingin mengubah"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 focus:shadow-sm outline-none text-sm transition">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-4 items-center gap-2">
                                <label class="text-sm text-gray-500 text-right hidden md:block">Konfirmasi</label>
                                <label class="text-sm text-gray-500 md:hidden">Ulangi Password</label>
                                <div class="md:col-span-3">
                                    <input type="password" name="confirm_password" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 focus:shadow-sm outline-none text-sm transition">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-2 pt-4">
                            <div class="md:col-start-2 md:col-span-3">
                                <button type="submit" class="bg-shopee-primary text-white px-6 py-2.5 rounded-sm text-sm shadow-sm hover:bg-shopee-hover transition font-medium w-full md:w-auto">
                                    Simpan
                                </button>
                            </div>
                        </div>

                    </div>

                    <div class="flex flex-col items-center justify-start md:w-64 gap-4">
                        <div class="relative group cursor-pointer">
                            <img id="imgPreview" src="<?= $profile_img_url ?>" 
                                 class="w-24 h-24 rounded-full object-cover border border-gray-200 shadow-sm">
                            
                            <input type="file" name="profile_img" id="profile_img" class="hidden" accept="image/png, image/jpeg, image/jpg">
                            <input type="hidden" name="old_image" value="<?= htmlspecialchars($user['profile_img'] ?? '') ?>">
                        </div>

                        <label for="profile_img" class="border border-gray-300 bg-white text-gray-600 px-4 py-2 rounded-sm text-sm shadow-sm hover:bg-gray-50 transition cursor-pointer">
                            Pilih Gambar
                        </label>

                        <div class="text-xs text-gray-400 text-center">
                            <p>Ukuran gambar: maks. 1 MB</p>
                            <p>Format: .JPEG, .PNG</p>
                        </div>
                    </div>

                </div>
            </form>
        </div>
    </main>

    <script>
        // Image Preview Script
        document.getElementById('profile_img').addEventListener('change', function(event) {
            const [file] = event.target.files;
            if (file) {
                // Validasi ukuran (opsional, 2MB limit)
                if(file.size > 2 * 1024 * 1024) {
                    alert("Ukuran file terlalu besar! Maksimal 2MB.");
                    this.value = ""; // Reset input
                    return;
                }
                document.getElementById('imgPreview').src = URL.createObjectURL(file);
            }
        });
    </script>
</body>
</html>