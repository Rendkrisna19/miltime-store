<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 

// PROTEKSI
if (!$is_verified) {
    echo "<script>alert('Toko belum diverifikasi.'); window.location='index.php';</script>";
    exit;
}

$shop_id = $shop['id'];

// Handle Request Penarikan
if (isset($_POST['withdraw'])) {
    $amount = $_POST['amount'];
    // Cek saldo langsung dari DB untuk keamanan
    $stmtCheck = $conn->prepare("SELECT balance FROM shops WHERE id = ?");
    $stmtCheck->execute([$shop_id]);
    $realBalance = $stmtCheck->fetchColumn();

    if ($amount > $realBalance) {
        $error = "Saldo tidak mencukupi! Saldo server: Rp " . number_format($realBalance,0,',','.');
    } elseif ($amount < 10000) {
        $error = "Minimal penarikan Rp 10.000";
    } else {
        try {
            $conn->beginTransaction();
            // 1. Kurangi Saldo
            $stmtDec = $conn->prepare("UPDATE shops SET balance = balance - ? WHERE id = ?");
            $stmtDec->execute([$amount, $shop_id]);
            
            // 2. Catat Withdrawal
            $stmtWd = $conn->prepare("INSERT INTO withdrawals (shop_id, amount, status) VALUES (?, ?, 'pending')");
            $stmtWd->execute([$shop_id, $amount]);

            // 3. Catat Log (Out)
            $stmtLog = $conn->prepare("INSERT INTO shop_balance_logs (shop_id, order_id, amount, type, description) VALUES (?, 0, ?, 'out', 'Penarikan Dana')");
            $stmtLog->execute([$shop_id, $amount]);

            $conn->commit();
            echo "<script>alert('Penarikan berhasil diajukan!'); window.location='keuangan.php';</script>";
        } catch (Exception $e) {
            $conn->rollBack();
            $error = "Gagal: " . $e->getMessage();
        }
    }
}

// Ambil History Awal
$stmtLog = $conn->prepare("SELECT * FROM shop_balance_logs WHERE shop_id = ? ORDER BY created_at DESC LIMIT 10");
$stmtLog->execute([$shop_id]);
$logs = $stmtLog->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="bg-white shadow-sm z-10 p-6 flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800 font-poppins">Keuangan Toko</h2>
        <div class="flex items-center gap-2 text-xs text-green-600 bg-green-50 px-3 py-1 rounded-full">
            <span class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
            Live Update
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            
            <div id="balanceCard" class="bg-gray-900 text-white rounded-2xl p-6 shadow-lg relative overflow-hidden transition-colors duration-500">
                <div class="absolute right-0 top-0 opacity-10 transform translate-x-4 -translate-y-4">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z" /><path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h14a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd" /></svg>
                </div>
                <p class="text-gray-400 text-sm font-medium uppercase tracking-wider mb-1">Saldo Bisa Ditarik</p>
                
                <h3 class="text-4xl font-bold flex items-center gap-1">
                    Rp <span id="balanceDisplay"><?= number_format($shop['balance'], 0, ',', '.') ?></span>
                </h3>
                
                <p class="text-xs text-gray-400 mt-4 flex items-center gap-1">
                    <i class="bi bi-bank"></i> 
                    <?= htmlspecialchars($shop['bank_name']) ?> - <?= htmlspecialchars($shop['bank_account']) ?>
                </p>
            </div>

            <div class="md:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold text-gray-800 mb-4">Ajukan Penarikan Dana</h3>
                <?php if(isset($error)): ?><div class="bg-red-100 text-red-700 p-3 rounded mb-4 text-sm"><?= $error ?></div><?php endif; ?>
                
                <form method="POST" class="flex flex-col md:flex-row items-end gap-4">
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nominal (Min. 10.000)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-3.5 text-gray-400 font-bold">Rp</span>
                            <input type="number" name="amount" id="withdrawAmount" min="10000" max="<?= $shop['balance'] ?>" required 
                                   class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-800 outline-none text-lg font-bold text-gray-800">
                        </div>
                    </div>
                    <button type="submit" name="withdraw" class="w-full md:w-auto px-8 py-3.5 bg-gray-900 text-white font-bold rounded-xl hover:bg-gray-800 transition transform hover:-translate-y-0.5 shadow-md">
                        Tarik Sekarang
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Riwayat Mutasi Terakhir</h3>
                <button onclick="location.reload()" class="p-2 hover:bg-gray-50 rounded-full text-gray-500"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
            
            <div id="logContainer">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                        <tr><th class="px-6 py-4">Tanggal</th><th class="px-6 py-4">Keterangan</th><th class="px-6 py-4 text-right">Nominal</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <?php foreach($logs as $log): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-gray-500 whitespace-nowrap"><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                            <td class="px-6 py-4 font-medium text-gray-700"><?= htmlspecialchars($log['description']) ?></td>
                            <td class="px-6 py-4 text-right font-bold <?= $log['type']=='in' ? 'text-green-600' : 'text-red-600' ?>">
                                <?= $log['type']=='in' ? '+' : '-' ?> Rp <?= number_format($log['amount'], 0, ',', '.') ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
    let currentBalance = <?= (float)$shop['balance'] ?>;

    function checkBalance() {
        fetch('seller_api.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    let newBalance = parseFloat(data.balance);

                    // Hanya update jika saldo berubah (tambah/kurang)
                    if (newBalance !== currentBalance) {
                        
                        // 1. Efek Visual (Flash Hijau jika tambah, Merah jika kurang)
                        const card = document.getElementById('balanceCard');
                        if (newBalance > currentBalance) {
                            card.classList.remove('bg-gray-900');
                            card.classList.add('bg-green-600'); // Flash Hijau
                            setTimeout(() => {
                                card.classList.remove('bg-green-600');
                                card.classList.add('bg-gray-900');
                            }, 1000);
                        }

                        // 2. Update Angka Text
                        document.getElementById('balanceDisplay').innerText = data.formatted;
                        
                        // 3. Update Input Max Attribute
                        const inputWd = document.getElementById('withdrawAmount');
                        if(inputWd) inputWd.setAttribute('max', newBalance);

                        // 4. Reload Tabel Log secara otomatis (Opsional, atau reload page)
                        // Untuk simpelnya, kita bisa reload halaman jika saldo berubah drastis agar tabel log update
                        // location.reload(); 
                        
                        // Update variabel state
                        currentBalance = newBalance;
                    }
                }
            })
            .catch(err => console.error('Connection error:', err));
    }

    // Cek setiap 3 detik
    setInterval(checkBalance, 3000);
</script>