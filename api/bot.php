<?php
session_start();
require_once '../config/database.php';
require_once '../config/ai.php';

header('Content-Type: application/json');

// 1. TERIMA INPUT JSON
$input = json_decode(file_get_contents('php://input'), true);
$userMessage = $input['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['reply' => 'Maaf, pesan kosong.']);
    exit;
}

try {
    // 2. AMBIL DATA PRODUK (KONTEKS)
    $stmt = $conn->query("SELECT name, price, stock, description FROM products WHERE is_active = 1");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $contextData = "DAFTAR PRODUK TOKO MILTIME:\n";
    foreach ($products as $p) {
        $stokStatus = $p['stock'] > 0 ? "Ada ({$p['stock']})" : "Habis";
        $harga = number_format($p['price'], 0, ',', '.');
        $contextData .= "- {$p['name']}: Rp {$harga} ($stokStatus). Ket: {$p['description']}\n";
    }

    // 3. SYSTEM PROMPT (INSTRUKSI UNTUK AI)
    $systemPrompt = "
        Anda adalah 'Milla', asisten virtual toko kue 'Miltime Store'.
        Gunakan Bahasa Indonesia yang ramah, santai, dan sopan.
        
        DATA PRODUK SAAT INI:
        $contextData

        Tugas Anda:
        - Jawab pertanyaan pelanggan HANYA berdasarkan data produk di atas.
        - Jika ditanya produk yang tidak ada di daftar, katakan stok sedang kosong atau tidak tersedia.
        - Jika ditanya harga, sebutkan sesuai data.
        - Jika ditanya ongkir, arahkan pelanggan untuk cek di halaman checkout.
        - Jawab dengan singkat (maksimal 2-3 kalimat).
    ";

    // 4. PERSIAPAN REQUEST KE GOOGLE GEMINI
    // --- MENGGUNAKAN MODEL GEMINI PRO (STABIL) ---
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $geminiApiKey;

    // Format Data Body
    $data = [
        "contents" => [
            [
                "parts" => [
                    // Menggabungkan instruksi dan pertanyaan user
                    ["text" => $systemPrompt . "\n\nPelanggan bertanya: " . $userMessage]
                ]
            ]
        ]
    ];

    // 5. KIRIM REQUEST DENGAN CURL
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    // PENTING: Bypass SSL Verification (Agar tidak error di Localhost/Laragon)
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        throw new Exception("Koneksi CURL Gagal: " . curl_error($ch));
    }
    
    curl_close($ch);

    // 6. PARSE HASIL DAN CEK ERROR
    $result = json_decode($response, true);

    // Cek Error Google
    if (isset($result['error'])) {
        $pesanError = $result['error']['message'];
        echo json_encode(['reply' => "⚠️ Error API Google: " . $pesanError]);
        exit;
    }

    // Ambil Jawaban
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $botReply = $result['candidates'][0]['content']['parts'][0]['text'];
    } else {
        if (isset($result['promptFeedback'])) {
             $botReply = "⚠️ Maaf, pertanyaan dianggap melanggar kebijakan konten.";
        } else {
             // Debugging: Tampilkan respon mentah jika formatnya aneh
             $botReply = "⚠️ Milla sedang pusing. (Respon kosong dari server)";
        }
    }

    // 7. KIRIM BALASAN
    echo json_encode(['reply' => $botReply]);

} catch (Exception $e) {
    echo json_encode(['reply' => 'Error Sistem: ' . $e->getMessage()]);
}
?>