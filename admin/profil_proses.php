<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    // --- AKSI 1: UPDATE INFO & FOTO PROFIL ---
    if ($action == 'update_info') {
        $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $old_image = $_POST['old_image'] ?? null;
        $image_name = $old_image; // Default pakai gambar lama

        // --- Logika Upload Foto ---
        if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] == 0) {
            
            // Tentukan folder upload
            $upload_dir = '../assets/images/profiles/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file = $_FILES['profile_img'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png'];

            if (in_array($file_ext, $allowed_ext)) {
                if ($file['size'] <= 2000000) { // Maks 2MB
                    
                    // Buat nama file unik
                    $image_name = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
                    $upload_path = $upload_dir . $image_name;

                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        // Upload sukses, hapus foto lama jika ada
                        if ($old_image && file_exists($upload_dir . $old_image)) {
                            unlink($upload_dir . $old_image);
                        }
                    } else {
                        // Gagal upload
                        header("Location: profil.php?status=error&msg=Gagal memindahkan file.");
                        exit;
                    }
                } else {
                    header("Location: profil.php?status=error&msg=Ukuran file terlalu besar (Maks 2MB).");
                    exit;
                }
            } else {
                header("Location: profil.php?status=error&msg=Format file tidak diizinkan (Hanya JPG/PNG).");
                exit;
            }
        }
        
        // Update Database
        $sql = "UPDATE users SET name = ?, email = ?, profile_img = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $email, $image_name, $user_id]);

        // Update Session agar sidebar & profil langsung berubah
        $_SESSION['name'] = $name;
        $_SESSION['profile_img'] = $image_name;

        header("Location: profil.php?status=success&msg=Profil berhasil diperbarui.");
    }

    // --- AKSI 2: UPDATE PASSWORD ---
    elseif ($action == 'update_password') {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            header("Location: profil.php?status=error&msg=Konfirmasi password baru tidak cocok.");
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if (password_verify($old_password, $user['password'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmtUpdate = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtUpdate->execute([$new_hash, $user_id]);

            header("Location: profil.php?status=success&msg=Password berhasil diganti.");
        } else {
            header("Location: profil.php?status=error&msg=Password lama Anda salah.");
        }
    }

} catch (PDOException $e) {
    header("Location: profil.php?status=error&msg=" . urlencode($e->getMessage()));
}
?>