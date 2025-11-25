<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Init Variables
$roleURL = $_GET['role'] ?? 'user';
$isEdit = false;
$data = ['name'=>'', 'email'=>'', 'phone'=>'', 'role'=> $roleURL];

if (isset($_GET['id'])) {
    $isEdit = true;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $temp = $stmt->fetch(PDO::FETCH_ASSOC);
    if($temp) $data = $temp;
}
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 border-b border-gray-100">
        <div class="flex items-center gap-4">
            <a href="users.php?role=<?= $roleURL ?>" class="p-2 rounded-lg hover:bg-gray-100 text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins">
                <?= $isEdit ? 'Edit User' : 'Tambah User Baru' ?>
            </h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
            
            <form action="users_proses.php" method="POST">
                <input type="hidden" name="id" value="<?= $data['id'] ?? '' ?>">
                <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
                <input type="hidden" name="redirect_role" value="<?= $roleURL ?>">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                    <input type="text" name="name" required value="<?= htmlspecialchars($data['name']) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" required value="<?= htmlspecialchars($data['email']) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">No HP / WhatsApp</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role Akses</label>
                        <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none bg-white">
                            <option value="user" <?= $data['role']=='user'?'selected':'' ?>>Customer (User)</option>
                            <option value="staff" <?= $data['role']=='staff'?'selected':'' ?>>Staff Gudang</option>
                            <option value="admin" <?= $data['role']=='admin'?'selected':'' ?>>Administrator</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Password 
                            <?php if($isEdit): ?>
                                <span class="text-xs text-gray-400 font-normal ml-1">(Kosongkan jika tidak ingin mengganti)</span>
                            <?php endif; ?>
                        </label>
                        <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none" placeholder="********">
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 flex justify-end">
                    <button type="submit" class="bg-gray-900 text-white px-8 py-3 rounded-xl font-bold hover:bg-gray-800 transition shadow-lg">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
<?php include 'templates/footer.php'; ?>