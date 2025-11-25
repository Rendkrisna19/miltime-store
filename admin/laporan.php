<?php 
include 'templates/header.php'; 
include 'templates/sidebar.php'; 
require_once '../config/database.php';

// Default: Tanggal awal bulan s/d hari ini
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-d');

// Query Laporan (Hanya yang statusnya 'completed' / selesai)
$sql = "SELECT o.*, u.name as customer_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.status = 'completed' 
        AND DATE(o.created_at) BETWEEN ? AND ?
        ORDER BY o.created_at ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$tgl_mulai, $tgl_selesai]);
$laporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung Total Pendapatan
$total_pendapatan = 0;
foreach($laporan as $row) $total_pendapatan += $row['grand_total'];
?>

<style>
    /* CSS KHUSUS CETAK (Hanya aktif saat CTRL+P atau klik tombol Cetak) */
    @media print {
        @page { size: A4; margin: 2cm; }
        body { background: white; -webkit-print-color-adjust: exact; }
        aside, header, .no-print, #sidebarToggle { display: none !important; }
        main { margin: 0; padding: 0; width: 100%; overflow: visible; }
        .print-header { display: block !important; }
        .shadow-sm, .rounded-2xl, .border { box-shadow: none !important; border: none !important; border-radius: 0 !important; }
        table { border: 1px solid #000 !important; width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000 !important; padding: 8px !important; }
    }
    .print-header { display: none; }
</style>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    
    <header class="bg-white shadow-sm z-10 p-6 no-print">
        <div class="flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 font-poppins">Laporan Penjualan</h2>
                <p class="text-sm text-gray-500">Rekap transaksi sukses (Completed)</p>
            </div>
            
            <form method="GET" class="flex items-center gap-2 bg-gray-100 p-2 rounded-xl">
                <input type="date" name="tgl_mulai" value="<?= $tgl_mulai ?>" class="bg-white border-none rounded-lg px-3 py-2 text-sm focus:ring-0">
                <span class="text-gray-400">-</span>
                <input type="date" name="tgl_selesai" value="<?= $tgl_selesai ?>" class="bg-white border-none rounded-lg px-3 py-2 text-sm focus:ring-0">
                <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-gray-800 transition">Filter</button>
            </form>

            <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2.5 rounded-xl font-medium hover:bg-blue-700 transition shadow-lg flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Cetak PDF
            </button>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
        
        <div class="print-header text-center mb-8 border-b-2 border-gray-800 pb-4">
            <h1 class="text-3xl font-bold text-gray-900">MILTIME STORE</h1>
            <p class="text-gray-600">Laporan Penjualan Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)) ?></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 no-print">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-sm text-gray-500">Total Transaksi</p>
                <p class="text-2xl font-bold text-gray-800"><?= count($laporan) ?> Order</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-sm text-gray-500">Total Pendapatan</p>
                <p class="text-2xl font-bold text-green-600">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 text-gray-600 text-xs uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Invoice</th>
                        <th class="px-6 py-4">Pelanggan</th>
                        <th class="px-6 py-4 text-right">Total Belanja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php if(count($laporan) > 0): ?>
                        <?php $no=1; foreach($laporan as $row): ?>
                        <tr>
                            <td class="px-6 py-4 text-center text-gray-500"><?= $no++ ?></td>
                            <td class="px-6 py-4"><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                            <td class="px-6 py-4 font-mono font-bold"><?= $row['invoice_number'] ?></td>
                            <td class="px-6 py-4"><?= htmlspecialchars($row['customer_name']) ?></td>
                            <td class="px-6 py-4 text-right font-bold text-gray-800">Rp <?= number_format($row['grand_total'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-gray-50 font-bold border-t-2 border-gray-200">
                            <td colspan="4" class="px-6 py-4 text-right uppercase">Total Pendapatan</td>
                            <td class="px-6 py-4 text-right text-lg">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="5" class="p-8 text-center text-gray-400">Tidak ada data penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="print-header mt-10 flex justify-end">
            <div class="text-center w-48">
                <p class="mb-20">Admin Pengelola,</p>
                <p class="font-bold underline"><?= $_SESSION['name'] ?></p>
            </div>
        </div>

    </main>
</div>

<?php include 'templates/footer.php'; ?>