<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $komisi = $_POST['komisi'];
    $stmt = $conn->prepare("UPDATE admin_settings SET setting_value = ? WHERE setting_key = 'app_commission_percent'");
    $stmt->execute([$komisi]);
    echo "<script>alert('Potongan berhasil diupdate!'); window.location='pengaturan_komisi.php';</script>";
}

// Ambil Data Saat Ini
$stmt = $conn->query("SELECT setting_value FROM admin_settings WHERE setting_key = 'app_commission_percent'");
$current_commission = $stmt->fetchColumn();
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Pengaturan Keuangan</h2>
    </header>

    <main class="p-6">
        <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 max-w-xl">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Potongan Aplikasi (Fee Marketplace)</h3>
            <p class="text-sm text-gray-500 mb-6">Persentase ini akan dipotong otomatis dari total penjualan seller setiap kali pesanan selesai.</p>
            
            <form method="POST">
                <label class="block text-sm font-medium text-gray-700 mb-2">Persentase Potongan (%)</label>
                <div class="flex items-center gap-4">
                    <input type="number" name="komisi" value="<?= $current_commission ?>" min="0" max="100" required 
                           class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-gray-800 outline-none text-lg font-bold">
                    <span class="text-gray-500 font-bold text-xl">%</span>
                </div>
                
                <button type="submit" class="mt-6 w-full bg-gray-900 text-white font-bold py-3 rounded-xl hover:bg-gray-800 transition shadow-lg">
                    Simpan Pengaturan
                </button>
            </form>
        </div>
    </main>
</div>
<?php include 'templates/footer.php'; ?>