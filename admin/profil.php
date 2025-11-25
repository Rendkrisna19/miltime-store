<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Ambil data user saat ini
$id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$profile_img_url = 'https://ui-avatars.com/api/?name='.urlencode($admin['name']).'&background=111827&color=fff';
if (!empty($admin['profile_img'])) {
    $profile_img_url = '../assets/images/profiles/' . htmlspecialchars($admin['profile_img']);
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Pengaturan Profil</h2>
        <p class="text-sm text-gray-500">Kelola akun administrator Anda</p>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <?php if(isset($_GET['status'])): ?>
            <div class="mb-6 p-4 rounded-xl <?= $_GET['status']=='success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200' ?>">
                <?= htmlspecialchars($_GET['msg'] ?? ($_GET['status']=='success' ? 'Perubahan berhasil disimpan!' : 'Terjadi kesalahan.')) ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl">
            
            <!-- FORM INFO DASAR & FOTO PROFIL -->
            <div class="md:col-span-2 bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-6 border-b border-gray-100 pb-4">Informasi Akun</h3>

                <!-- Form WAJIB 'enctype' untuk upload file -->
                <form action="profil_proses.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_info">
                    <input type="hidden" name="old_image" value="<?= htmlspecialchars($admin['profile_img']) ?>">
                    
                    <!-- Area Upload Foto -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Foto Profil</label>
                        <div class="flex items-center gap-4">
                            <!-- Image Preview -->
                            <img id="imgPreview" src="<?= $profile_img_url ?>" alt="Avatar" class="w-20 h-20 rounded-full object-cover bg-gray-200 border border-gray-200">
                            <div>
                                <input type="file" name="profile_img" id="imageInput" accept="image/png, image/jpeg" class="block w-full text-sm text-gray-500
                                    file:mr-4 file:py-2 file:px-4
                                    file:rounded-full file:border-0
                                    file:text-sm file:font-semibold
                                    file:bg-gray-100 file:text-gray-800
                                    hover:file:bg-gray-200 cursor-pointer"/>
                                <p class="text-xs text-gray-400 mt-1">PNG atau JPG (Maks. 2MB).</p>
                            </div>
                        </div>
                    </div>

                    <!-- Nama -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($admin['name']) ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                    </div>

                    <!-- Email -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                    </div>

                    <button type="submit" class="bg-gray-900 text-white px-8 py-3 rounded-xl font-bold hover:bg-gray-800 transition shadow-lg">
                        Simpan Informasi
                    </button>
                </form>
            </div>

            <!-- FORM GANTI PASSWORD -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-6 border-b border-gray-100 pb-4">Keamanan</h3>

                <form action="profil_proses.php" method="POST">
                    <input type="hidden" name="action" value="update_password">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password Lama</label>
                        <input type="password" name="old_password" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none" placeholder="••••••">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru</label>
                        <input type="password" name="new_password" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none" placeholder="Minimal 6 karakter">
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none" placeholder="Ulangi password baru">
                    </div>

                    <button type="submit" class="bg-red-600 text-white px-6 py-3 rounded-xl font-bold hover:bg-red-700 transition w-full">
                        Update Password
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<!-- JS untuk Image Preview -->
<script>
    document.getElementById('imageInput').addEventListener('change', function(event) {
        const [file] = event.target.files;
        if (file) {
            document.getElementById('imgPreview').src = URL.createObjectURL(file);
        }
    });
</script>

<?php include 'templates/footer.php'; ?>