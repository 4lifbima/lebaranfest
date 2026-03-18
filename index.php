<?php
require_once 'includes/functions.php';
startSession();
$isLoggedIn = isLoggedIn();
$isAdmin = isAdmin();

if ($isLoggedIn) {
    if ($isAdmin) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit();
}

// Fetch lomba aktif for landing page
$db = getDB();
$lomba = $db->query("SELECT l.*, k.nama as nama_kategori, k.warna, k.icon,
    (SELECT COUNT(*) FROM pendaftaran p WHERE p.lomba_id = l.id AND p.status != 'dibatalkan') as jumlah_peserta
    FROM lomba l JOIN kategori_lomba k ON l.kategori_id = k.id
    WHERE l.status = 'aktif' ORDER BY l.created_at DESC LIMIT 6")->fetchAll();

$stats = $db->query("SELECT 
    (SELECT COUNT(*) FROM lomba WHERE status='aktif') as total_lomba,
    (SELECT COUNT(*) FROM users WHERE role='user' AND status='aktif') as total_peserta,
    (SELECT COUNT(*) FROM pendaftaran WHERE status='diterima') as total_diterima,
    (SELECT COUNT(*) FROM kategori_lomba) as total_kategori")->fetch();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>LebaranFest.id - Festival Lomba Lebaran Terbesar</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: '#6419fa',
                    50: '#f3eeff',
                    100: '#e9dfff',
                    200: '#d5bfff',
                    300: '#b490ff',
                    400: '#9460ff',
                    500: '#6419fa',
                    600: '#5a15e0',
                    700: '#4a10bb',
                    800: '#3b0d96',
                    900: '#2e0a78',
                },
                dark: {
                    DEFAULT: '#0f0f1a',
                    card: '#1a1a2e',
                    border: '#2a2a45',
                }
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'sans-serif'],
            },
        }
    }
}
</script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://code.iconify.design/iconify-icon/1.0.8/iconify-icon.min.js"></script>
<style>
    * { font-family: 'Plus Jakarta Sans', sans-serif; }
    .gradient-primary { background: linear-gradient(135deg, #6419fa 0%, #a855f7 50%, #ec4899 100%); }
    .gradient-text { background: linear-gradient(135deg, #6419fa, #a855f7, #ec4899); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .glass { backdrop-filter: blur(20px); background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15); }
    .card-hover { transition: all 0.3s cubic-bezier(0.4,0,0.2,1); }
    .card-hover:hover { transform: translateY(-6px); box-shadow: 0 20px 60px rgba(100,25,250,0.2); }
    .hero-bg { background: radial-gradient(ellipse at top, #6419fa15 0%, transparent 60%), radial-gradient(ellipse at bottom right, #ec489915 0%, transparent 60%); }
    .mobile-frame { max-width: 430px; margin: 0 auto; }
    .pattern-bg { background-image: radial-gradient(circle at 1px 1px, rgba(100,25,250,0.15) 1px, transparent 0); background-size: 32px 32px; }
    .ornament { background: conic-gradient(from 0deg, #6419fa, #a855f7, #ec4899, #6419fa); }
    @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
    @keyframes pulse-glow { 0%,100%{box-shadow:0 0 20px rgba(100,25,250,0.3)} 50%{box-shadow:0 0 40px rgba(100,25,250,0.6)} }
    .float-anim { animation: float 4s ease-in-out infinite; }
    .pulse-glow { animation: pulse-glow 2s ease-in-out infinite; }
    .nav-blur { backdrop-filter: blur(20px); background: rgba(255,255,255,0.85); }
    .dark .nav-blur { background: rgba(15,15,26,0.9); }
    .badge-kategori { font-size: 10px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; }
    html.dark body { background-color: #0f0f1a; color: #e2e8f0; }
    ::-webkit-scrollbar { width: 6px; } ::-webkit-scrollbar-thumb { background: #6419fa; border-radius: 3px; }
</style>
</head>
<body class="bg-white dark:bg-dark text-gray-900 dark:text-gray-100 transition-colors duration-300">

<!-- Navbar -->
<nav class="fixed top-0 left-0 right-0 z-50 nav-blur border-b border-gray-200 dark:border-dark-border shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="index.php" class="flex items-center gap-2">
                <div class="w-9 h-9 gradient-primary rounded-xl flex items-center justify-center pulse-glow">
                    <iconify-icon icon="mdi:star-crescent" class="text-white text-lg"></iconify-icon>
                </div>
                <div>
                    <span class="font-black text-lg gradient-text">LebaranFest</span>
                    <span class="font-black text-lg text-gray-900 dark:text-white">.id</span>
                </div>
            </a>
            <div class="hidden md:flex items-center gap-6">
                <a href="#lomba" class="text-sm font-600 text-gray-600 dark:text-gray-300 hover:text-primary transition-colors">Perlombaan</a>
                <a href="#cara-daftar" class="text-sm font-600 text-gray-600 dark:text-gray-300 hover:text-primary transition-colors">Cara Daftar</a>
                <a href="#kontak" class="text-sm font-600 text-gray-600 dark:text-gray-300 hover:text-primary transition-colors">Kontak</a>
            </div>
            <div class="flex items-center gap-3">
                <button id="themeToggle" class="w-9 h-9 rounded-xl border border-gray-200 dark:border-dark-border flex items-center justify-center text-gray-600 dark:text-gray-300 hover:border-primary hover:text-primary transition-all">
                    <iconify-icon icon="mdi:weather-sunny" class="dark:hidden text-base"></iconify-icon>
                    <iconify-icon icon="mdi:weather-night" class="hidden dark:block text-base"></iconify-icon>
                </button>
                <a href="auth/login.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-600 text-primary border border-primary rounded-xl hover:bg-primary hover:text-white transition-all">
                    <iconify-icon icon="mdi:login"></iconify-icon> Masuk
                </a>
                <a href="auth/register.php" class="flex items-center gap-2 px-4 py-2 text-sm font-700 text-white gradient-primary rounded-xl hover:opacity-90 transition-all shadow-md">
                    <iconify-icon icon="mdi:account-plus"></iconify-icon>
                    <span class="hidden sm:inline">Daftar</span>
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="min-h-screen flex items-center pt-16 hero-bg pattern-bg relative overflow-hidden">
    <!-- Decorative blobs -->
    <div class="absolute top-20 left-10 w-72 h-72 bg-primary-100 dark:bg-primary-900/20 rounded-full blur-3xl opacity-60"></div>
    <div class="absolute bottom-20 right-10 w-96 h-96 bg-pink-100 dark:bg-pink-900/20 rounded-full blur-3xl opacity-60"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 relative z-10">
        <div class="grid lg:grid-cols-2 gap-16 items-center">
            <!-- Left Content -->
            <div>
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-primary-50 dark:bg-primary-900/30 border border-primary-200 dark:border-primary-700 rounded-full mb-6">
                    <iconify-icon icon="mdi:star-crescent" class="text-primary text-sm"></iconify-icon>
                    <span class="text-xs font-700 text-primary tracking-wider uppercase">Festival Lebaran 2025</span>
                </div>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-tight mb-6">
                    Rayakan Lebaran<br>
                    dengan <span class="gradient-text">Semangat</span><br>
                    Berlomba!
                </h1>
                <p class="text-base sm:text-lg text-gray-600 dark:text-gray-300 leading-relaxed mb-8 max-w-lg">
                    Daftarkan dirimu dan ikuti berbagai perlombaan seru di LebaranFest.id. 
                    Dari lomba anak-anak hingga dewasa, semua ada di sini!
                </p>
                <div class="flex flex-wrap gap-4 mb-10">
                    <a href="auth/register.php" class="inline-flex items-center gap-2 px-6 py-3.5 text-white font-700 gradient-primary rounded-2xl hover:opacity-90 transition-all shadow-lg shadow-primary/30">
                        <iconify-icon icon="mdi:rocket-launch"></iconify-icon>
                        Daftar Sekarang
                    </a>
                    <a href="#lomba" class="inline-flex items-center gap-2 px-6 py-3.5 font-700 border-2 border-gray-200 dark:border-dark-border rounded-2xl hover:border-primary hover:text-primary transition-all">
                        <iconify-icon icon="mdi:trophy-outline"></iconify-icon>
                        Lihat Perlombaan
                    </a>
                </div>
                <!-- Stats -->
                <div class="grid grid-cols-3 gap-4">
                    <div class="text-center p-4 bg-gray-50 dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border">
                        <div class="text-2xl font-black gradient-text"><?= $stats['total_lomba'] ?>+</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-500 mt-1">Perlombaan</div>
                    </div>
                    <div class="text-center p-4 bg-gray-50 dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border">
                        <div class="text-2xl font-black gradient-text"><?= $stats['total_peserta'] ?>+</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-500 mt-1">Peserta</div>
                    </div>
                    <div class="text-center p-4 bg-gray-50 dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border">
                        <div class="text-2xl font-black gradient-text"><?= $stats['total_kategori'] ?>+</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 font-500 mt-1">Kategori</div>
                    </div>
                </div>
            </div>

            <!-- Right - Mobile Frame Mockup -->
            <div class="flex justify-center lg:justify-end">
                <div class="relative float-anim">
                    <!-- Phone Frame -->
                    <div class="w-72 h-[580px] bg-gray-900 rounded-[40px] p-3 shadow-2xl shadow-primary/30 relative">
                        <div class="absolute top-6 left-1/2 -translate-x-1/2 w-24 h-6 bg-gray-800 rounded-full z-10"></div>
                        <div class="w-full h-full bg-white dark:bg-dark-card rounded-[32px] overflow-hidden relative">
                            <!-- App Header -->
                            <div class="gradient-primary px-4 pt-10 pb-6">
                                <div class="flex items-center justify-between mb-4">
                                    <div>
                                        <p class="text-white/70 text-xs font-500">Selamat Datang di</p>
                                        <p class="text-white font-black text-base">LebaranFest.id</p>
                                    </div>
                                    <div class="w-8 h-8 bg-white/20 rounded-xl flex items-center justify-center">
                                        <iconify-icon icon="mdi:bell" class="text-white text-base"></iconify-icon>
                                    </div>
                                </div>
                                <div class="bg-white/15 rounded-xl px-3 py-2.5 flex items-center gap-2">
                                    <iconify-icon icon="mdi:magnify" class="text-white/70 text-sm"></iconify-icon>
                                    <span class="text-white/60 text-xs">Cari perlombaan...</span>
                                </div>
                            </div>
                            <!-- App Content -->
                            <div class="px-3 py-3 space-y-3 overflow-hidden">
                                <p class="text-xs font-700 text-gray-700 dark:text-gray-200">Lomba Unggulan</p>
                                <?php foreach(array_slice($lomba, 0, 3) as $l): ?>
                                <div class="bg-gray-50 dark:bg-dark-border rounded-xl p-3 flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color: <?= $l['warna'] ?>20">
                                        <iconify-icon icon="<?= $l['icon'] ?>" style="color: <?= $l['warna'] ?>" class="text-base"></iconify-icon>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-700 text-gray-800 dark:text-gray-100 truncate"><?= $l['nama'] ?></p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400"><?= formatTanggal($l['tanggal_pelaksanaan']) ?></p>
                                    </div>
                                    <div class="w-6 h-6 gradient-primary rounded-lg flex items-center justify-center flex-shrink-0">
                                        <iconify-icon icon="mdi:chevron-right" class="text-white text-xs"></iconify-icon>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <div class="gradient-primary rounded-xl p-3 flex items-center gap-3">
                                    <iconify-icon icon="mdi:trophy" class="text-white text-2xl"></iconify-icon>
                                    <div>
                                        <p class="text-white font-700 text-xs">Total Hadiah</p>
                                        <p class="text-white/80 text-xs">Puluhan Juta Rupiah!</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Floating badges -->
                    <div class="absolute -right-8 top-16 glass text-white px-3 py-2 rounded-2xl text-xs font-700 shadow-xl">
                        <iconify-icon icon="mdi:trophy" class="text-yellow-400"></iconify-icon> Hadiah Jutaan!
                    </div>
                    <div class="absolute -left-10 bottom-24 glass text-white px-3 py-2 rounded-2xl text-xs font-700 shadow-xl">
                        <iconify-icon icon="mdi:account-group" class="text-green-400"></iconify-icon> <?= $stats['total_peserta'] ?> Peserta
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Lomba Section -->
<section id="lomba" class="py-20 bg-gray-50 dark:bg-dark-card">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-primary-50 dark:bg-primary-900/30 border border-primary-200 dark:border-primary-700 rounded-full mb-4">
                <iconify-icon icon="mdi:trophy-outline" class="text-primary text-sm"></iconify-icon>
                <span class="text-xs font-700 text-primary tracking-wider uppercase">Perlombaan</span>
            </div>
            <h2 class="text-3xl sm:text-4xl font-black mb-4">Pilihan <span class="gradient-text">Lomba Seru</span></h2>
            <p class="text-gray-500 dark:text-gray-400 max-w-xl mx-auto">Daftar dan ikuti perlombaan favoritmu. Tunjukkan bakat terbaikmu dan raih hadiah menarik!</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach($lomba as $l): ?>
            <div class="card-hover bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-3xl overflow-hidden">
                <!-- Card Header -->
                <div class="h-32 relative flex items-center justify-center" style="background: linear-gradient(135deg, <?= $l['warna'] ?>15, <?= $l['warna'] ?>30)">
                    <iconify-icon icon="<?= $l['icon'] ?>" style="color: <?= $l['warna'] ?>" class="text-6xl opacity-40 absolute right-4 top-1/2 -translate-y-1/2"></iconify-icon>
                    <div>
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center shadow-lg" style="background-color: <?= $l['warna'] ?>">
                            <iconify-icon icon="<?= $l['icon'] ?>" class="text-white text-2xl"></iconify-icon>
                        </div>
                    </div>
                    <div class="absolute top-3 left-3">
                        <span class="badge-kategori px-2.5 py-1 rounded-full text-white font-700" style="background-color: <?= $l['warna'] ?>"><?= $l['nama_kategori'] ?></span>
                    </div>
                    <?php if($l['biaya_pendaftaran'] == 0): ?>
                    <div class="absolute top-3 right-3">
                        <span class="badge-kategori px-2.5 py-1 rounded-full bg-green-500 text-white font-700">Gratis</span>
                    </div>
                    <?php endif; ?>
                </div>
                <!-- Card Body -->
                <div class="p-5">
                    <h3 class="font-800 text-gray-900 dark:text-white text-base mb-2 leading-snug"><?= $l['nama'] ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4 line-clamp-2"><?= $l['deskripsi'] ?></p>
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <iconify-icon icon="mdi:calendar" class="text-primary flex-shrink-0"></iconify-icon>
                            <span><?= formatTanggal($l['tanggal_pelaksanaan']) ?></span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <iconify-icon icon="mdi:map-marker" class="text-primary flex-shrink-0"></iconify-icon>
                            <span class="truncate"><?= $l['lokasi'] ?></span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <iconify-icon icon="mdi:account-group" class="text-primary flex-shrink-0"></iconify-icon>
                            <span><?= $l['jumlah_peserta'] ?><?= $l['kuota'] ? '/'.$l['kuota'] : '' ?> Peserta</span>
                        </div>
                    </div>
                    <?php if($l['kuota']): ?>
                    <div class="mb-4">
                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                            <span>Kuota</span>
                            <span><?= $l['jumlah_peserta'] ?>/<?= $l['kuota'] ?></span>
                        </div>
                        <div class="h-1.5 bg-gray-100 dark:bg-dark-border rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all" style="width: <?= min(100, ($l['jumlah_peserta']/$l['kuota'])*100) ?>%; background-color: <?= $l['warna'] ?>"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <a href="auth/register.php" class="w-full flex items-center justify-center gap-2 py-2.5 text-sm font-700 text-white gradient-primary rounded-xl hover:opacity-90 transition-all">
                        <iconify-icon icon="mdi:pencil-plus"></iconify-icon>
                        Daftar Lomba
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-10">
            <a href="auth/register.php" class="inline-flex items-center gap-2 px-6 py-3 border-2 border-primary text-primary font-700 rounded-2xl hover:bg-primary hover:text-white transition-all">
                <iconify-icon icon="mdi:view-grid"></iconify-icon>
                Lihat Semua Lomba
            </a>
        </div>
    </div>
</section>

<!-- Cara Daftar Section -->
<section id="cara-daftar" class="py-20 bg-white dark:bg-dark">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-14">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-primary-50 dark:bg-primary-900/30 border border-primary-200 dark:border-primary-700 rounded-full mb-4">
                <iconify-icon icon="mdi:information-outline" class="text-primary text-sm"></iconify-icon>
                <span class="text-xs font-700 text-primary tracking-wider uppercase">Cara Mendaftar</span>
            </div>
            <h2 class="text-3xl sm:text-4xl font-black mb-4">Mudah dan <span class="gradient-text">Cepat</span></h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php $steps = [
                ['icon'=>'mdi:account-plus','title'=>'Buat Akun','desc'=>'Daftarkan diri dengan email dan data yang valid'],
                ['icon'=>'mdi:login','title'=>'Masuk','desc'=>'Login ke akun yang sudah kamu buat'],
                ['icon'=>'mdi:trophy-outline','title'=>'Pilih Lomba','desc'=>'Jelajahi dan pilih lomba yang ingin diikuti'],
                ['icon'=>'mdi:check-circle','title'=>'Daftar','desc'=>'Isi formulir dan konfirmasi pendaftaran'],
            ]; ?>
            <?php foreach($steps as $i => $step): ?>
            <div class="text-center group">
                <div class="relative inline-block mb-4">
                    <div class="w-16 h-16 gradient-primary rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-primary/30 group-hover:scale-110 transition-transform">
                        <iconify-icon icon="<?= $step['icon'] ?>" class="text-white text-2xl"></iconify-icon>
                    </div>
                    <div class="absolute -top-2 -right-2 w-6 h-6 bg-gray-900 dark:bg-white text-white dark:text-gray-900 rounded-full text-xs font-800 flex items-center justify-center"><?= $i+1 ?></div>
                </div>
                <h3 class="font-800 text-gray-900 dark:text-white mb-1"><?= $step['title'] ?></h3>
                <p class="text-sm text-gray-500 dark:text-gray-400"><?= $step['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-20 bg-gray-50 dark:bg-dark-card" id="kontak">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="gradient-primary rounded-3xl p-10 text-center relative overflow-hidden">
            <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -translate-y-1/2 translate-x-1/4"></div>
            <div class="absolute bottom-0 left-0 w-48 h-48 bg-white/10 rounded-full translate-y-1/2 -translate-x-1/4"></div>
            <div class="relative z-10">
                <iconify-icon icon="mdi:party-popper" class="text-white text-5xl mb-4"></iconify-icon>
                <h2 class="text-3xl font-black text-white mb-3">Siap Berlomba?</h2>
                <p class="text-white/80 mb-8">Bergabung sekarang dan ikuti berbagai perlombaan seru di LebaranFest.id!</p>
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="auth/register.php" class="inline-flex items-center gap-2 px-8 py-3.5 bg-white text-primary font-800 rounded-2xl hover:bg-gray-100 transition-all shadow-lg">
                        <iconify-icon icon="mdi:rocket-launch"></iconify-icon>
                        Daftar Sekarang
                    </a>
                    <a href="auth/login.php" class="inline-flex items-center gap-2 px-8 py-3.5 bg-white/20 text-white font-700 border border-white/30 rounded-2xl hover:bg-white/30 transition-all">
                        <iconify-icon icon="mdi:login"></iconify-icon>
                        Sudah Punya Akun
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-white dark:bg-dark border-t border-gray-100 dark:border-dark-border py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 gradient-primary rounded-xl flex items-center justify-center">
                    <iconify-icon icon="mdi:star-crescent" class="text-white text-sm"></iconify-icon>
                </div>
                <span class="font-black"><span class="gradient-text">LebaranFest</span>.id</span>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400">2025 LebaranFest.id. Festival Lomba Lebaran Terbesar.</p>
            <div class="flex items-center gap-3">
                <a href="#" class="w-8 h-8 bg-gray-100 dark:bg-dark-card rounded-xl flex items-center justify-center text-gray-500 hover:text-primary hover:bg-primary-50 transition-all">
                    <iconify-icon icon="mdi:instagram"></iconify-icon>
                </a>
                <a href="#" class="w-8 h-8 bg-gray-100 dark:bg-dark-card rounded-xl flex items-center justify-center text-gray-500 hover:text-primary hover:bg-primary-50 transition-all">
                    <iconify-icon icon="mdi:facebook"></iconify-icon>
                </a>
                <a href="#" class="w-8 h-8 bg-gray-100 dark:bg-dark-card rounded-xl flex items-center justify-center text-gray-500 hover:text-primary hover:bg-primary-50 transition-all">
                    <iconify-icon icon="mdi:whatsapp"></iconify-icon>
                </a>
            </div>
        </div>
    </div>
</footer>

<script>
// Dark mode
const toggle = document.getElementById('themeToggle');
const html = document.documentElement;
const saved = localStorage.getItem('theme');
if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    html.classList.add('dark');
}
toggle.addEventListener('click', () => {
    html.classList.toggle('dark');
    localStorage.setItem('theme', html.classList.contains('dark') ? 'dark' : 'light');
});
</script>
</body>
</html>
