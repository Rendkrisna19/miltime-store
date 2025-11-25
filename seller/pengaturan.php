<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

// Ambil data toko terbaru (refresh dari DB)
$stmt = $conn->prepare("SELECT * FROM shops WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$shop = $stmt->fetch(PDO::FETCH_ASSOC);

// Default values
$shop_name = $shop['name'] ?? '';
$shop_desc = $shop['description'] ?? '';
$shop_addr = $shop['address_detail'] ?? '';
$city_id   = $shop['city_id'] ?? '';
$bank_name = $shop['bank_name'] ?? '';
$bank_acc  = $shop['bank_account'] ?? '';
$bank_user = $shop['bank_holder'] ?? '';
$logo_url  = $shop['image'] ? '../assets/images/shops/'.$shop['image'] : 'https://via.placeholder.com/150?text=LOGO';
$ktp_url   = $shop['ktp_image'] ? '../assets/images/ktp/'.$shop['ktp_image'] : null;
?>

<div class="flex-1 flex flex-col overflow-hidden bg-orange-50">
    
    <header class="bg-white shadow-sm z-10 h-20 flex items-center justify-between px-6 lg:px-10">
        <button onclick="toggleSidebar()" class="p-2 rounded-md text-orange-600 hover:bg-orange-100 md:hidden focus:outline-none">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <h2 class="text-xl font-bold text-orange-800">Pengaturan Toko</h2>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">

        <?php if(isset($_GET['status'])): ?>
            <div class="mb-6 p-4 rounded-xl <?= $_GET['status']=='success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' ?>">
                <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <form action="pengaturan_proses.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="old_logo" value="<?= $shop['image'] ?? '' ?>">
            <input type="hidden" name="old_ktp" value="<?= $shop['ktp_image'] ?? '' ?>">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- KOLOM KIRI: Logo & Info Dasar -->
                <div class="lg:col-span-2 space-y-8">
                    
                    <!-- Kartu Profil Toko -->
                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-orange-100">
                        <h3 class="text-lg font-bold text-orange-800 mb-6 border-b border-orange-100 pb-4">Profil Toko</h3>
                        
                        <div class="flex items-start gap-6 mb-6">
                            <div class="relative group cursor-pointer">
                                <img id="logoPreview" src="<?= $logo_url ?>" class="w-24 h-24 rounded-xl object-cover border border-orange-200 bg-orange-50">
                                <div class="absolute inset-0 bg-black/50 rounded-xl flex items-center justify-center opacity-0 group-hover:opacity-100 transition text-white text-xs font-bold">
                                    Ubah
                                </div>
                                <input type="file" name="logo" id="logoInput" class="absolute inset-0 opacity-0 cursor-pointer" accept="image/*">
                            </div>
                            <div class="flex-1">
                                <label class="block text-sm font-bold text-orange-700 mb-2">Nama Toko</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($shop_name) ?>" required class="w-full px-4 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none">
                                <p class="text-xs text-orange-500 mt-1">Nama ini akan tampil di halaman produk.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-orange-700 mb-2">Deskripsi Singkat</label>
                            <textarea name="description" rows="3" class="w-full px-4 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none"><?= htmlspecialchars($shop_desc) ?></textarea>
                        </div>
                    </div>

                    <!-- Kartu Alamat -->
                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-orange-100">
                        <h3 class="text-lg font-bold text-orange-800 mb-6 border-b border-orange-100 pb-4">Lokasi Pengiriman</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-bold text-orange-700 mb-2">Provinsi</label>
                                <select id="provinsi" class="w-full px-4 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none bg-white">
                                    <option value="">Pilih Provinsi...</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-orange-700 mb-2">Kota / Kabupaten</label>
                                <select id="kota" name="city_id" required class="w-full px-4 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none bg-orange-100" disabled>
                                    <option value="">Pilih Provinsi Dulu</option>
                                </select>
                                <!-- Hidden input untuk menyimpan nilai awal jika API belum load -->
                                <input type="hidden" id="saved_city_id" value="<?= $city_id ?>">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-orange-700 mb-2">Alamat Lengkap</label>
                            <textarea name="address_detail" rows="2" required class="w-full px-4 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none" placeholder="Jalan, Nomor Ruko, dll"><?= htmlspecialchars($shop_addr) ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bg-orange-900 text-white px-8 py-3 rounded-xl font-bold hover:bg-orange-800 transition shadow-lg">
                        Simpan Perubahan
                    </button>
                </div>

                <!-- KOLOM KANAN: Keuangan & Verifikasi -->
                <div class="space-y-8">
                    
                    <!-- Rekening Bank -->
                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-orange-100">
                        <h3 class="text-lg font-bold text-orange-800 mb-6 border-b border-orange-100 pb-4">Rekening Pencairan</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-orange-500 uppercase mb-1">Nama Bank</label>
                                <input type="text" name="bank_name" value="<?= htmlspecialchars($bank_name) ?>" placeholder="BCA / Mandiri" class="w-full px-3 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-orange-500 uppercase mb-1">Nomor Rekening</label>
                                <input type="number" name="bank_account" value="<?= htmlspecialchars($bank_acc) ?>" placeholder="1234567890" class="w-full px-3 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-orange-500 uppercase mb-1">Atas Nama</label>
                                <input type="text" name="bank_holder" value="<?= htmlspecialchars($bank_user) ?>" placeholder="Nama Pemilik Rekening" class="w-full px-3 py-2 border border-orange-300 rounded-lg focus:ring-2 focus:ring-orange-800 outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- Verifikasi KTP -->
                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-orange-100">
                        <div class="flex justify-between items-center mb-4 border-b border-orange-100 pb-4">
                            <h3 class="text-lg font-bold text-orange-800">Verifikasi Toko</h3>
                            <?php if($shop['is_verified']): ?>
                                <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">TERVERIFIKASI</span>
                            <?php else: ?>
                                <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded text-xs font-bold">PENDING</span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-sm text-orange-500 mb-4">Upload foto KTP asli pemilik toko untuk verifikasi keamanan.</p>
                        
                        <div class="border-2 border-dashed border-orange-300 rounded-xl p-4 text-center relative hover:bg-orange-50 transition">
                            <?php if($ktp_url): ?>
                                <img id="ktpPreview" src="<?= $ktp_url ?>" class="w-full h-32 object-cover rounded-lg mb-2">
                                <p class="text-xs text-green-600 font-bold">KTP Tersimpan</p>
                            <?php else: ?>
                                <img id="ktpPreview" class="hidden w-full h-32 object-cover rounded-lg mb-2">
                                <div id="ktpPlaceholder">
                                    <svg class="mx-auto h-10 w-10 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="text-xs text-orange-500 block mt-1">Klik untuk upload KTP</span>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="ktp_image" id="ktpInput" class="absolute inset-0 opacity-0 cursor-pointer" accept="image/*">
                        </div>
                    </div>

                </div>
            </div>
        </form>

    </main>
</div>

<!-- Script untuk RajaOngkir & Preview Image -->
<script>
    // 1. Image Preview Logic
    function setupPreview(inputId, imgId, placeholderId = null) {
        document.getElementById(inputId).addEventListener('change', function(e) {
            const [file] = e.target.files;
            if (file) {
                const img = document.getElementById(imgId);
                img.src = URL.createObjectURL(file);
                img.classList.remove('hidden');
                if(placeholderId) document.getElementById(placeholderId).classList.add('hidden');
            }
        });
    }
    setupPreview('logoInput', 'logoPreview');
    setupPreview('ktpInput', 'ktpPreview', 'ktpPlaceholder');

    // 2. RajaOngkir Logic (Dropdown Kota)
    const provinsiSelect = document.getElementById('provinsi');
    const kotaSelect = document.getElementById('kota');
    const savedCityId = document.getElementById('saved_city_id').value;

    // Load Provinsi
    fetch('../api/rajaongkir.php?action=province')
        .then(res => res.json())
        .then(data => {
            if(data.rajaongkir.status.code === 200) {
                data.rajaongkir.results.forEach(prov => {
                    provinsiSelect.innerHTML += `<option value="${prov.province_id}">${prov.province}</option>`;
                });
                // Trigger load kota otomatis jika provinsi pertama dipilih (untuk testing)
                // atau biarkan user memilih.
                // Jika ini production, logicnya: Ambil province_id dari savedCityId dulu.
                // Tapi karena API RajaOngkir free tidak support reverse lookup city->province dengan mudah,
                // kita biarkan user pilih ulang jika ingin ganti.
            }
        });

    // Load Kota saat Provinsi ganti
    provinsiSelect.addEventListener('change', function() {
        const provId = this.value;
        kotaSelect.innerHTML = '<option value="">Memuat...</option>';
        kotaSelect.disabled = true;

        if(!provId) return;

        fetch(`../api/rajaongkir.php?action=city&province=${provId}`)
            .then(res => res.json())
            .then(data => {
                if(data.rajaongkir.status.code === 200) {
                    kotaSelect.innerHTML = '<option value="">Pilih Kota/Kabupaten...</option>';
                    data.rajaongkir.results.forEach(city => {
                        // Cek apakah ini kota yang tersimpan sebelumnya?
                        const isSelected = city.city_id == savedCityId ? 'selected' : '';
                        kotaSelect.innerHTML += `<option value="${city.city_id}" ${isSelected}>${city.type} ${city.city_name}</option>`;
                    });
                    kotaSelect.disabled = false;
                }
            });
    });
</script>

