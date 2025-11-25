<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// --- HANDLE AKSI (APPROVE / REJECT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wd_id = $_POST['wd_id'];
    $action = $_POST['action']; // 'approve' atau 'reject'

    try {
        $conn->beginTransaction();

        // Ambil Data Penarikan
        $stmtGet = $conn->prepare("SELECT * FROM withdrawals WHERE id = ?");
        $stmtGet->execute([$wd_id]);
        $wd = $stmtGet->fetch(PDO::FETCH_ASSOC);

        if (!$wd || $wd['status'] != 'pending') {
            throw new Exception("Data tidak valid atau sudah diproses.");
        }

        if ($action === 'approve') {
            // 1. Update Status jadi Approved
            // (Asumsi: Admin sudah transfer manual via M-Banking)
            $stmtUpd = $conn->prepare("UPDATE withdrawals SET status = 'approved' WHERE id = ?");
            $stmtUpd->execute([$wd_id]);
            
            $msg = "Penarikan disetujui! Status diperbarui.";
            $msg_type = "success";

        } elseif ($action === 'reject') {
            // 1. Update Status jadi Rejected
            $stmtUpd = $conn->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ?");
            $stmtUpd->execute([$wd_id]);

            // 2. REFUND SALDO KE TOKO (PENTING!)
            $stmtRefund = $conn->prepare("UPDATE shops SET balance = balance + ? WHERE id = ?");
            $stmtRefund->execute([$wd['amount'], $wd['shop_id']]);

            // 3. Catat Log Refund
            $stmtLog = $conn->prepare("INSERT INTO shop_balance_logs (shop_id, order_id, amount, type, description) VALUES (?, 0, ?, 'in', 'Refund Penarikan Ditolak')");
            $stmtLog->execute([$wd['shop_id'], $wd['amount']]);

            $msg = "Penarikan ditolak. Saldo dikembalikan ke Seller.";
            $msg_type = "warning";
        }

        $conn->commit();
        echo "<script>alert('$msg'); window.location='penarikan.php';</script>";

    } catch (Exception $e) {
        $conn->rollBack();
        echo "<script>alert('Gagal: " . $e->getMessage() . "');</script>";
    }
}

// --- FILTER TABS ---
$tab = $_GET['tab'] ?? 'pending'; // pending | history
$sql = "SELECT w.*, s.name as shop_name, s.bank_name, s.bank_account, s.bank_holder 
        FROM withdrawals w 
        JOIN shops s ON w.shop_id = s.id ";

if ($tab == 'pending') {
    $sql .= " WHERE w.status = 'pending' ORDER BY w.created_at ASC";
} else {
    $sql .= " WHERE w.status != 'pending' ORDER BY w.created_at DESC LIMIT 50";
}

$stmt = $conn->query($sql);
$withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Manajemen Penarikan Dana</h2>
        <p class="text-sm text-gray-500 mt-1">Proses permintaan pencairan saldo dari Seller.</p>
        
        <div class="flex gap-4 mt-6 border-b border-gray-200">
            <a href="penarikan.php?tab=pending" class="pb-2 px-4 text-sm font-medium transition border-b-2 <?= $tab == 'pending' ? 'border-gray-900 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                Permintaan Baru <span class="ml-1 bg-red-100 text-red-600 text-xs px-2 py-0.5 rounded-full"><?= count($withdrawals) ?></span>
            </a>
            <a href="penarikan.php?tab=history" class="pb-2 px-4 text-sm font-medium transition border-b-2 <?= $tab == 'history' ? 'border-gray-900 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700' ?>">
                Riwayat Proses
            </a>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs font-semibold">
                        <tr>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Nama Toko</th>
                            <th class="px-6 py-4">Info Rekening (Transfer Ke)</th>
                            <th class="px-6 py-4">Nominal</th>
                            <th class="px-6 py-4 text-center">Status</th>
                            <?php if($tab == 'pending'): ?>
                            <th class="px-6 py-4 text-right">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if(count($withdrawals) > 0): ?>
                            <?php foreach($withdrawals as $row): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">
                                    <?= date('d M Y H:i', strtotime($row['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 font-medium text-gray-800">
                                    <?= htmlspecialchars($row['shop_name']) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-800"><?= htmlspecialchars($row['bank_name']) ?></span>
                                        <span class="font-mono text-gray-600"><?= htmlspecialchars($row['bank_account']) ?></span>
                                        <span class="text-xs text-gray-400">a.n <?= htmlspecialchars($row['bank_holder']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-bold text-lg text-gray-800">
                                    Rp <?= number_format($row['amount'], 0, ',', '.') ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <?php if($row['status'] == 'pending'): ?>
                                        <span class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs font-bold">Menunggu</span>
                                    <?php elseif($row['status'] == 'approved'): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Disetujui</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs font-bold">Ditolak</span>
                                    <?php endif; ?>
                                </td>
                                
                                <?php if($tab == 'pending'): ?>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="POST" onsubmit="return confirm('Yakin tolak? Saldo akan dikembalikan ke toko.')">
                                            <input type="hidden" name="wd_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition tooltip" title="Tolak & Refund">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </form>

                                        <form method="POST" onsubmit="return confirm('Pastikan Anda SUDAH TRANSFER MANUAL ke rekening tersebut. Lanjutkan?')">
                                            <input type="hidden" name="wd_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button class="flex items-center gap-1 px-4 py-2 bg-green-600 text-white rounded-lg text-xs font-bold hover:bg-green-700 transition shadow-md">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                Transfer Selesai
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-10 text-center text-gray-400">
                                    Tidak ada data penarikan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php include 'templates/footer.php'; ?>