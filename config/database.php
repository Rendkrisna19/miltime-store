<?php
// config/database.php
$host = 'localhost';
$db_name = 'db_miltime';
$username = 'root';
$password = ''; // Sesuaikan password mysql local Anda (biasanya kosong di XAMPP)

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    // Set mode error PDO ke Exception agar mudah debugging
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>