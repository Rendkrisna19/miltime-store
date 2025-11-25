<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$userInitials = isset($_SESSION['name']) ? strtoupper(substr($_SESSION['name'], 0, 1)) : 'U';

// 2. Ambil Data Cart dari Session
$cart_session = $_SESSION['cart'] ?? [];

if (empty($cart_session)) {
    echo "<script>alert('Keranjang kosong!'); window.location='index.php';</script>";
    exit;
}

// 3. Query Database untuk Grouping Toko
$product_ids = array_keys($cart_session);
$placeholders = implode(',', array_fill(0, count($product_ids), '?'));

// Ambil data produk TERBARU dari database (Stok, Harga, Berat)
$sql = "SELECT p.id as product_id, p.name, p.price, p.sale_price, p.weight, p.image, p.stock,
               s.id as shop_id, s.name as shop_name, s.city_id as shop_city, s.is_verified
        FROM products p
        JOIN shops s ON p.shop_id = s.id
        WHERE p.id IN ($placeholders)";

$stmt = $conn->prepare($sql);
$stmt->execute($product_ids);
$db_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Susun Array Grouping
$grouped_cart = [];
$total_product_price = 0;
$total_global_weight = 0;

foreach ($db_products as $prod) {
    $pid = $prod['product_id'];
    
    // Validasi Session vs Stok Real
    // Jika session qty > stok db, paksa turunkan qty di session
    $qty_requested = $cart_session[$pid]['qty']; 
    if ($qty_requested > $prod['stock']) {
        $qty_requested = $prod['stock'];
        $_SESSION['cart'][$pid]['qty'] = $prod['stock']; // Update session
    }
    
    $qty = $qty_requested;
    
    $final_price = ($prod['sale_price'] > 0) ? $prod['sale_price'] : $prod['price'];
    $subtotal_item = $final_price * $qty;
    $weight_item = $prod['weight'] * $qty;

    $shop_id = $prod['shop_id'];
    
    if (!isset($grouped_cart[$shop_id])) {
        $grouped_cart[$shop_id] = [
            'info' => [
                'id' => $shop_id,
                'name' => $prod['shop_name'],
                'city_id' => $prod['shop_city'],
                'is_verified' => $prod['is_verified']
            ],
            'items' => [],
            'shop_total_weight' => 0
        ];
    }

    $prod['qty_cart'] = $qty;
    $prod['final_price'] = $final_price;
    
    $grouped_cart[$shop_id]['items'][] = $prod;
    $grouped_cart[$shop_id]['shop_total_weight'] += $weight_item;

    $total_product_price += $subtotal_item;
    $total_global_weight += $weight_item;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Checkout | Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Roboto', 'sans-serif'] },
                    colors: {
                        shopee: {
                            primary: '#ee4d2d',
                            hover: '#d73211',
                            bg: '#f5f5f5',
                            border: '#e5e7eb'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f5f5f5; }
        .address-border {
            background-image: repeating-linear-gradient(45deg, #7499ff, #7499ff 30px, transparent 0, transparent 41px, #ff5c5c 41px, #ff5c5c 71px, transparent 0, transparent 82px);
            height: 3px;
        }
        /* Loading Overlay */
        #loading-overlay {
            display: none;
            position: fixed; top:0; left:0; width:100%; height:100%;
            background: rgba(255,255,255,0.7); z-index: 9999;
            align-items: center; justify-content: center;
        }
    </style>
</head>

<body class="text-gray-800 pb-32">

    <div id="loading-overlay">
        <div class="flex flex-col items-center">
            <div class="w-10 h-10 border-4 border-shopee-primary border-t-transparent rounded-full animate-spin"></div>
            <p class="mt-2 font-medium text-shopee-primary">Mengupdate Keranjang...</p>
        </div>
    </div>

    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
        <div class="container mx-auto px-4 max-w-[1200px] h-20 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <a href="index.php" class="text-gray-500 hover:text-shopee-primary text-2xl">
                    <i class="bi bi-arrow-left"></i>
                </a>
                
                <div class="w-[1px] h-6 bg-gray-300 mx-2 hidden md:block"></div>

                <a href="index.php" class="text-2xl font-bold text-shopee-primary flex items-center gap-2 no-underline">
                    <i class="bi bi-bag-check-fill"></i> Miltime
                </a>
                <div class="w-[1px] h-6 bg-shopee-primary hidden md:block"></div>
                <span class="text-xl text-gray-700 hidden md:block">Checkout</span>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-2 md:px-4 max-w-[1200px] mt-6">
        <form id="checkoutForm" action="checkout_proses.php" method="POST">
            
            <input type="hidden" name="cart_data" value='<?= json_encode($grouped_cart) ?>'>
            <input type="hidden" name="grand_total" id="inputGrandTotal" value="<?= $total_product_price ?>">
            <input type="hidden" name="subtotal" value="<?= $total_product_price ?>">
            <input type="hidden" name="shipping_cost" id="inputTotalShipping" value="0">

            <div class="bg-white shadow-sm rounded-sm mb-4 overflow-hidden">
                <div class="p-6 pb-0">
                    <div class="flex items-center gap-2 text-shopee-primary mb-4">
                        <i class="bi bi-geo-alt-fill"></i>
                        <h2 class="font-bold text-lg">Alamat Pengiriman</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div class="space-y-3">
                            <input type="text" name="recipient_name" required class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 outline-none text-sm" placeholder="Nama Lengkap">
                            <input type="tel" name="recipient_phone" required class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 outline-none text-sm" placeholder="Nomor Telepon">
                        </div>
                        <div class="space-y-3">
                            <select id="provinsi" name="province_id" required class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 outline-none text-sm bg-white">
                                <option value="">Pilih Provinsi...</option>
                            </select>
                            <div class="flex gap-2">
                                <select id="kota" name="city_id" required disabled class="w-1/2 px-3 py-2 border border-gray-300 rounded-sm bg-gray-50 outline-none text-sm">
                                    <option value="">Kota/Kab...</option>
                                </select>
                                <select id="kecamatan" name="subdistrict_id" required disabled class="w-1/2 px-3 py-2 border border-gray-300 rounded-sm bg-gray-50 outline-none text-sm">
                                    <option value="">Kecamatan...</option>
                                </select>
                            </div>
                            <input type="hidden" name="province_name" id="province_name">
                            <input type="hidden" name="city_name" id="city_name">
                            <input type="hidden" name="subdistrict_name" id="subdistrict_name">
                        </div>
                        <div class="md:col-span-2 space-y-3">
                            <input type="text" name="postal_code" class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 outline-none text-sm" placeholder="Kode Pos">
                            <textarea name="address_detail" rows="2" required class="w-full px-3 py-2 border border-gray-300 rounded-sm focus:border-gray-500 outline-none resize-none text-sm" placeholder="Nama Jalan, Gedung, No. Rumah..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="address-border w-full mt-4"></div>
            </div>

            <div class="bg-white shadow-sm rounded-sm mb-4">
                <div class="hidden md:flex items-center px-6 py-4 border-b text-sm text-gray-500">
                    <div class="w-6/12 font-medium">Produk Dipesan</div>
                    <div class="w-2/12 text-center font-medium">Harga Satuan</div>
                    <div class="w-2/12 text-center font-medium">Jumlah</div>
                    <div class="w-2/12 text-right font-medium">Subtotal Produk</div>
                </div>

                <?php foreach ($grouped_cart as $shop_id => $shopData): ?>
                <div class="shop-container" data-shop-id="<?= $shop_id ?>" data-weight="<?= $shopData['shop_total_weight'] ?>" data-origin="<?= $shopData['info']['city_id'] ?>">
                    
                    <div class="px-6 py-4 border-b border-dashed bg-gray-50 flex items-center gap-2">
                        <i class="bi bi-shop text-gray-700"></i>
                        <span class="font-bold text-sm"><?= htmlspecialchars($shopData['info']['name']) ?></span>
                        <?php if($shopData['info']['is_verified']): ?>
                            <span class="bg-shopee-primary text-white text-[10px] px-1 py-0.5 rounded-sm">Official</span>
                        <?php endif; ?>
                    </div>

                    <?php foreach ($shopData['items'] as $item): ?>
                    <div class="px-6 py-4 flex flex-col md:flex-row items-center border-b border-gray-100 last:border-0">
                        <div class="w-full md:w-6/12 flex items-start gap-4">
                            <img src="<?= $item['image'] ? '../assets/images/'.$item['image'] : 'https://via.placeholder.com/80' ?>" class="w-16 h-16 object-cover border border-gray-200">
                            <div>
                                <p class="text-sm font-medium line-clamp-2"><?= htmlspecialchars($item['name']) ?></p>
                                <p class="text-xs text-gray-400 mt-1">Stok: <?= $item['stock'] ?></p>
                            </div>
                        </div>
                        
                        <div class="w-full md:w-2/12 text-center text-sm hidden md:block">
                            Rp<?= number_format($item['final_price'], 0, ',', '.') ?>
                        </div>
                        
                        <div class="w-full md:w-2/12 flex justify-center my-3 md:my-0">
                            <div class="flex items-center border border-gray-300 rounded-sm h-8">
                                <button type="button" 
                                        onclick="updateCartQty(<?= $item['product_id'] ?>, -1)" 
                                        class="w-8 h-full flex items-center justify-center hover:bg-gray-50 border-r border-gray-300 text-gray-600 disabled:opacity-30 disabled:cursor-not-allowed"
                                        <?= $item['qty_cart'] <= 1 ? 'disabled' : '' ?>>
                                    -
                                </button>
                                
                                <input type="text" value="<?= $item['qty_cart'] ?>" readonly 
                                       class="w-10 h-full text-center text-sm outline-none bg-white text-gray-800 cursor-default">
                                
                                <button type="button" 
                                        onclick="updateCartQty(<?= $item['product_id'] ?>, 1)" 
                                        class="w-8 h-full flex items-center justify-center hover:bg-gray-50 border-l border-gray-300 text-gray-600 disabled:opacity-30 disabled:cursor-not-allowed"
                                        <?= $item['qty_cart'] >= $item['stock'] ? 'disabled' : '' ?>>
                                    +
                                </button>
                            </div>
                        </div>

                        <div class="w-full md:w-2/12 text-right text-sm font-medium text-gray-800 hidden md:block">
                            Rp<?= number_format($item['final_price'] * $item['qty_cart'], 0, ',', '.') ?>
                        </div>
                        
                        <div class="w-full md:hidden flex justify-between items-center mt-2 text-sm">
                            <span class="text-gray-500">Subtotal</span>
                            <span class="font-medium">Rp<?= number_format($item['final_price'] * $item['qty_cart'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="px-6 py-4 bg-[#fafdff] border-t border-dotted border-shopee-primary/30 flex flex-col md:flex-row gap-4 items-start md:items-center">
                        <div class="w-full md:w-4/12 border-r border-gray-200 pr-4">
                            <label class="text-sm text-gray-600 block mb-1">Pesan:</label>
                            <input type="text" class="w-full text-sm border-b border-gray-300 focus:border-gray-500 outline-none py-1 bg-transparent" placeholder="(Opsional) Tinggalkan pesan...">
                        </div>
                        
                        <div class="w-full md:w-8/12 pl-0 md:pl-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-bold text-shopee-primary">Opsi Pengiriman:</span>
                                <span class="text-xs text-gray-500"><?= number_format($shopData['shop_total_weight']) ?> gr</span>
                            </div>

                            <div id="shipping-options-<?= $shop_id ?>" class="shipping-placeholder text-sm text-gray-400">
                                Lengkapi alamat di atas untuk melihat opsi pengiriman.
                            </div>

                            <input type="hidden" name="shipping_cost_shop[<?= $shop_id ?>]" id="cost-shop-<?= $shop_id ?>" value="0" class="shop-shipping-val">
                            <input type="hidden" name="courier_shop[<?= $shop_id ?>]" id="courier-shop-<?= $shop_id ?>">
                        </div>
                    </div>
                </div>
                <div class="h-1 bg-gray-100 w-full"></div>
                <?php endforeach; ?>
            </div>

            <div class="bg-white shadow-sm rounded-sm mb-4 p-6">
                <h2 class="font-bold text-lg mb-4">Metode Pembayaran</h2>
                <div class="flex flex-wrap gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="payment_method" value="INVOICE" class="peer sr-only" checked>
                        <div class="px-4 py-2 border border-gray-200 rounded-sm text-sm hover:text-shopee-primary hover:border-shopee-primary peer-checked:border-shopee-primary peer-checked:text-shopee-primary peer-checked:bg-shopee-primary/5 transition-all">
                            Xendit (Virtual Account / QRIS)
                        </div>
                    </label>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-sm mb-20 p-6">
                 <div class="flex justify-end">
                     <div class="w-full md:w-1/3 space-y-3 text-sm text-gray-600">
                        <div class="flex justify-between">
                            <span>Subtotal Produk</span>
                            <span class="text-gray-800">Rp<?= number_format($total_product_price, 0, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Ongkos Kirim</span>
                            <span id="displayTotalShipping" class="text-gray-800">Rp0</span>
                        </div>
                        <div class="flex justify-between items-center pt-4 border-t border-dotted">
                            <span class="text-lg text-gray-800">Total Pembayaran</span>
                            <span id="displayGrandTotal" class="text-2xl font-bold text-shopee-primary">Rp<?= number_format($total_product_price, 0, ',', '.') ?></span>
                        </div>
                     </div>
                 </div>
            </div>

            <div class="fixed bottom-0 left-0 w-full bg-white border-t shadow-[0_-2px_10px_rgba(0,0,0,0.05)] z-[60]">
                <div class="container mx-auto max-w-[1200px] flex justify-end items-center">
                    <div class="hidden md:flex flex-col items-end mr-6 py-4">
                        <div class="text-sm">Total Pembayaran</div>
                        <div id="stickyGrandTotal" class="text-2xl font-bold text-shopee-primary">Rp<?= number_format($total_product_price, 0, ',', '.') ?></div>
                    </div>
                    <button type="submit" id="payButton" disabled 
                        class="bg-shopee-primary text-white font-medium text-lg px-10 py-6 h-full hover:bg-shopee-hover disabled:bg-gray-300 disabled:cursor-not-allowed transition-colors w-full md:w-auto text-center">
                        Buat Pesanan
                    </button>
                </div>
                <div id="payErrorMsg" class="absolute -top-10 left-0 w-full bg-red-100 text-red-600 text-center text-xs py-2">
                    Mohon lengkapi alamat dan pilih opsi pengiriman.
                </div>
            </div>

        </form>
    </main>

    <script>
        // --- FUNGSI UPDATE QUANTITY REALTIME ---
        function updateCartQty(productId, change) {
            // 1. Tampilkan Overlay Loading
            document.getElementById('loading-overlay').style.display = 'flex';

            // 2. Kirim Request ke API
            fetch('../api/cart_manager.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'update',
                    product_id: productId,
                    qty_change: change
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // 3. Jika sukses, RELOAD halaman untuk hitung ulang Total Harga & Berat Ongkir
                    window.location.reload(); 
                } else {
                    alert('Gagal: ' + data.message);
                    document.getElementById('loading-overlay').style.display = 'none';
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan koneksi');
                document.getElementById('loading-overlay').style.display = 'none';
            });
        }

        // --- SISA SCRIPT RAJAONGKIR (TETAP SAMA) ---
        document.addEventListener('DOMContentLoaded', function() {
            const provinsiSelect = document.getElementById('provinsi');
            const kotaSelect = document.getElementById('kota');
            const kecamatanSelect = document.getElementById('kecamatan');
            const payButton = document.getElementById('payButton');
            const payErrorMsg = document.getElementById('payErrorMsg');
            
            let destSubdistrict = null;
            const baseProductPrice = <?= $total_product_price ?>;

            // Fetch Provinsi
            fetch('../api/rajaongkir.php?action=province')
                .then(res => res.json()).then(data => {
                    if (data.rajaongkir.status.code === 200) {
                        data.rajaongkir.results.forEach(p => {
                            provinsiSelect.innerHTML += `<option value="${p.province_id}" data-name="${p.province}">${p.province}</option>`;
                        });
                    }
                });

            provinsiSelect.addEventListener('change', function() {
                const id = this.value;
                document.getElementById('province_name').value = this.options[this.selectedIndex].dataset.name;
                kotaSelect.innerHTML = '<option>Memuat...</option>';
                kotaSelect.disabled = true;
                kecamatanSelect.innerHTML = '<option>Pilih Kota...</option>';
                kecamatanSelect.disabled = true;
                resetAllShipping();

                fetch(`../api/rajaongkir.php?action=city&province=${id}`).then(r => r.json()).then(d => {
                    kotaSelect.innerHTML = '<option value="">Kota/Kab...</option>';
                    d.rajaongkir.results.forEach(c => {
                        kotaSelect.innerHTML += `<option value="${c.city_id}" data-name="${c.type} ${c.city_name}">${c.type} ${c.city_name}</option>`;
                    });
                    kotaSelect.disabled = false;
                });
            });

            kotaSelect.addEventListener('change', function() {
                const id = this.value;
                document.getElementById('city_name').value = this.options[this.selectedIndex].dataset.name;
                kecamatanSelect.innerHTML = '<option>Memuat...</option>';
                kecamatanSelect.disabled = true;
                resetAllShipping();

                fetch(`../api/rajaongkir.php?action=subdistrict&city=${id}`).then(r => r.json()).then(d => {
                    kecamatanSelect.innerHTML = '<option value="">Kecamatan...</option>';
                    d.rajaongkir.results.forEach(s => {
                        kecamatanSelect.innerHTML += `<option value="${s.subdistrict_id}" data-name="${s.subdistrict_name}">${s.subdistrict_name}</option>`;
                    });
                    kecamatanSelect.disabled = false;
                });
            });

            kecamatanSelect.addEventListener('change', function() {
                destSubdistrict = this.value;
                document.getElementById('subdistrict_name').value = this.options[this.selectedIndex].dataset.name;
                if(destSubdistrict) {
                    calculateAllShops();
                } else {
                    resetAllShipping();
                }
            });

            function resetAllShipping() {
                document.querySelectorAll('.shipping-placeholder').forEach(el => el.innerHTML = 'Lengkapi alamat tujuan.');
                document.querySelectorAll('.shop-shipping-val').forEach(inp => inp.value = 0);
                updateTotal();
            }

            function calculateAllShops() {
                const shops = document.querySelectorAll('.shop-container');
                shops.forEach(shop => {
                    const shopId = shop.dataset.shopId;
                    const originCity = shop.dataset.origin; 
                    const weight = shop.dataset.weight;
                    const container = document.getElementById(`shipping-options-${shopId}`);
                    
                    container.innerHTML = `<div class="text-gray-400 text-xs py-2"><i class="bi bi-arrow-clockwise animate-spin"></i> Memuat Opsi Pengiriman...</div>`;
                    
                    const couriers = 'jne:pos:tiki';
                    fetch(`../api/rajaongkir.php?action=cost&origin=${originCity}&dest=${destSubdistrict}&weight=${weight}&courier=${couriers}`)
                        .then(r => r.json()).then(data => {
                            container.innerHTML = '';
                            if(data.rajaongkir && data.rajaongkir.status.code === 200) {
                                const results = data.rajaongkir.results;
                                let hasCourier = false;
                                results.forEach(c => {
                                    c.costs.forEach(cost => {
                                        hasCourier = true;
                                        let srv = `${c.code.toUpperCase()} ${cost.service}`;
                                        let prc = cost.cost[0].value;
                                        let etd = cost.cost[0].etd.replace('HARI','');
                                        let uniq = `ship_${shopId}_${c.code}_${cost.service.replace(/\s/g, '')}`;
                                        
                                        container.innerHTML += `
                                            <label class="flex justify-between items-center p-3 border-b border-gray-100 cursor-pointer hover:bg-gray-50 transition-colors last:border-0">
                                                <div class="flex items-center gap-3">
                                                    <input type="radio" name="shipping_choice_${shopId}" id="${uniq}" value="${prc}" data-service="${srv}" class="accent-[#ee4d2d] w-4 h-4">
                                                    <div class="text-sm text-gray-700">
                                                        <span class="font-bold">${srv}</span>
                                                        <span class="text-xs text-gray-500 ml-1">(${etd} Hari)</span>
                                                    </div>
                                                </div>
                                                <span class="text-sm font-medium text-gray-800">Rp${new Intl.NumberFormat('id-ID').format(prc)}</span>
                                            </label>
                                        `;
                                    });
                                });
                                if(!hasCourier) container.innerHTML = '<span class="text-xs text-red-500">Tidak ada kurir tersedia.</span>';
                                container.querySelectorAll('input[type="radio"]').forEach(radio => {
                                    radio.addEventListener('change', function() {
                                        document.getElementById(`cost-shop-${shopId}`).value = this.value;
                                        document.getElementById(`courier-shop-${shopId}`).value = this.dataset.service;
                                        updateTotal();
                                    });
                                });
                            } else {
                                container.innerHTML = '<span class="text-xs text-red-500">Gagal memuat ongkir.</span>';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            container.innerHTML = '<span class="text-xs text-red-500">Error koneksi.</span>';
                        });
                });
            }

            function updateTotal() {
                let totalShipping = 0;
                let allSelected = true;
                document.querySelectorAll('.shop-container').forEach(shop => {
                    const sid = shop.dataset.shopId;
                    const cost = parseInt(document.getElementById(`cost-shop-${sid}`).value) || 0;
                    const checked = document.querySelector(`input[name="shipping_choice_${sid}"]:checked`);
                    if(!checked) allSelected = false;
                    totalShipping += cost;
                });

                const grandTotal = baseProductPrice + totalShipping;
                const fmt = new Intl.NumberFormat('id-ID');

                document.getElementById('displayTotalShipping').textContent = 'Rp' + fmt.format(totalShipping);
                document.getElementById('displayGrandTotal').textContent = 'Rp' + fmt.format(grandTotal);
                
                const stickyTotal = document.getElementById('stickyGrandTotal');
                if(stickyTotal) stickyTotal.textContent = 'Rp' + fmt.format(grandTotal);
                
                document.getElementById('inputTotalShipping').value = totalShipping;
                document.getElementById('inputGrandTotal').value = grandTotal;
                
                if(allSelected && destSubdistrict) {
                    payButton.disabled = false;
                    payErrorMsg.classList.add('hidden');
                } else {
                    payButton.disabled = true;
                    payErrorMsg.classList.remove('hidden');
                }
            }
        });
    </script>
</body>
</html>