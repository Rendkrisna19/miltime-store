<?php
session_start();
require_once '../config/database.php';

// Cek Login Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$redirect_role = $_POST['redirect_role'] ?? $_GET['role'] ?? 'user';

try {
    // --- TAMBAH USER ---
    if ($action == 'create') {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $role = $_POST['role'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        // Cek Email Duplikat
        $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);
        if($cek->rowCount() > 0) {
            echo "<script>alert('Email sudah terdaftar!'); window.history.back();</script>";
            exit;
        }

        $sql = "INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $email, $password, $phone, $role]);

        header("Location: users.php?role=$redirect_role&status=created");
    }

    // --- UPDATE USER ---
    elseif ($action == 'update') {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $role = $_POST['role'];
        
        // Logic Ganti Password (jika diisi)
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE users SET name=?, email=?, phone=?, role=?, password=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$name, $email, $phone, $role, $password, $id]);
        } else {
            // Jika password kosong, update data lain saja
            $sql = "UPDATE users SET name=?, email=?, phone=?, role=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$name, $email, $phone, $role, $id]);
        }

        header("Location: users.php?role=$redirect_role&status=updated");
    }

    // --- HAPUS USER ---
    elseif ($action == 'delete') {
        $id = $_GET['id'];
        
        // Cegah hapus diri sendiri
        if ($id == $_SESSION['user_id']) {
            echo "<script>alert('Anda tidak dapat menghapus akun sendiri!'); window.location='users.php';</script>";
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: users.php?role=$redirect_role&status=deleted");
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>