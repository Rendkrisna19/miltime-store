<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

// PROTEKSI: Jika belum verified, tendang balik
if (!$is_verified) {
    echo "<script>alert('Toko Anda belum diverifikasi Admin. Silakan lengkapi data di Pengaturan Toko.'); window.location='index.php';</script>";
    exit;
}

$shop_id = $shop['id'];

// Cek Mode: Tambah atau Edit
$isEdit = false;
$data = [
    'name' => '', 'price' => '', 'sale_price' => '', 'weight' => '', 
    'stock' => '', 'description' => '', 'image' => '', 'is_active' => 1
];

if (isset($_GET['id'])) {
    $isEdit = true;
    // Pastikan produk milik toko ini (Security Check)
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND shop_id = ?");
    $stmt->execute([$_GET['id'], $shop_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($row) {
        $data = $row;
    } else {
        echo "<script>alert('Produk tidak ditemukan atau bukan milik Anda!'); window.location='produk.php';</script>";
        exit;
    }
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 border-b border-gray-100">
        <div class="flex items-center gap-4">
            <a href="produk.php" class="p-2 rounded-lg hover:bg-gray-100 text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">
                <?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?>
            </h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <form action="produk_proses.php" method="POST" enctype="multipart/form-data" class="max-w-5xl mx-auto">
            
            <input type="hidden" name="id" value="<?= $data['id'] ?? '' ?>">
            <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
            <input type="hidden" name="old_image" value="<?= $data['image'] ?>">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- KOLOM KIRI: Form Utama -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Informasi Dasar</h3>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Produk</label>
                            <input type="text" name="name" required value="<?= htmlspecialchars($data['name']) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none transition">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                            <textarea name="description" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none transition"><?= htmlspecialchars($data['description']) ?></textarea>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Harga & Inventaris</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Harga Asli (Rp)</label>
                                <input type="number" name="price" required value="<?= $data['price'] ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Harga Promo (Opsional)</label>
                                <input type="number" name="sale_price" value="<?= $data['sale_price'] ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-red-500 outline-none text-red-600" placeholder="Kosongkan jika tidak promo">
                            </div>
                        </div>

                        <hr class="my-6 border-gray-100">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Stok</label>
                                <input type="number" name="stock" required value="<?= $data['stock'] ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Berat (Gram)</label>
                                <div class="relative">
                                    <input type="number" name="weight" required value="<?= $data['weight'] ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                                    <span class="absolute right-4 top-2 text-gray-400 text-sm font-bold">Gr</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: Media & Status -->
                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Foto Produk</h3>
                        
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-4 text-center cursor-pointer hover:bg-gray-50 transition relative" id="uploadArea">
                            <img id="imgPreview" src="<?= $data['image'] ? '../assets/images/'.$data['image'] : '' ?>" class="<?= $data['image'] ? 'block' : 'hidden' ?> w-full h-48 object-cover rounded-lg mb-4 mx-auto">
                            
                            <div id="uploadPlaceholder" class="<?= $data['image'] ? 'hidden' : 'block' ?> py-8">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <p class="text-sm text-gray-500 mt-1">Upload Foto</p>
                            </div>

                            <input type="file" name="image" id="imageInput" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" accept="image/*" <?= $isEdit ? '' : 'required' ?>>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Status</h3>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-700 text-sm">Tampilkan di Toko?</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" class="sr-only peer" <?= $data['is_active'] ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-gray-900 text-white font-bold py-3 px-4 rounded-xl hover:bg-gray-800 transition shadow-lg">
                        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' ?>
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<script>
    const imageInput = document.getElementById('imageInput');
    const imgPreview = document.getElementById('imgPreview');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');

    imageInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imgPreview.src = e.target.result;
                imgPreview.classList.remove('hidden');
                uploadPlaceholder.classList.add('hidden');
            }
            reader.readAsDataURL(file);
        }
    });
</script>

