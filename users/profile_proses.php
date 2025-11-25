<?php
session_start();
require_once '../config/database.php';

// 1. Cek apakah User sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 2. Pastikan Request adalah POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data input dan bersihkan
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Ambil nama gambar lama (hidden input)
    $profile_img = $_POST['old_image']; 
    
    // ---------------------------------------------------------
    // 3. LOGIKA UPLOAD FOTO
    // ---------------------------------------------------------
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['profile_img']['name'];
        $filetmp = $_FILES['profile_img']['tmp_name'];
        $filesize = $_FILES['profile_img']['size'];
        
        // Ambil ekstensi file
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Cek Ekstensi
        if (in_array($ext, $allowed)) {
            // Cek Ukuran (Maks 2MB)
            if ($filesize <= 2000000) { 
                // Buat nama file unik agar tidak bentrok
                $new_filename = "user_" . $user_id . "_" . time() . "." . $ext;
                
                // Tentukan lokasi simpan (pastikan folder ini ada)
                $destination = "../assets/images/profiles/" . $new_filename;

                // Buat folder jika belum ada
                if (!file_exists('../assets/images/profiles/')) {
                    mkdir('../assets/images/profiles/', 0777, true);
                }

                // Pindahkan file
                if (move_uploaded_file($filetmp, $destination)) {
                    // Hapus foto lama jika ada dan bukan kosong
                    if ($profile_img && file_exists("../assets/images/profiles/" . $profile_img)) {
                        unlink("../assets/images/profiles/" . $profile_img);
                    }
                    // Update variabel nama file baru
                    $profile_img = $new_filename;
                }
            } else {
                header("Location: profile.php?status=error&msg=Ukuran foto terlalu besar (Maks 2MB)");
                exit;
            }
        } else {
            header("Location: profile.php?status=error&msg=Format foto harus JPG atau PNG");
            exit;
        }
    }

    // ---------------------------------------------------------
    // 4. SIAPKAN QUERY DATABASE
    // ---------------------------------------------------------
    
    // Query dasar
    $sql = "UPDATE users SET name = ?, email = ?, phone = ?, profile_img = ?";
    $params = [$name, $email, $phone, $profile_img];

    // Cek apakah User ingin ganti password?
    if (!empty($new_password)) {
        if ($new_password === $confirm_password) {
            // Hash password baru
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Tambahkan ke query
            $sql .= ", password = ?";
            $params[] = $password_hash;
        } else {
            header("Location: profile.php?status=error&msg=Konfirmasi password tidak cocok");
            exit;
        }
    }

    // Lengkapi query dengan WHERE ID
    $sql .= " WHERE id = ?";
    $params[] = $user_id;

    // ---------------------------------------------------------
    // 5. EKSEKUSI UPDATE
    // ---------------------------------------------------------
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        // --- PENTING: UPDATE SESSION ---
        // Kita update session agar foto di navbar langsung berubah tanpa logout
        $_SESSION['name'] = $name;
        $_SESSION['profile_img'] = $profile_img;

        header("Location: profile.php?status=success&msg=Profil berhasil diperbarui");
        exit;

    } catch (PDOException $e) {
        header("Location: profile.php?status=error&msg=Gagal update database: " . $e->getMessage());
        exit;
    }
} else {
    // Jika akses langsung tanpa POST
    header("Location: profile.php");
    exit;
}
?>