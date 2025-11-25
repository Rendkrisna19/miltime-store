<?php
session_start();
require_once '../config/database.php';

// 1. Cek Login Seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Ambil Data Toko (untuk Shop ID)
$stmtShop = $conn->prepare("SELECT id, is_verified FROM shops WHERE user_id = ?");
$stmtShop->execute([$_SESSION['user_id']]);
$shop = $stmtShop->fetch(PDO::FETCH_ASSOC);

if (!$shop || !$shop['is_verified']) {
    die("Akses ditolak. Toko belum diverifikasi.");
}

$shop_id = $shop['id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    // --- CREATE & UPDATE LOGIC ---
    if ($action == 'create' || $action == 'update') {
        
        // Ambil Data Form
        $id = $_POST['id'] ?? null;
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $sale_price = !empty($_POST['sale_price']) ? $_POST['sale_price'] : null;
        $stock = $_POST['stock'];
        $weight = $_POST['weight'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        // Handle Upload Gambar
        $image = $_POST['old_image'] ?? null;
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../assets/images/";
            if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $file_ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_file_name = "prod_" . uniqid() . '.' . $file_ext;
            
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $new_file_name)) {
                // Hapus gambar lama jika update
                if($action == 'update' && !empty($_POST['old_image']) && file_exists($target_dir.$_POST['old_image'])){
                    unlink($target_dir.$_POST['old_image']);
                }
                $image = $new_file_name;
            }
        }

        if ($action == 'create') {
            // INSERT dengan shop_id
            $sql = "INSERT INTO products (shop_id, name, slug, description, price, sale_price, weight, stock, image, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$shop_id, $name, $slug, $description, $price, $sale_price, $weight, $stock, $image, $is_active]);
        } else {
            // UPDATE dengan filter shop_id (Keamanan)
            $sql = "UPDATE products SET name=?, slug=?, description=?, price=?, sale_price=?, weight=?, stock=?, image=?, is_active=? 
                    WHERE id=? AND shop_id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$name, $slug, $description, $price, $sale_price, $weight, $stock, $image, $is_active, $id, $shop_id]);
        }

        header("Location: produk.php?status=success");
    }

    // --- DELETE LOGIC ---
    elseif ($action == 'delete') {
        $id = $_GET['id'];
        
        // Ambil nama gambar & pastikan milik toko ini
        $stmt = $conn->prepare("SELECT image FROM products WHERE id = ? AND shop_id = ?");
        $stmt->execute([$id, $shop_id]);
        $row = $stmt->fetch();

        if ($row) {
            if ($row['image']) {
                $file_path = "../assets/images/" . $row['image'];
                if (file_exists($file_path)) { unlink($file_path); }
            }

            // Hapus data DB
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND shop_id = ?");
            $stmt->execute([$id, $shop_id]);
            
            header("Location: produk.php?status=deleted");
        } else {
            echo "Produk tidak ditemukan atau bukan milik Anda.";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>