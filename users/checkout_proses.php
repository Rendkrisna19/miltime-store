<?php
session_start();
require_once '../config/database.php';
require_once '../config/xendit.php'; // Pastikan API Key Xendit benar

// 1. Validasi Akses & Login
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

try {
    $conn->beginTransaction();

    // 2. Ambil Data Global
    $userId = $_SESSION['user_id'];
    $recipientName = $_POST['recipient_name'] ?? 'Penerima';
    $recipientPhone = $_POST['recipient_phone'] ?? '';
    
    // Susun Alamat Lengkap
    $fullAddress = ($_POST['address_detail'] ?? '') . ", " . 
                   ($_POST['subdistrict_name'] ?? '') . ", " . 
                   ($_POST['city_name'] ?? '') . ", Prov. " . 
                   ($_POST['province_name'] ?? '') . ", " . 
                   ($_POST['postal_code'] ?? '') . 
                   " (Penerima: $recipientName, $recipientPhone)";

    // 3. Decode Data Keranjang
    $cartData = json_decode($_POST['cart_data'], true);
    
    if (!$cartData) {
        throw new Exception("Data keranjang kosong atau format salah.");
    }

    // Ambil Input Ongkir & Kurir
    $shippingCosts = $_POST['shipping_cost_shop'] ?? [];
    $couriers = $_POST['courier_shop'] ?? [];
    
    // Group ID untuk Xendit (Satu Invoice untuk Banyak Order)
    $paymentGroupId = "GRP-" . date('Ymd') . "-" . strtoupper(substr(uniqid(), -5));
    $globalTotalAmount = 0; 

    // 4. LOOPING PEMBUATAN ORDER (Split per Toko)
    foreach ($cartData as $shopId => $shopData) {
        
        // A. Hitung Total Per Toko
        $shopSubtotal = 0;
        foreach ($shopData['items'] as $item) {
            $shopSubtotal += $item['qty_cart'] * $item['final_price'];
        }

        // B. Ambil Ongkir & Kurir
        $shopShippingCost = isset($shippingCosts[$shopId]) ? (int)$shippingCosts[$shopId] : 0;
        $shopGrandTotal = $shopSubtotal + $shopShippingCost;
        
        // Ambil String Kurir (Contoh: "JNE REG")
        $shopCourierFull = $couriers[$shopId] ?? 'Custom - Service';
        
        // Pecah string kurir agar rapi di database
        // Jika stringnya "JNE REG", maka $courierName=JNE, $courierService=REG
        $courierParts = explode(' ', trim($shopCourierFull), 2);
        $courierName = $courierParts[0]; 
        $courierService = $courierParts[1] ?? 'Regular'; 

        // C. Buat Invoice Unik Per Toko
        $invoiceNumber = "INV-" . date('Ymd') . "-" . strtoupper(uniqid());

        // D. Insert ke Tabel Orders
        $sqlOrder = "INSERT INTO orders 
                     (user_id, invoice_number, total_price, shipping_cost, grand_total, courier, service, shipping_address, status, payment_url, xendit_external_id, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending_payment', NULL, ?, NOW())";
        
        $stmtOrder = $conn->prepare($sqlOrder);
        $stmtOrder->execute([
            $userId,
            $invoiceNumber,
            $shopSubtotal,
            $shopShippingCost,
            $shopGrandTotal,
            $courierName,
            $courierService,
            $fullAddress,
            $paymentGroupId 
        ]);
        
        $orderId = $conn->lastInsertId();

        // E. Insert ke Order Items
        $sqlItem = "INSERT INTO order_items (order_id, product_id, qty, price_at_purchase) VALUES (?, ?, ?, ?)";
        $stmtItem = $conn->prepare($sqlItem);

        foreach ($shopData['items'] as $item) {
            $qty = $item['qty_cart'];
            $price = $item['final_price'];

            $stmtItem->execute([$orderId, $item['product_id'], $qty, $price]);

            // Kurangi Stok
            $sqlStok = "UPDATE products SET stock = stock - ? WHERE id = ?";
            $conn->prepare($sqlStok)->execute([$qty, $item['product_id']]);
        }

        $globalTotalAmount += $shopGrandTotal;
    }

    // 5. PROSES KE XENDIT
    $apiKeyBase64 = base64_encode($xenditApiKey . ":");
    $headers = [
        'Content-Type: application/json',
        'Authorization: Basic ' . $apiKeyBase64
    ];

    // -- PERBAIKAN URL REDIRECT OTOMATIS --
    // Ini mendeteksi folder project kamu secara otomatis (http://localhost/folder/users/)
    // Agar saat redirect tidak 404 Not Found
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['PHP_SELF']); 
    $baseURL = $protocol . "://" . $host . $path . "/";

    $payload = [
        'external_id' => $paymentGroupId,
        'amount' => $globalTotalAmount,
        'description' => 'Pembayaran Order Miltime',
        'customer' => [
            'given_names' => explode(' ', $_SESSION['name'])[0],
            'email' => $_SESSION['email'] ?? 'no-email@miltime.com',
            'mobile_number' => $recipientPhone
        ],
        // PENTING: Arahkan ke payment_check.php agar status berubah jadi 'processing'
        'success_redirect_url' => $baseURL . 'payment_check.php?group_id=' . $paymentGroupId,
        'failure_redirect_url' => $baseURL . 'history.php',
        'currency' => 'IDR',
        'reminder_time' => 1
    ];

    $ch = curl_init("https://api.xendit.co/v2/invoices");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $xenditResult = json_decode($response, true);

    if ($httpCode == 200 && isset($xenditResult['invoice_url'])) {
        $paymentLink = $xenditResult['invoice_url'];

        // 6. Update Payment URL ke SEMUA Order
        $sqlUpdate = "UPDATE orders SET payment_url = ? WHERE xendit_external_id = ?";
        $conn->prepare($sqlUpdate)->execute([$paymentLink, $paymentGroupId]);

        // Selesai
        $conn->commit();
        unset($_SESSION['cart']);

        // Redirect ke Xendit
        header("Location: " . $paymentLink);
        exit;

    } else {
        throw new Exception("Gagal koneksi ke Xendit: " . ($xenditResult['message'] ?? 'Unknown error'));
    }

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "<div style='padding:20px; font-family:sans-serif; color:red; text-align:center;'>";
    echo "<h3>Gagal Memproses Pesanan</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<a href='checkout.php'>Kembali</a>";
    echo "</div>";
    die();
}
?>