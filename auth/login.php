<?php
require_once '../includes/functions.php';
startSession();
if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? '../admin/dashboard.php' : '../user/dashboard.php'));
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Masuk - LebaranFest.id</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: { DEFAULT: '#6419fa', 50: '#f3eeff', 100: '#e9dfff', 500: '#6419fa', 600: '#5a15e0', 700: '#4a10bb' },
                dark: { DEFAULT: '#0f0f1a', card: '#1a1a2e', border: '#2a2a45' }
            },
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] }
        }
    }
}
</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.iconify.design/iconify-icon/1.0.8/iconify-icon.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<style>
    * { font-family: 'Plus Jakarta Sans', sans-serif; }
    .gradient-primary { background: linear-gradient(135deg, #6419fa 0%, #a855f7 100%); }
    .gradient-text { background: linear-gradient(135deg, #6419fa, #a855f7); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .mobile-container { max-width: 430px; min-height: 100dvh; }
    .input-field { transition: all 0.2s; }
    .input-field:focus { border-color: #6419fa; box-shadow: 0 0 0 3px rgba(100,25,250,0.12); }
    html.dark body { background-color: #0f0f1a; }
    .glass-card { backdrop-filter: blur(20px); }
    @keyframes slide-up { from { opacity:0; transform: translateY(20px); } to { opacity:1; transform: translateY(0); } }
    .slide-up { animation: slide-up 0.4s ease forwards; }
    .btn-loading { position: relative; pointer-events: none; }
    .btn-loading:after { content:''; position:absolute; inset:0; background: rgba(255,255,255,0.3); border-radius: inherit; }
</style>
</head>
<body class="bg-gray-100 dark:bg-dark flex items-center justify-center min-h-screen p-4 transition-colors duration-300">

<div class="mobile-container w-full bg-white dark:bg-dark-card shadow-2xl rounded-3xl overflow-hidden slide-up">
    <!-- Header -->
    <div class="gradient-primary px-6 pt-12 pb-10 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/4"></div>
        <div class="absolute bottom-0 left-0 w-32 h-32 bg-white/10 rounded-full translate-y-1/2 -translate-x-1/4"></div>
        <!-- Top bar -->
        <div class="flex items-center justify-between mb-8 relative z-10">
            <a href="../index.php" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center text-white hover:bg-white/30 transition-all">
                <iconify-icon icon="mdi:arrow-left" class="text-lg"></iconify-icon>
            </a>
            <button id="themeToggle" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center text-white hover:bg-white/30 transition-all">
                <iconify-icon icon="mdi:weather-sunny" class="dark:hidden"></iconify-icon>
                <iconify-icon icon="mdi:weather-night" class="hidden dark:block"></iconify-icon>
            </button>
        </div>
        <div class="relative z-10">
            <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center mb-4 shadow-lg">
                <iconify-icon icon="mdi:star-crescent" class="text-white text-2xl"></iconify-icon>
            </div>
            <h1 class="text-2xl font-black text-white mb-1">Selamat Datang!</h1>
            <p class="text-white/70 text-sm">Masuk ke akun LebaranFest.id kamu</p>
        </div>
    </div>

    <!-- Form -->
    <div class="px-6 py-8">
        <div id="alertBox" class="hidden mb-5 p-4 rounded-2xl flex items-start gap-3 text-sm font-500">
            <iconify-icon icon="mdi:alert-circle" class="text-lg mt-0.5 flex-shrink-0"></iconify-icon>
            <span id="alertMsg"></span>
        </div>

        <form id="loginForm" class="space-y-5">
            <!-- Email -->
            <div>
                <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Email</label>
                <div class="relative">
                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500">
                        <iconify-icon icon="mdi:email-outline" class="text-lg"></iconify-icon>
                    </div>
                    <input type="email" name="email" id="email" required placeholder="nama@email.com"
                        class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm font-500 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-600 outline-none">
                </div>
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Password</label>
                <div class="relative">
                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500">
                        <iconify-icon icon="mdi:lock-outline" class="text-lg"></iconify-icon>
                    </div>
                    <input type="password" name="password" id="password" required placeholder="Masukkan password"
                        class="input-field w-full pl-11 pr-12 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm font-500 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-600 outline-none">
                    <button type="button" id="togglePass" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary transition-colors">
                        <iconify-icon icon="mdi:eye-outline" id="eyeIcon" class="text-lg"></iconify-icon>
                    </button>
                </div>
            </div>

            <button type="submit" id="btnLogin" class="w-full gradient-primary text-white font-800 py-4 rounded-2xl flex items-center justify-center gap-2 hover:opacity-90 transition-all shadow-lg shadow-primary/30 text-sm">
                <iconify-icon icon="mdi:login" id="btnIcon" class="text-lg"></iconify-icon>
                <span id="btnText">Masuk Sekarang</span>
            </button>
        </form>

        <!-- Divider -->
        <div class="flex items-center gap-3 my-6">
            <div class="flex-1 h-px bg-gray-200 dark:bg-dark-border"></div>
            <span class="text-xs text-gray-400 dark:text-gray-600 font-500">atau</span>
            <div class="flex-1 h-px bg-gray-200 dark:bg-dark-border"></div>
        </div>

        <!-- Register Link -->
        <div class="text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Belum punya akun?</p>
            <a href="register.php" class="w-full flex items-center justify-center gap-2 py-3.5 border-2 border-primary-100 dark:border-primary-900/40 text-primary font-700 rounded-2xl hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-all text-sm">
                <iconify-icon icon="mdi:account-plus" class="text-lg"></iconify-icon>
                Buat Akun Baru
            </a>
        </div>

        <!-- Logo -->
        <div class="mt-8 text-center">
            <a href="../index.php" class="inline-flex items-center gap-2 text-gray-400 dark:text-gray-600 text-xs font-500 hover:text-primary transition-colors">
                <iconify-icon icon="mdi:star-crescent" class="text-primary"></iconify-icon>
                LebaranFest.id - Festival Lomba Lebaran
            </a>
        </div>
    </div>
</div>

<script>
// Theme
const html = document.documentElement;
const saved = localStorage.getItem('theme');
if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme:dark)').matches)) html.classList.add('dark');
document.getElementById('themeToggle').addEventListener('click', () => {
    html.classList.toggle('dark');
    localStorage.setItem('theme', html.classList.contains('dark') ? 'dark' : 'light');
});

// Toggle password
let shown = false;
$('#togglePass').click(() => {
    shown = !shown;
    $('#password').attr('type', shown ? 'text' : 'password');
    $('#eyeIcon').attr('icon', shown ? 'mdi:eye-off-outline' : 'mdi:eye-outline');
});

// Login AJAX
$('#loginForm').on('submit', function(e) {
    e.preventDefault();
    const btn = $('#btnLogin');
    btn.addClass('btn-loading');
    $('#btnText').text('Memproses...');
    $('#btnIcon').attr('icon', 'mdi:loading');
    $('#alertBox').addClass('hidden');

    $.ajax({
        url: 'process.php',
        method: 'POST',
        data: { action: 'login', email: $('#email').val(), password: $('#password').val() },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                const redirectUrl = (res && res.data && res.data.redirect) ? res.data.redirect : '../index.php';
                $('#btnIcon').attr('icon', 'mdi:check');
                $('#btnText').text('Berhasil!');
                setTimeout(() => { window.location.href = redirectUrl; }, 600);
            } else {
                showAlert(res.message, 'error');
                btn.removeClass('btn-loading');
                $('#btnText').text('Masuk Sekarang');
                $('#btnIcon').attr('icon', 'mdi:login');
            }
        },
        error: function() {
            showAlert('Terjadi kesalahan. Silakan coba lagi.', 'error');
            btn.removeClass('btn-loading');
            $('#btnText').text('Masuk Sekarang');
            $('#btnIcon').attr('icon', 'mdi:login');
        }
    });
});

function showAlert(msg, type) {
    const box = $('#alertBox');
    const colors = { error: 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800', success: 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800' };
    box.removeClass().addClass(colors[type] || colors.error).addClass('mb-5 p-4 rounded-2xl flex items-start gap-3 text-sm font-500');
    $('#alertMsg').text(msg);
    box.show();
}
</script>
</body>
</html>
