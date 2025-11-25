<?php

// api/rajaongkir.php

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$search = $_GET['search'] ?? '';
$provinceId = $_GET['province_id'] ?? '';
$cityId = $_GET['city_id'] ?? '';

// ID Kecamatan Asal (Medan Baru)
$originSubdistrictId = '3862';

// Data Provinsi Indonesia
$provinces = [
    ["province_id" => "1", "province" => "Bali"],
    ["province_id" => "2", "province" => "Bangka Belitung"],
    ["province_id" => "3", "province" => "Banten"],
    ["province_id" => "4", "province" => "Bengkulu"],
    ["province_id" => "5", "province" => "DI Yogyakarta"],
    ["province_id" => "6", "province" => "DKI Jakarta"],
    ["province_id" => "7", "province" => "Gorontalo"],
    ["province_id" => "8", "province" => "Jambi"],
    ["province_id" => "9", "province" => "Jawa Barat"],
    ["province_id" => "10", "province" => "Jawa Tengah"],
    ["province_id" => "11", "province" => "Jawa Timur"],
    ["province_id" => "12", "province" => "Kalimantan Barat"],
    ["province_id" => "13", "province" => "Kalimantan Selatan"],
    ["province_id" => "14", "province" => "Kalimantan Tengah"],
    ["province_id" => "15", "province" => "Kalimantan Timur"],
    ["province_id" => "16", "province" => "Kalimantan Utara"],
    ["province_id" => "17", "province" => "Kepulauan Riau"],
    ["province_id" => "18", "province" => "Lampung"],
    ["province_id" => "19", "province" => "Maluku"],
    ["province_id" => "20", "province" => "Maluku Utara"],
    ["province_id" => "21", "province" => "Nusa Tenggara Barat"],
    ["province_id" => "22", "province" => "Nusa Tenggara Timur"],
    ["province_id" => "23", "province" => "Papua"],
    ["province_id" => "24", "province" => "Papua Barat"],
    ["province_id" => "25", "province" => "Riau"],
    ["province_id" => "26", "province" => "Sulawesi Barat"],
    ["province_id" => "27", "province" => "Sulawesi Selatan"],
    ["province_id" => "28", "province" => "Sulawesi Tengah"],
    ["province_id" => "29", "province" => "Sulawesi Tenggara"],
    ["province_id" => "30", "province" => "Sulawesi Utara"],
    ["province_id" => "31", "province" => "Sumatera Barat"],
    ["province_id" => "32", "province" => "Sumatera Selatan"],
    ["province_id" => "33", "province" => "Sumatera Utara"],
    ["province_id" => "34", "province" => "Aceh"]
];

// Data Kota/Kabupaten (Sampel dari berbagai provinsi)
$cities = [
    // Sumatera Utara
    ["city_id" => "278", "province_id" => "33", "type" => "Kota", "city_name" => "Medan"],
    ["city_id" => "56", "province_id" => "33", "type" => "Kabupaten", "city_name" => "Deli Serdang"],
    ["city_id" => "175", "province_id" => "33", "type" => "Kota", "city_name" => "Binjai"],
    
    // DKI Jakarta
    ["city_id" => "151", "province_id" => "6", "type" => "Kota", "city_name" => "Jakarta Barat"],
    ["city_id" => "152", "province_id" => "6", "type" => "Kota", "city_name" => "Jakarta Pusat"],
    ["city_id" => "153", "province_id" => "6", "type" => "Kota", "city_name" => "Jakarta Selatan"],
    ["city_id" => "154", "province_id" => "6", "type" => "Kota", "city_name" => "Jakarta Timur"],
    ["city_id" => "155", "province_id" => "6", "type" => "Kota", "city_name" => "Jakarta Utara"],
    
    // Jawa Barat
    ["city_id" => "23", "province_id" => "9", "type" => "Kota", "city_name" => "Bandung"],
    ["city_id" => "22", "province_id" => "9", "type" => "Kabupaten", "city_name" => "Bandung"],
    ["city_id" => "39", "province_id" => "9", "type" => "Kota", "city_name" => "Bekasi"],
    ["city_id" => "80", "province_id" => "9", "type" => "Kota", "city_name" => "Bogor"],
    ["city_id" => "105", "province_id" => "9", "type" => "Kota", "city_name" => "Cirebon"],
    ["city_id" => "107", "province_id" => "9", "type" => "Kota", "city_name" => "Depok"],
    
    // Jawa Tengah
    ["city_id" => "398", "province_id" => "10", "type" => "Kota", "city_name" => "Semarang"],
    ["city_id" => "501", "province_id" => "10", "type" => "Kota", "city_name" => "Surakarta"],
    
    // Jawa Timur
    ["city_id" => "444", "province_id" => "11", "type" => "Kota", "city_name" => "Surabaya"],
    ["city_id" => "255", "province_id" => "11", "type" => "Kota", "city_name" => "Malang"],
    
    // Bali
    ["city_id" => "114", "province_id" => "1", "type" => "Kota", "city_name" => "Denpasar"],
    
    // Kalimantan Timur
    ["city_id" => "64", "province_id" => "15", "type" => "Kota", "city_name" => "Balikpapan"],
    ["city_id" => "388", "province_id" => "15", "type" => "Kota", "city_name" => "Samarinda"],
];

// Data Kecamatan (Sampel dari kota-kota utama)
$subdistricts = [
    // Medan
    ["subdistrict_id" => "3862", "city_id" => "278", "subdistrict_name" => "Medan Baru"],
    ["subdistrict_id" => "3860", "city_id" => "278", "subdistrict_name" => "Medan Amplas"],
    ["subdistrict_id" => "3868", "city_id" => "278", "subdistrict_name" => "Medan Petisah"],
    ["subdistrict_id" => "3870", "city_id" => "278", "subdistrict_name" => "Medan Selayang"],
    
    // Jakarta Pusat
    ["subdistrict_id" => "2101", "city_id" => "152", "subdistrict_name" => "Gambir"],
    ["subdistrict_id" => "2102", "city_id" => "152", "subdistrict_name" => "Menteng"],
    ["subdistrict_id" => "2103", "city_id" => "152", "subdistrict_name" => "Tanah Abang"],
    
    // Jakarta Selatan
    ["subdistrict_id" => "2121", "city_id" => "153", "subdistrict_name" => "Kebayoran Baru"],
    ["subdistrict_id" => "2122", "city_id" => "153", "subdistrict_name" => "Cilandak"],
    
    // Bandung
    ["subdistrict_id" => "500", "city_id" => "23", "subdistrict_name" => "Coblong"],
    ["subdistrict_id" => "501", "city_id" => "23", "subdistrict_name" => "Cicendo"],
    ["subdistrict_id" => "502", "city_id" => "23", "subdistrict_name" => "Sukajadi"],
    
    // Surabaya
    ["subdistrict_id" => "5800", "city_id" => "444", "subdistrict_name" => "Gubeng"],
    ["subdistrict_id" => "5801", "city_id" => "444", "subdistrict_name" => "Tegalsari"],
];

switch ($action) {
    case 'province':
        $results = $provinces;
        
        // Filter jika ada search
        if ($search) {
            $results = array_filter($results, function($prov) use ($search) {
                return stripos($prov['province'], $search) !== false;
            });
            $results = array_values($results);
        }
        
        echo json_encode([
            "rajaongkir" => [
                "status" => ["code" => 200, "description" => "OK"],
                "results" => $results
            ]
        ]);
        break;

    case 'city':
        $results = $cities;
        
        // Filter berdasarkan province_id
        if ($provinceId) {
            $results = array_filter($results, function($city) use ($provinceId) {
                return $city['province_id'] == $provinceId;
            });
        }
        
        // Filter jika ada search
        if ($search) {
            $results = array_filter($results, function($city) use ($search) {
                return stripos($city['city_name'], $search) !== false;
            });
        }
        
        $results = array_values($results);
        
        echo json_encode([
            "rajaongkir" => [
                "status" => ["code" => 200, "description" => "OK"],
                "results" => $results
            ]
        ]);
        break;

    case 'subdistrict':
        $results = $subdistricts;
        
        // Filter berdasarkan city_id
        if ($cityId) {
            $results = array_filter($results, function($sub) use ($cityId) {
                return $sub['city_id'] == $cityId;
            });
        }
        
        // Filter jika ada search
        if ($search) {
            $results = array_filter($results, function($sub) use ($search) {
                return stripos($sub['subdistrict_name'], $search) !== false;
            });
        }
        
        $results = array_values($results);
        
        echo json_encode([
            "rajaongkir" => [
                "status" => ["code" => 200, "description" => "OK"],
                "results" => $results
            ]
        ]);
        break;

    case 'cost':
        // Hitung jarak estimasi berdasarkan kota tujuan
        $destSubdistrictId = $_POST['destination'] ?? '';
        
        // Logika sederhana untuk menentukan harga berdasarkan jarak
        // Medan (3862) ke berbagai tujuan
        $basePrice = 15000; // Harga dasar
        
        // Tentukan zona berdasarkan subdistrict_id tujuan
        if (substr($destSubdistrictId, 0, 2) == '38') {
            // Dalam kota Medan
            $zone = 'local';
            $multiplier = 0.5;
        } elseif (in_array(substr($destSubdistrictId, 0, 2), ['21', '50', '58'])) {
            // Jawa (Jakarta, Bandung, Surabaya)
            $zone = 'java';
            $multiplier = 2.5;
        } else {
            // Luar Jawa
            $zone = 'outer';
            $multiplier = 1.5;
        }
        
        $response = [
            "rajaongkir" => [
                "status" => ["code" => 200, "description" => "OK"],
                "results" => [
                    [
                        "code" => "jne",
                        "name" => "Jalur Nugraha Ekakurir (JNE)",
                        "costs" => [
                            [
                                "service" => "REG",
                                "description" => "Layanan Reguler",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 1.2),
                                    "etd" => $zone == 'local' ? "1-2" : ($zone == 'java' ? "3-5" : "4-7")
                                ]]
                            ],
                            [
                                "service" => "YES",
                                "description" => "Yakin Esok Sampai",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 2.0),
                                    "etd" => $zone == 'local' ? "1" : "1-2"
                                ]]
                            ]
                        ]
                    ],
                    [
                        "code" => "jnt",
                        "name" => "J&T Express",
                        "costs" => [
                            [
                                "service" => "REG",
                                "description" => "Reguler",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 1.0),
                                    "etd" => $zone == 'local' ? "1-2" : ($zone == 'java' ? "3-5" : "4-8")
                                ]]
                            ],
                            [
                                "service" => "CARGO",
                                "description" => "J&T Cargo",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 0.8),
                                    "etd" => $zone == 'local' ? "2-3" : ($zone == 'java' ? "5-7" : "7-10")
                                ]]
                            ]
                        ]
                    ],
                    [
                        "code" => "spx",
                        "name" => "Shopee Express (SPX)",
                        "costs" => [
                            [
                                "service" => "REGULAR",
                                "description" => "Reguler",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 0.9),
                                    "etd" => $zone == 'local' ? "1-2" : ($zone == 'java' ? "3-6" : "5-9")
                                ]]
                            ],
                            [
                                "service" => "HEMAT",
                                "description" => "Hemat",
                                "cost" => [[
                                    "value" => (int)($basePrice * $multiplier * 0.7),
                                    "etd" => $zone == 'local' ? "2-4" : ($zone == 'java' ? "5-8" : "7-12")
                                ]]
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        echo json_encode($response);
        break;

    default:
        echo json_encode(['error' => 'Action tidak ditemukan']);
        break;
}
?>