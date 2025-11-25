<?php
session_start();
require_once '../config/database.php';

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Cek Double (Jaga-jaga kalau user iseng akses manual)
$stmtCheck = $conn->prepare("SELECT id FROM shops WHERE user_id = ?");
$stmtCheck->execute([$_SESSION['user_id']]);
if ($stmtCheck->rowCount() > 0) {
    header("Location: index.php");
    exit;
}

// PROSES BUAT TOKO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $city_id = $_POST['city_id']; 
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING);
    
    // Buat Slug Unik
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $slug .= '-' . rand(100,999);
    
    // Default Image (Pastikan file ini ada atau biarkan NULL)
    $image = null; 
    
    try {
        $conn->beginTransaction();

        // 1. Insert Toko
        $stmt = $conn->prepare("INSERT INTO shops (user_id, name, slug, city_id, address_detail, image, is_verified, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$_SESSION['user_id'], $name, $slug, $city_id, $address, $image]);
        
        // 2. Update Role User di DB
        $stmtUser = $conn->prepare("UPDATE users SET role = 'seller' WHERE id = ?");
        $stmtUser->execute([$_SESSION['user_id']]);

        // 3. Update Session (PENTING AGAR TIDAK DITENDANG HEADER.PHP)
        $_SESSION['role'] = 'seller';
        
        $conn->commit();

        // Redirect Sukses
        header("Location: index.php");
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Gagal membuat toko: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buka Toko - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white p-8 md:p-10 rounded-3xl shadow-xl w-full max-w-lg border border-gray-100">
        
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Mulai Berjualan 🚀</h1>
            <p class="text-gray-500 text-sm mt-2">Isi data tokomu dan mulai dapatkan penghasilan.</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r mb-6 text-sm">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Nama Toko <span class="text-red-500">*</span></label>
                <input type="text" name="name" required 
                       class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none transition" 
                       placeholder="Contoh: Toko Kue Enak">
            </div>

            <!-- Dropdown Provinsi & Kota -->
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Lokasi Toko (Kota Asal) <span class="text-red-500">*</span></label>
                <select id="provinsi" class="w-full px-5 py-3 border border-gray-300 rounded-xl mb-3 focus:ring-2 focus:ring-orange-500 outline-none bg-white">
                    <option value="">Pilih Provinsi...</option>
                </select>
                
                <select name="city_id" id="kota" required disabled class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none bg-gray-50 disabled:cursor-not-allowed">
                    <option value="">Pilih Provinsi Dulu</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-2">Alamat Lengkap <span class="text-red-500">*</span></label>
                <textarea name="address" required rows="3" 
                          class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 outline-none resize-none" 
                          placeholder="Nama Jalan, Nomor Ruko/Rumah, RT/RW..."></textarea>
            </div>

            <button type="submit" class="w-full bg-orange-600 text-white font-bold py-4 rounded-xl hover:bg-orange-700 transition shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                Buka Toko Sekarang
            </button>
            
            <div class="text-center mt-6">
                <a href="../users/index.php" class="text-sm text-gray-500 hover:text-gray-800 font-medium">Kembali Belanja</a>
            </div>
        </form>
    </div>

    <!-- Script RajaOngkir -->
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