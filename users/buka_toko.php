<?php
session_start();
require_once '../config/database.php';

// 1. Cek Apakah User Login?
if (!isset($_SESSION['user_id'])) {
    // Simpan pesan agar user tahu kenapa dialihkan
    $_SESSION['error'] = "Silakan login terlebih dahulu untuk membuka toko.";
    header("Location: ../auth/login.php");
    exit;
}

// 2. Cek Apakah User Sudah Punya Toko?
$user_id = $_SESSION['user_id'];
$stmtCheck = $conn->prepare("SELECT id FROM shops WHERE user_id = ?");
$stmtCheck->execute([$user_id]);

if ($stmtCheck->rowCount() > 0) {
    // Jika sudah punya toko, langsung lempar ke Dashboard Seller
    header("Location: ../seller/index.php");
    exit;
}

// 3. Proses Form Pendaftaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $city_id = $_POST['city_id'];
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    try {
        $conn->beginTransaction();

        // Simpan Data Toko
        $sqlShop = "INSERT INTO shops (user_id, name, slug, city_id, address_detail, is_verified) VALUES (?, ?, ?, ?, ?, 0)";
        $stmt = $conn->prepare($sqlShop);
        $stmt->execute([$user_id, $name, $slug, $city_id, $address]);

        // Update Role User Menjadi 'seller'
        $sqlUpdate = $conn->prepare("UPDATE users SET role = 'seller' WHERE id = ?");
        $sqlUpdate->execute([$user_id]);

        // Update Session Role secara instan (Supaya tidak perlu logout-login)
        $_SESSION['role'] = 'seller';

        $conn->commit();
        
        // Redirect ke Dashboard Seller
        header("Location: ../seller/index.php");
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Terjadi kesalahan: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buka Toko Gratis - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white p-8 md:p-10 rounded-3xl shadow-xl w-full max-w-lg border border-gray-100">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-orange-100 text-orange-600 rounded-2xl flex items-center justify-center mx-auto mb-4 text-3xl">
                <i class="bi bi-shop-window"></i> 🏪
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Mulai Berjualan 🚀</h1>
            <p class="text-gray-500 text-sm mt-2">Isi data tokomu dan mulai dapatkan penghasilan bersama Miltime Store.</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r mb-6 text-sm">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Nama Toko</label>
                <input type="text" name="name" required 
                       class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition" 
                       placeholder="Contoh: Toko Kue Enak">
            </div>

            <!-- Dropdown Provinsi & Kota (RajaOngkir Simple) -->
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Lokasi Toko (Kota Asal)</label>
                <!-- Select Provinsi -->
                <select id="provinsi" class="w-full px-5 py-3 border border-gray-300 rounded-xl mb-3 focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                    <option value="">Pilih Provinsi...</option>
                </select>
                
                <!-- Select Kota (Value ini yang disimpan ke DB) -->
                <select name="city_id" id="kota" required disabled class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-gray-50 disabled:cursor-not-allowed">
                    <option value="">Pilih Provinsi Dulu</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Alamat Lengkap</label>
                <textarea name="address" required rows="3" 
                          class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none resize-none" 
                          placeholder="Nama Jalan, Nomor Ruko/Rumah, RT/RW..."></textarea>
            </div>

            <button type="submit" class="w-full bg-gray-900 text-white font-bold py-4 rounded-xl hover:bg-gray-800 transition shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                Buka Toko Sekarang
            </button>
            
            <div class="text-center mt-6">
                <a href="index.php" class="text-sm text-gray-500 hover:text-gray-800 font-medium">Kembali Belanja</a>
            </div>
        </form>
    </div>

    <!-- Script RajaOngkir untuk Form Pendaftaran -->
    <script>
        const provinsiSelect = document.getElementById('provinsi');
        const kotaSelect = document.getElementById('kota');

        // 1. Load Provinsi
        fetch('../api/rajaongkir.php?action=province')
            .then(res => res.json())
            .then(data => {
                if (data.rajaongkir.status.code === 200) {
                    data.rajaongkir.results.forEach(prov => {
                        provinsiSelect.innerHTML += `<option value="${prov.province_id}">${prov.province}</option>`;
                    });
                }
            });

        // 2. Load Kota saat Provinsi dipilih
        provinsiSelect.addEventListener('change', function() {
            const provId = this.value;
            kotaSelect.innerHTML = '<option value="">Memuat...</option>';
            kotaSelect.disabled = true;

            if(provId) {
                fetch(`../api/rajaongkir.php?action=city&province=${provId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.rajaongkir.status.code === 200) {
                            kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten...</option>';
                            data.rajaongkir.results.forEach(city => {
                                kotaSelect.innerHTML += `<option value="${city.city_id}">${city.type} ${city.city_name}</option>`;
                            });
                            kotaSelect.disabled = false;
                            kotaSelect.classList.remove('bg-gray-50');
                            kotaSelect.classList.add('bg-white');
                        }
                    });
            } else {
                kotaSelect.innerHTML = '<option value="">Pilih Provinsi Dulu</option>';
            }
        });
    </script>

</body>
</html>