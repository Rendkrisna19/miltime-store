<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Ambil Role dari URL, Default ke 'user'
$role = $_GET['role'] ?? 'user';

// Judul Halaman Dinamis
$titles = [
    'user' => 'Data Customer',
    'staff' => 'Data Staff',
    'admin' => 'Data Administrator'
];
$pageTitle = $titles[$role] ?? 'Data User';

// Query Data
$stmt = $conn->prepare("SELECT * FROM users WHERE role = ? ORDER BY created_at DESC");
$stmt->execute([$role]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 font-poppins"><?= $pageTitle ?></h2>
            <p class="text-sm text-gray-500">Manajemen akun role: <span class="font-bold uppercase"><?= $role ?></span></p>
        </div>
        <a href="users_form.php?role=<?= $role ?>" class="bg-gray-900 text-white px-5 py-2.5 rounded-xl font-medium hover:bg-gray-800 transition shadow-lg flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            Tambah Baru
        </a>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider font-semibold">
                        <tr>
                            <th class="px-6 py-4">Nama User</th>
                            <th class="px-6 py-4">Kontak</th>
                            <th class="px-6 py-4">Terdaftar</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php if(count($users) > 0): ?>
                            <?php foreach($users as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center font-bold text-gray-600">
                                            <?= strtoupper(substr($row['name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800"><?= htmlspecialchars($row['name']) ?></p>
                                            <span class="text-xs bg-gray-100 px-2 py-0.5 rounded text-gray-500 capitalize"><?= $row['role'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-gray-700"><?= htmlspecialchars($row['email']) ?></p>
                                    <p class="text-gray-500 text-xs"><?= $row['phone'] ?? '-' ?></p>
                                </td>
                                <td class="px-6 py-4 text-gray-500">
                                    <?= date('d M Y', strtotime($row['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="users_form.php?id=<?= $row['id'] ?>&role=<?= $role ?>" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                        
                                        <?php if($row['id'] != $_SESSION['user_id']): ?>
                                            <a href="users_proses.php?action=delete&id=<?= $row['id'] ?>&role=<?= $role ?>" onclick="return confirm('Hapus user ini selamanya?')" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="p-8 text-center text-gray-400">Belum ada data user.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php include 'templates/footer.php'; ?>