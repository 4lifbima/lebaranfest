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
<title>Daftar Akun - LebaranFest.id</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: { DEFAULT: '#6419fa', 50: '#f3eeff', 100: '#e9dfff', 500: '#6419fa', 600: '#5a15e0' },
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
    .input-field { transition: all 0.2s; }
    .input-field:focus { border-color: #6419fa; box-shadow: 0 0 0 3px rgba(100,25,250,0.12); }
    html.dark body { background-color: #0f0f1a; }
    @keyframes slide-up { from { opacity:0; transform: translateY(20px); } to { opacity:1; transform: translateY(0); } }
    .slide-up { animation: slide-up 0.4s ease forwards; }
    .step-dot.active { background: #6419fa; }
    .step-dot { background: #e5e7eb; transition: background 0.3s; }
    .dark .step-dot { background: #2a2a45; }
</style>
</head>
<body class="bg-gray-100 dark:bg-dark flex items-center justify-center min-h-screen p-4 transition-colors duration-300">

<div class="w-full max-w-[430px] bg-white dark:bg-dark-card shadow-2xl rounded-3xl overflow-hidden slide-up">
    <!-- Header -->
    <div class="gradient-primary px-6 pt-10 pb-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-40 h-40 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/4"></div>
        <div class="flex items-center justify-between mb-6 relative z-10">
            <a href="login.php" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center text-white hover:bg-white/30 transition-all">
                <iconify-icon icon="mdi:arrow-left"></iconify-icon>
            </a>
            <button id="themeToggle" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center text-white hover:bg-white/30 transition-all">
                <iconify-icon icon="mdi:weather-sunny" class="dark:hidden"></iconify-icon>
                <iconify-icon icon="mdi:weather-night" class="hidden dark:block"></iconify-icon>
            </button>
        </div>
        <div class="relative z-10">
            <h1 class="text-2xl font-black text-white mb-1">Buat Akun Baru</h1>
            <p class="text-white/70 text-sm">Daftar dan ikuti perlombaan seru!</p>
        </div>
        <!-- Step indicator -->
        <div class="flex gap-2 mt-5 relative z-10">
            <div class="step-dot active w-8 h-1.5 rounded-full" id="dot1"></div>
            <div class="step-dot w-8 h-1.5 rounded-full" id="dot2"></div>
            <div class="step-dot w-4 h-1.5 rounded-full" id="dot3"></div>
        </div>
    </div>

    <!-- Form -->
    <div class="px-6 py-7">
        <div id="alertBox" class="hidden mb-5 p-4 rounded-2xl flex items-start gap-3 text-sm font-500">
            <iconify-icon icon="mdi:alert-circle" class="text-lg mt-0.5 flex-shrink-0"></iconify-icon>
            <span id="alertMsg"></span>
        </div>

        <form id="registerForm">
            <!-- Step 1: Data Utama -->
            <div id="step1" class="space-y-4">
                <p class="text-xs font-700 text-primary uppercase tracking-widest mb-4">Langkah 1 dari 3 - Data Utama</p>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Nama Lengkap</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:account-outline" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="text" name="nama" id="nama" required placeholder="Nama lengkap kamu"
                            class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Email</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:email-outline" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="email" name="email" id="email" required placeholder="nama@email.com"
                            class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Nomor HP/WhatsApp</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:phone-outline" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="tel" name="no_hp" id="no_hp" required placeholder="08xxxxxxxxxx"
                            class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500">
                    </div>
                </div>
                <button type="button" onclick="goStep(2)" class="w-full gradient-primary text-white font-800 py-4 rounded-2xl flex items-center justify-center gap-2 hover:opacity-90 transition-all shadow-lg shadow-primary/30 text-sm mt-2">
                    Lanjut <iconify-icon icon="mdi:arrow-right" class="text-lg"></iconify-icon>
                </button>
            </div>

            <!-- Step 2: Data Pribadi -->
            <div id="step2" class="space-y-4 hidden">
                <p class="text-xs font-700 text-primary uppercase tracking-widest mb-4">Langkah 2 dari 3 - Data Pribadi</p>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Tanggal Lahir</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:calendar" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                            class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white outline-none font-500">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-2">Jenis Kelamin</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3.5 border-2 border-gray-200 dark:border-dark-border rounded-2xl cursor-pointer hover:border-primary transition-all has-[:checked]:border-primary has-[:checked]:bg-primary-50 dark:has-[:checked]:bg-primary-900/20">
                            <input type="radio" name="jenis_kelamin" value="L" class="accent-primary">
                            <iconify-icon icon="mdi:gender-male" class="text-blue-500 text-lg"></iconify-icon>
                            <span class="text-sm font-600 text-gray-700 dark:text-gray-200">Laki-laki</span>
                        </label>
                        <label class="flex items-center gap-3 p-3.5 border-2 border-gray-200 dark:border-dark-border rounded-2xl cursor-pointer hover:border-primary transition-all has-[:checked]:border-primary has-[:checked]:bg-primary-50 dark:has-[:checked]:bg-primary-900/20">
                            <input type="radio" name="jenis_kelamin" value="P" class="accent-primary">
                            <iconify-icon icon="mdi:gender-female" class="text-pink-500 text-lg"></iconify-icon>
                            <span class="text-sm font-600 text-gray-700 dark:text-gray-200">Perempuan</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Alamat</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:map-marker-outline" class="absolute left-4 top-3.5 text-gray-400 text-lg"></iconify-icon>
                        <textarea name="alamat" id="alamat" rows="3" placeholder="Alamat lengkap kamu"
                            class="input-field w-full pl-11 pr-4 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500 resize-none"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 mt-2">
                    <button type="button" onclick="goStep(1)" class="flex-1 py-4 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-200 font-700 rounded-2xl hover:border-primary hover:text-primary transition-all text-sm flex items-center justify-center gap-2">
                        <iconify-icon icon="mdi:arrow-left"></iconify-icon> Kembali
                    </button>
                    <button type="button" onclick="goStep(3)" class="flex-1 gradient-primary text-white font-800 py-4 rounded-2xl flex items-center justify-center gap-2 hover:opacity-90 transition-all text-sm">
                        Lanjut <iconify-icon icon="mdi:arrow-right"></iconify-icon>
                    </button>
                </div>
            </div>

            <!-- Step 3: Password -->
            <div id="step3" class="space-y-4 hidden">
                <p class="text-xs font-700 text-primary uppercase tracking-widest mb-4">Langkah 3 dari 3 - Password</p>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Password</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:lock-outline" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="password" name="password" id="password" required placeholder="Minimal 8 karakter"
                            class="input-field w-full pl-11 pr-12 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500">
                        <button type="button" id="togglePass1" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary transition-colors">
                            <iconify-icon icon="mdi:eye-outline" id="eye1" class="text-lg"></iconify-icon>
                        </button>
                    </div>
                    <!-- Password strength -->
                    <div class="mt-2 flex gap-1" id="strengthBars">
                        <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-dark-border" id="sb1"></div>
                        <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-dark-border" id="sb2"></div>
                        <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-dark-border" id="sb3"></div>
                        <div class="h-1 flex-1 rounded-full bg-gray-200 dark:bg-dark-border" id="sb4"></div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Konfirmasi Password</label>
                    <div class="relative">
                        <iconify-icon icon="mdi:lock-check-outline" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg"></iconify-icon>
                        <input type="password" name="password_confirm" id="password_confirm" required placeholder="Ulangi password"
                            class="input-field w-full pl-11 pr-12 py-3.5 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-2xl text-sm text-gray-900 dark:text-white placeholder-gray-400 outline-none font-500">
                    </div>
                </div>
                <!-- Terms -->
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" id="terms" class="mt-1 accent-primary flex-shrink-0">
                    <span class="text-xs text-gray-500 dark:text-gray-400">Saya menyetujui <a href="#" class="text-primary font-600">Syarat dan Ketentuan</a> serta <a href="#" class="text-primary font-600">Kebijakan Privasi</a> LebaranFest.id</span>
                </label>
                <div class="flex gap-3 mt-2">
                    <button type="button" onclick="goStep(2)" class="flex-shrink-0 px-5 py-4 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-200 font-700 rounded-2xl hover:border-primary hover:text-primary transition-all text-sm flex items-center gap-2">
                        <iconify-icon icon="mdi:arrow-left"></iconify-icon>
                    </button>
                    <button type="submit" id="btnRegister" class="flex-1 gradient-primary text-white font-800 py-4 rounded-2xl flex items-center justify-center gap-2 hover:opacity-90 transition-all shadow-lg shadow-primary/30 text-sm">
                        <iconify-icon icon="mdi:account-plus" id="regIcon"></iconify-icon>
                        <span id="regText">Buat Akun</span>
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-6 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Sudah punya akun? <a href="login.php" class="text-primary font-700 hover:underline">Masuk di sini</a>
            </p>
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

// Step navigation
function goStep(n) {
    [1,2,3].forEach(i => {
        document.getElementById('step'+i).classList.toggle('hidden', i !== n);
        const dot = document.getElementById('dot'+i);
        if (i <= n) { dot.classList.add('active'); dot.style.background='#6419fa'; }
        else { dot.classList.remove('active'); dot.style.background=''; }
    });
    if (n === 1) { document.getElementById('dot1').style.background='#6419fa'; }
}

// Password toggle
let s1 = false;
$('#togglePass1').click(() => {
    s1 = !s1;
    $('#password').attr('type', s1 ? 'text' : 'password');
    $('#eye1').attr('icon', s1 ? 'mdi:eye-off-outline' : 'mdi:eye-outline');
});

// Password strength
$('#password').on('input', function() {
    const v = $(this).val();
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const colors = ['','bg-red-500','bg-yellow-500','bg-blue-500','bg-green-500'];
    [1,2,3,4].forEach(i => {
        const el = document.getElementById('sb'+i);
        el.className = 'h-1 flex-1 rounded-full ' + (i <= score ? colors[score] : 'bg-gray-200 dark:bg-dark-border');
    });
});

// Register submit
$('#registerForm').on('submit', function(e) {
    e.preventDefault();
    if (!$('#terms').is(':checked')) { showAlert('Harap setujui syarat dan ketentuan.', 'error'); return; }
    if ($('#password').val() !== $('#password_confirm').val()) { showAlert('Password tidak cocok.', 'error'); return; }
    if ($('#password').val().length < 8) { showAlert('Password minimal 8 karakter.', 'error'); return; }

    $('#btnRegister').prop('disabled', true);
    $('#regText').text('Mendaftarkan...');
    $('#regIcon').attr('icon', 'mdi:loading');
    $('#alertBox').addClass('hidden');

    $.ajax({
        url: 'process.php',
        method: 'POST',
        data: $(this).serialize() + '&action=register',
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                const redirectUrl = (res && res.data && res.data.redirect) ? res.data.redirect : '../index.php';
                $('#regIcon').attr('icon', 'mdi:check');
                $('#regText').text('Berhasil!');
                showAlert('Akun berhasil dibuat! Mengalihkan...', 'success');
                setTimeout(() => { window.location.href = redirectUrl; }, 1200);
            } else {
                showAlert(res.message, 'error');
                $('#btnRegister').prop('disabled', false);
                $('#regText').text('Buat Akun');
                $('#regIcon').attr('icon', 'mdi:account-plus');
            }
        },
        error: function() {
            showAlert('Terjadi kesalahan. Silakan coba lagi.', 'error');
            $('#btnRegister').prop('disabled', false);
            $('#regText').text('Buat Akun');
            $('#regIcon').attr('icon', 'mdi:account-plus');
        }
    });
});

function showAlert(msg, type) {
    const box = $('#alertBox');
    const colors = {
        error: 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-800',
        success: 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400 border border-green-200 dark:border-green-800'
    };
    box.removeClass().addClass((colors[type] || colors.error) + ' mb-5 p-4 rounded-2xl flex items-start gap-3 text-sm font-500').show();
    $('#alertMsg').text(msg);
}
</script>
</body>
</html>
