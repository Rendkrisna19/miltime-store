<?php
session_start();
require_once '../config/database.php';

// --- LOGIKA LOGIN (TETAP SAMA) ---
if (isset($_POST['login'])) {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['profile_img'] = $user['profile_img'];

        if ($user['role'] == 'admin') {
            header("Location: ../admin/index.php");
        } elseif ($user['role'] == 'staff') {
            header("Location: ../staff/index.php");
        } else {
            header("Location: ../users/index.php");
        }
        exit;
    } else {
        $error = "Email atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in sekarang - Miltime Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Roboto', 'Helvetica', 'Arial', 'sans-serif'],
                    },
                    colors: {
                        shopee: {
                            primary: '#ee4d2d', // Warna Utama Shopee
                            hover: '#d73211',
                            bg: '#f5f5f5',
                            border: '#e8e8e8',
                            facebook: '#1877f2',
                            google: '#ffffff'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Segitiga kecil untuk tooltip QR */
        .triangle-right {
            width: 0;
            height: 0;
            border-top: 6px solid transparent;
            border-bottom: 6px solid transparent;
            border-left: 8px solid #fef6dd; /* Warna background tooltip */
            position: absolute;
            right: -8px;
            top: 50%;
            transform: translateY(-50%);
        }
    </style>
</head>
<body class="bg-shopee-primary font-sans flex flex-col min-h-screen">

    <nav class="bg-white h-20 w-full flex items-center justify-between px-6 md:px-10 lg:px-40 shadow-sm z-20">
        <div class="flex items-end gap-4">
            <a href="../index.php" class="flex items-center gap-2 text-shopee-primary no-underline">
                <i class="bi bi-bag-heart-fill text-4xl"></i>
                <span class="text-2xl font-bold tracking-tighter">Miltime</span>
            </a>
            <span class="text-xl text-gray-700 mb-1 hidden md:block">Log in</span>
        </div>
        <a href="#" class="text-sm text-shopee-primary font-medium hover:opacity-80">Butuh bantuan?</a>
    </nav>

    <main class="flex-grow flex items-center justify-center w-full relative bg-shopee-primary bg-[url('https://cf.shopee.co.id/file/sg-11134004-7qvk2-ljzd9h92573222')] bg-cover bg-center bg-no-repeat">
        <div class="absolute inset-0 bg-shopee-primary/10"></div>

        <div class="container mx-auto px-4 flex justify-center md:justify-between items-center max-w-5xl relative z-10 h-[500px]">
            
            <div class="hidden md:flex flex-col items-center justify-center w-1/2 text-white pt-10">
                <div class="flex flex-col items-center">
                    <i class="bi bi-bag-fill text-[180px] drop-shadow-lg"></i>
                    <div class="absolute mt-[70px] font-bold text-shopee-primary text-9xl text-center py-4 tracking-tighter">M</div>
                    <h1 class="text-4xl font-bold mt-4 tracking-wide drop-shadow-md">Miltime Store</h1>
                    <p class="text-lg mt-2 font-medium opacity-90">Platform Belanja Online Terbaik kedua, Yang Pertama Shoppe</p>
                </div>
            </div>

            <div class="bg-white w-full max-w-[400px] rounded-md shadow-lg p-8 relative">
                
                <div class="flex justify-between items-start mb-6">
                    <h2 class="text-xl font-medium text-gray-800">Log in</h2>
                    
                    <div class="relative flex items-center group cursor-pointer">
                        <div class="bg-[#fef6dd] border border-[#ffbf00] text-shopee-primary text-xs font-bold px-3 py-2 mr-2 rounded-sm relative shadow-sm">
                            Log in dengan QR
                            <div class="triangle-right border-l-[#fef6dd]"></div> <div class="absolute right-[-9px] top-1/2 -translate-y-1/2 w-0 h-0 border-t-[7px] border-t-transparent border-b-[7px] border-b-transparent border-l-[9px] border-l-[#ffbf00] -z-10"></div> </div>
                        <i class="bi bi-qr-code-scan text-shopee-primary text-3xl opacity-80 hover:opacity-100"></i>
                    </div>
                </div>

                <?php if(isset($error)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-500 px-4 py-2 rounded text-sm mb-4 flex items-center gap-2">
                        <i class="bi bi-x-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <?php if(isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-2 rounded text-sm mb-4 flex items-center gap-2">
                        <i class="bi bi-check-circle"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-4">
                    <div>
                        <input type="text" name="email" required placeholder="No. Handphone/Username/Email" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-sm text-sm outline-none focus:border-gray-500 transition placeholder-gray-400">
                    </div>
                    <div class="relative">
                        <input type="password" name="password" id="passwordInput" required placeholder="Password" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-sm text-sm outline-none focus:border-gray-500 transition placeholder-gray-400">
                        <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>

                    <button type="submit" name="login" class="w-full bg-shopee-primary hover:bg-shopee-hover text-white text-sm font-medium uppercase py-3 rounded-sm shadow-sm transition opacity-90 hover:opacity-100">
                        LOG IN
                    </button>
                </form>

                <div class="flex justify-between mt-3 text-xs text-blue-600">
                    <a href="#" class="hover:underline">Lupa Password</a>
                    <a href="#" class="hover:underline">Log in dengan No. HP</a>
                </div>

                <div class="flex items-center gap-4 mt-6 mb-4">
                    <div class="h-px bg-gray-200 flex-1"></div>
                    <span class="text-xs text-gray-400 uppercase">Atau</span>
                    <div class="h-px bg-gray-200 flex-1"></div>
                </div>

                <div class="flex justify-center gap-3">
                    <button class="flex items-center justify-center gap-2 px-4 py-2 border border-gray-300 rounded-sm w-full hover:bg-gray-50 transition">
                        <i class="bi bi-facebook text-[#1877f2] text-xl"></i>
                        <span class="text-sm text-gray-600">Facebook</span>
                    </button>
                    <button class="flex items-center justify-center gap-2 px-4 py-2 border border-gray-300 rounded-sm w-full hover:bg-gray-50 transition">
                        <svg class="w-5 h-5" viewBox="0 0 24 24">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                        </svg>
                        <span class="text-sm text-gray-600">Google</span>
                    </button>
                </div>

                <div class="mt-8 text-center text-sm text-gray-600">
                    Baru di Shopee? <a href="register.php" class="text-shopee-primary font-medium hover:underline">Daftar</a>
                </div>

            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-gray-200 py-8">
        <div class="container mx-auto px-6 text-center">
            <div class="flex justify-center gap-8 text-xs text-gray-500 mb-8 flex-wrap">
                <a href="#" class="hover:underline">TENTANG MILTIME</a>
                <a href="#" class="hover:underline">KARIR</a>
                <a href="#" class="hover:underline">KEBIJAKAN PRIVASI</a>
                <a href="#" class="hover:underline">BLOG</a>
                <a href="#" class="hover:underline">MITRA PENJUAL</a>
                <a href="#" class="hover:underline">FLASH SALE</a>
                <a href="#" class="hover:underline">KONTAK MEDIA</a>
            </div>
            <p class="text-xs text-gray-400">
                &copy; 2024 Miltime Store. Hak Cipta Dilindungi.
            </p>
        </div>
    </footer>

    <script>
        function togglePassword() {
            const input = document.getElementById('passwordInput');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>