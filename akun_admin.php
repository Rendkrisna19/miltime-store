<?php
// Pastikan path ini sesuai dengan lokasi file config/database.php Anda
require_once 'config/database.php';

// Data Akun Admin yang diminta
$name = 'Super Admin';
$email = 'admin@gmail.com';
$password_raw = 'admin123'; // Password mentah sebelum di-hash
$role = 'admin';

// Enkripsi Password (Wajib untuk keamanan dan agar bisa login via password_verify)
$password_hash = password_hash($password_raw, PASSWORD_DEFAULT);

try {
    // Cek koneksi dulu (opsional, hanya memastikan $conn ada)
    if (!isset($conn)) {
        throw new Exception("Koneksi database tidak ditemukan.");
    }

    // Query Insert
    $sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$name, $email, $password_hash, $role]);

    echo "<h3 style='color: green;'>Berhasil!</h3>";
    echo "Akun Admin berhasil dibuat.<br>";
    echo "Email: <b>" . $email . "</b><br>";
    echo "Password: <b>" . $password_raw . "</b><br>";
    echo "<br><a href='auth/login.php'>Klik disini untuk Login</a>";

} catch (PDOException $e) {
    // Menangani error jika email sudah ada (Duplicate Entry)
    if ($e->getCode() == 23000) {
        echo "<h3 style='color: red;'>Gagal!</h3>";
        echo "Email <b>$email</b> sudah terdaftar di database. Silakan gunakan email lain atau login langsung.<br>";
        echo "<br><a href='auth/login.php'>Ke Halaman Login</a>";
    } else {
        echo "Error: " . $e->getMessage();
    }
} catch (Exception $e) {
    echo "System Error: " . $e->getMessage();
}
?>