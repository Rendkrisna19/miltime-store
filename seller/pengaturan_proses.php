<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'seller') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    // Data Teks
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $desc = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $addr = filter_input(INPUT_POST, 'address_detail', FILTER_SANITIZE_STRING);
    $city = $_POST['city_id'];
    
    $bank_name = filter_input(INPUT_POST, 'bank_name', FILTER_SANITIZE_STRING);
    $bank_acc = filter_input(INPUT_POST, 'bank_account', FILTER_SANITIZE_STRING);
    $bank_user = filter_input(INPUT_POST, 'bank_holder', FILTER_SANITIZE_STRING);

    // Data Gambar Lama
    $logo_name = $_POST['old_logo'];
    $ktp_name = $_POST['old_ktp'];

    // --- 1. HANDLE UPLOAD LOGO ---
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $new_logo = "shop_" . $user_id . "_" . time() . "." . $ext;
        $target = "../assets/images/shops/" . $new_logo;
        
        if (!file_exists('../assets/images/shops/')) mkdir('../assets/images/shops/', 0777, true);

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $target)) {
            if ($logo_name && file_exists("../assets/images/shops/" . $logo_name)) {
                unlink("../assets/images/shops/" . $logo_name);
            }
            $logo_name = $new_logo;
        }
    }

    // --- 2. HANDLE UPLOAD KTP ---
    if (isset($_FILES['ktp_image']) && $_FILES['ktp_image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['ktp_image']['name'], PATHINFO_EXTENSION));
        $new_ktp = "ktp_" . $user_id . "_" . time() . "." . $ext;
        $target = "../assets/images/ktp/" . $new_ktp;
        
        if (!file_exists('../assets/images/ktp/')) mkdir('../assets/images/ktp/', 0777, true);

        if (move_uploaded_file($_FILES['ktp_image']['tmp_name'], $target)) {
            // Jangan hapus KTP lama sembarangan untuk arsip, tapi di sini kita overwrite saja
            if ($ktp_name && file_exists("../assets/images/ktp/" . $ktp_name)) {
                unlink("../assets/images/ktp/" . $ktp_name);
            }
            $ktp_name = $new_ktp;
        }
    }

    // --- 3. UPDATE DATABASE ---
    try {
        // Cek apakah toko sudah ada (harusnya sudah dari buka_toko.php, tapi jaga-jaga)
        $check = $conn->prepare("SELECT id FROM shops WHERE user_id = ?");
        $check->execute([$user_id]);
        
        if ($check->rowCount() > 0) {
            // UPDATE
            $sql = "UPDATE shops SET 
                    name=?, slug=?, description=?, address_detail=?, city_id=?, 
                    image=?, ktp_image=?, 
                    bank_name=?, bank_account=?, bank_holder=? 
                    WHERE user_id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $name, $slug, $desc, $addr, $city,
                $logo_name, $ktp_name,
                $bank_name, $bank_acc, $bank_user,
                $user_id
            ]);
        } else {
            // INSERT (Jaga-jaga)
            $sql = "INSERT INTO shops (user_id, name, slug, description, address_detail, city_id, image, ktp_image, bank_name, bank_account, bank_holder) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $user_id, $name, $slug, $desc, $addr, $city, 
                $logo_name, $ktp_name, 
                $bank_name, $bank_acc, $bank_user
            ]);
        }

        header("Location: pengaturan.php?status=success&msg=Data toko berhasil disimpan!");
        exit;

    } catch (PDOException $e) {
        header("Location: pengaturan.php?status=error&msg=" . urlencode($e->getMessage()));
        exit;
    }
}
?>