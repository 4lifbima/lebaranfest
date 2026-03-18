<?php
require_once '../includes/functions.php';
requireLogin('../auth/login.php');
if (isAdmin()) { header('Location: ../admin/dashboard.php'); exit(); }
$user = getCurrentUser();
$db = getDB();

$stats = [
    'total_daftar' => $db->query("SELECT COUNT(*) FROM pendaftaran WHERE user_id = {$user['id']}")->fetch(PDO::FETCH_NUM)[0],
    'diterima' => $db->query("SELECT COUNT(*) FROM pendaftaran WHERE user_id = {$user['id']} AND status='diterima'")->fetch(PDO::FETCH_NUM)[0],
    'menunggu' => $db->query("SELECT COUNT(*) FROM pendaftaran WHERE user_id = {$user['id']} AND status='menunggu'")->fetch(PDO::FETCH_NUM)[0],
];

$pendaftaran = $db->query("SELECT p.*, l.nama as nama_lomba, l.tanggal_pelaksanaan, l.lokasi, k.nama as nama_kategori, k.warna, k.icon
    FROM pendaftaran p
    JOIN lomba l ON p.lomba_id = l.id
    JOIN kategori_lomba k ON l.kategori_id = k.id
    WHERE p.user_id = {$user['id']}
    ORDER BY p.created_at DESC LIMIT 5")->fetchAll();

$lomba_tersedia = $db->query("SELECT l.*, k.nama as nama_kategori, k.warna, k.icon,
    (SELECT COUNT(*) FROM pendaftaran WHERE lomba_id = l.id AND status != 'dibatalkan') as jml_peserta
    FROM lomba l JOIN kategori_lomba k ON l.kategori_id = k.id
    WHERE l.status = 'aktif'
    AND l.id NOT IN (SELECT lomba_id FROM pendaftaran WHERE user_id = {$user['id']})
    ORDER BY l.tanggal_pelaksanaan ASC LIMIT 6")->fetchAll();

$statusColors = ['menunggu'=>'yellow','diterima'=>'green','ditolak'=>'red','dibatalkan'=>'gray'];
$statusIcons = ['menunggu'=>'mdi:clock-outline','diterima'=>'mdi:check-circle','ditolak'=>'mdi:close-circle','dibatalkan'=>'mdi:cancel'];
$statusLabel = ['menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','dibatalkan'=>'Dibatalkan'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Dashboard - LebaranFest.id</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
    darkMode: 'class',
    theme: {
        extend: {
            colors: {
                primary: { DEFAULT: '#6419fa', 50:'#f3eeff', 100:'#e9dfff', 200:'#d5bfff', 500:'#6419fa', 600:'#5a15e0', 700:'#4a10bb' },
                dark: { DEFAULT:'#0f0f1a', card:'#1a1a2e', border:'#2a2a45' }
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
    html.dark body { background-color: #0f0f1a; }
    .tab-content { display: none; }
    .tab-content.active { display: block; }
    .bottom-nav-item.active iconify-icon { color: #6419fa; }
    .bottom-nav-item.active span { color: #6419fa; }
    .input-field:focus { border-color: #6419fa; box-shadow: 0 0 0 3px rgba(100,25,250,0.12); }
    @keyframes slide-up { from { opacity:0; transform: translateY(10px); } to { opacity:1; transform: translateY(0); } }
    .slide-up { animation: slide-up 0.3s ease forwards; }
    .modal { display: none; position: fixed; inset: 0; z-index: 100; }
    .modal.show { display: flex; }
    .card-lomba { transition: all 0.2s; }
    .card-lomba:active { transform: scale(0.97); }
</style>
</head>
<body class="bg-gray-100 dark:bg-dark transition-colors duration-300">

<!-- Mobile App Container -->
<div class="min-h-screen max-w-[430px] mx-auto bg-white dark:bg-dark-card shadow-2xl relative flex flex-col">

    <!-- Header -->
    <div class="gradient-primary px-5 pt-10 pb-16 relative overflow-hidden flex-shrink-0 rounded-b-3xl">
        <div class="absolute top-0 right-0 w-48 h-48 bg-white/10 rounded-full -translate-y-1/4 translate-x-1/4"></div>
        <div class="flex items-center justify-between relative z-10">
            <div>
                <p class="text-white/70 text-xs font-500">Halo, Selamat Datang</p>
                <p class="text-white font-800 text-lg leading-tight"><?= $user['nama'] ?></p>
            </div>
            <div class="flex items-center gap-2">
                <button id="themeToggle" class="w-9 h-9 bg-white/20 rounded-xl flex items-center justify-center text-white hover:bg-white/30 transition-all">
                    <iconify-icon icon="mdi:weather-sunny" class="dark:hidden"></iconify-icon>
                    <iconify-icon icon="mdi:weather-night" class="hidden dark:block"></iconify-icon>
                </button>
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow-lg">
                    <?php if(!empty($user['foto'] ?? '')): ?>
                    <img src="../uploads/<?=$user['foto']?>" class="w-10 h-10 rounded-xl object-cover">
                    <?php else: ?>
                    <iconify-icon icon="mdi:account" class="text-primary text-xl"></iconify-icon>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Quick stats -->
        <div class="grid grid-cols-3 gap-3 mt-5 relative z-10">
            <div class="bg-white/20 rounded-2xl p-3 text-center">
                <div class="text-white font-900 text-xl"><?= $stats['total_daftar'] ?></div>
                <div class="text-white/70 text-xs font-500">Total Daftar</div>
            </div>
            <div class="bg-white/20 rounded-2xl p-3 text-center">
                <div class="text-white font-900 text-xl"><?= $stats['diterima'] ?></div>
                <div class="text-white/70 text-xs font-500">Diterima</div>
            </div>
            <div class="bg-white/20 rounded-2xl p-3 text-center">
                <div class="text-white font-900 text-xl"><?= $stats['menunggu'] ?></div>
                <div class="text-white/70 text-xs font-500">Menunggu</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 overflow-y-auto -mt-8 pb-24">
        <!-- Tab Beranda -->
        <div id="tab-beranda" class="tab-content active px-5 slide-up">
            <!-- Search -->
            <div class="bg-white dark:bg-dark-card rounded-2xl shadow-lg border border-gray-100 dark:border-dark-border p-3 mb-5 flex items-center gap-3">
                <div class="flex-1 flex items-center gap-2 bg-gray-50 dark:bg-dark rounded-xl px-3 py-2.5">
                    <iconify-icon icon="mdi:magnify" class="text-gray-400 text-lg flex-shrink-0"></iconify-icon>
                    <input type="text" id="searchLomba" placeholder="Cari perlombaan..." class="bg-transparent text-sm text-gray-700 dark:text-gray-200 placeholder-gray-400 outline-none w-full font-500">
                </div>
                <button class="w-10 h-10 gradient-primary rounded-xl flex items-center justify-center flex-shrink-0">
                    <iconify-icon icon="mdi:tune" class="text-white text-base"></iconify-icon>
                </button>
            </div>

            <!-- Pendaftaran saya -->
            <?php if (!empty($pendaftaran)): ?>
            <div class="mb-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-800 text-gray-900 dark:text-white text-sm">Pendaftaran Saya</h3>
                    <button onclick="switchTab('tab-pendaftaran')" class="text-xs text-primary font-700">Lihat Semua</button>
                </div>
                <div class="space-y-3">
                    <?php foreach(array_slice($pendaftaran,0,3) as $p): $sc = $statusColors[$p['status']]; ?>
                    <div class="bg-gray-50 dark:bg-dark rounded-2xl p-4 border border-gray-100 dark:border-dark-border flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color: <?=$p['warna']?>20">
                            <iconify-icon icon="<?=$p['icon']?>" style="color: <?=$p['warna']?>" class="text-lg"></iconify-icon>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-700 text-gray-800 dark:text-gray-100 truncate"><?=$p['nama_lomba']?></p>
                            <p class="text-xs text-gray-500 dark:text-gray-400"><?=formatTanggal($p['tanggal_pelaksanaan'])?></p>
                        </div>
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full bg-<?=$sc?>-100 dark:bg-<?=$sc?>-900/20 text-<?=$sc?>-600 dark:text-<?=$sc?>-400 flex-shrink-0"><?=$statusLabel[$p['status']]?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Lomba Tersedia -->
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-800 text-gray-900 dark:text-white text-sm">Lomba Tersedia</h3>
                    <button onclick="switchTab('tab-lomba')" class="text-xs text-primary font-700">Lihat Semua</button>
                </div>
                <div class="space-y-3" id="lombaList">
                    <?php foreach($lomba_tersedia as $l): ?>
                    <div class="card-lomba bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-2xl overflow-hidden cursor-pointer" onclick="openLombaModal(<?=$l['id']?>)">
                        <div class="h-2 w-full" style="background: linear-gradient(90deg, <?=$l['warna']?>, <?=$l['warna']?>80)"></div>
                        <div class="p-4 flex items-start gap-3">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color: <?=$l['warna']?>20">
                                <iconify-icon icon="<?=$l['icon']?>" style="color: <?=$l['warna']?>" class="text-2xl"></iconify-icon>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2 mb-1">
                                    <p class="text-sm font-800 text-gray-900 dark:text-white leading-snug"><?=$l['nama']?></p>
                                    <?php if($l['biaya_pendaftaran']==0): ?>
                                    <span class="text-xs font-700 px-2 py-0.5 bg-green-100 dark:bg-green-900/20 text-green-600 dark:text-green-400 rounded-full flex-shrink-0">Gratis</span>
                                    <?php else: ?>
                                    <span class="text-xs font-700 px-2 py-0.5 bg-blue-100 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-full flex-shrink-0"><?=formatRupiah($l['biaya_pendaftaran'])?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex flex-wrap gap-3 text-xs text-gray-500 dark:text-gray-400">
                                    <span class="flex items-center gap-1"><iconify-icon icon="mdi:calendar"></iconify-icon><?=formatTanggal($l['tanggal_pelaksanaan'])?></span>
                                    <span class="flex items-center gap-1"><iconify-icon icon="mdi:account-group"></iconify-icon><?=$l['jml_peserta']?><?=$l['kuota']?'/'.$l['kuota']:''?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($lomba_tersedia)): ?>
                    <div class="text-center py-10 text-gray-400 dark:text-gray-600">
                        <iconify-icon icon="mdi:trophy-outline" class="text-4xl mb-2"></iconify-icon>
                        <p class="text-sm">Kamu sudah mendaftar semua lomba</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab Lomba -->
        <div id="tab-lomba" class="tab-content px-5">
            <div class="mt-3 mb-4">
                <h3 class="font-800 text-gray-900 dark:text-white text-sm mb-3">Semua Perlombaan</h3>
            </div>
            <div class="space-y-3">
                <?php
                $all_lomba = $db->query("SELECT l.*, k.nama as nama_kategori, k.warna, k.icon,
                    (SELECT COUNT(*) FROM pendaftaran p WHERE p.lomba_id = l.id AND p.status != 'dibatalkan') as jml_peserta,
                    (SELECT COUNT(*) FROM pendaftaran p WHERE p.lomba_id = l.id AND p.user_id = {$user['id']}) as sudah_daftar
                    FROM lomba l JOIN kategori_lomba k ON l.kategori_id = k.id
                    WHERE l.status = 'aktif' ORDER BY l.tanggal_pelaksanaan ASC")->fetchAll();
                foreach($all_lomba as $l):
                ?>
                <div class="card-lomba bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-2xl overflow-hidden">
                    <div class="h-2 w-full" style="background: linear-gradient(90deg, <?=$l['warna']?>, <?=$l['warna']?>80)"></div>
                    <div class="p-4">
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color: <?=$l['warna']?>20">
                                <iconify-icon icon="<?=$l['icon']?>" style="color: <?=$l['warna']?>" class="text-2xl"></iconify-icon>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-800 text-gray-900 dark:text-white"><?=$l['nama']?></p>
                                    <?php if($l['biaya_pendaftaran']==0): ?>
                                    <span class="text-xs font-700 px-2 py-0.5 bg-green-100 dark:bg-green-900/20 text-green-600 dark:text-green-400 rounded-full flex-shrink-0">Gratis</span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs font-600 px-2 py-0.5 rounded-full text-white" style="background-color:<?=$l['warna']?>"><?=$l['nama_kategori']?></span>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3 line-clamp-2"><?=$l['deskripsi']?></p>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400 mb-3">
                            <span class="flex items-center gap-1"><iconify-icon icon="mdi:calendar"></iconify-icon><?=formatTanggal($l['tanggal_pelaksanaan'])?></span>
                            <span class="flex items-center gap-1"><iconify-icon icon="mdi:map-marker"></iconify-icon><?=$l['lokasi']?></span>
                            <span class="flex items-center gap-1"><iconify-icon icon="mdi:account-group"></iconify-icon><?=$l['jml_peserta']?><?=$l['kuota']?'/'.$l['kuota']:''?> Peserta</span>
                        </div>
                        <?php if($l['sudah_daftar']): ?>
                        <div class="flex items-center gap-2 py-2.5 bg-green-50 dark:bg-green-900/20 rounded-xl text-green-600 dark:text-green-400 text-xs font-700 px-3">
                            <iconify-icon icon="mdi:check-circle"></iconify-icon> Sudah Terdaftar
                        </div>
                        <?php elseif($l['kuota'] && $l['jml_peserta'] >= $l['kuota']): ?>
                        <div class="flex items-center gap-2 py-2.5 bg-red-50 dark:bg-red-900/20 rounded-xl text-red-500 text-xs font-700 px-3">
                            <iconify-icon icon="mdi:close-circle"></iconify-icon> Kuota Penuh
                        </div>
                        <?php else: ?>
                        <button onclick="openLombaModal(<?=$l['id']?>)" class="w-full flex items-center justify-center gap-2 py-2.5 gradient-primary text-white text-xs font-700 rounded-xl hover:opacity-90 transition-all">
                            <iconify-icon icon="mdi:pencil-plus"></iconify-icon> Daftar Lomba
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tab Pendaftaran -->
        <div id="tab-pendaftaran" class="tab-content px-5">
            <div class="mt-3 mb-4">
                <h3 class="font-800 text-gray-900 dark:text-white text-sm">Riwayat Pendaftaran</h3>
            </div>
            <?php
            $all_daftar = $db->query("SELECT p.*, l.nama as nama_lomba, l.tanggal_pelaksanaan, l.lokasi, l.hadiah, k.nama as nama_kategori, k.warna, k.icon
                FROM pendaftaran p JOIN lomba l ON p.lomba_id = l.id JOIN kategori_lomba k ON l.kategori_id = k.id
                WHERE p.user_id = {$user['id']} ORDER BY p.created_at DESC")->fetchAll();
            if(empty($all_daftar)): ?>
            <div class="text-center py-16">
                <iconify-icon icon="mdi:clipboard-list-outline" class="text-5xl text-gray-300 dark:text-gray-600 mb-3"></iconify-icon>
                <p class="text-gray-400 dark:text-gray-600 text-sm font-500">Belum ada pendaftaran</p>
                <button onclick="switchTab('tab-lomba')" class="mt-3 text-primary text-sm font-700">Lihat Perlombaan</button>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach($all_daftar as $p): $sc=$statusColors[$p['status']]; $si=$statusIcons[$p['status']]; ?>
                <div class="bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-2xl overflow-hidden">
                    <div class="h-1.5 w-full" style="background-color: <?=$p['warna']?>"></div>
                    <div class="p-4">
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color: <?=$p['warna']?>20">
                                <iconify-icon icon="<?=$p['icon']?>" style="color: <?=$p['warna']?>" class="text-lg"></iconify-icon>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-800 text-gray-900 dark:text-white truncate"><?=$p['nama_lomba']?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?=$p['nama_kategori']?></p>
                            </div>
                            <span class="flex-shrink-0 flex items-center gap-1 text-xs font-700 px-2.5 py-1 rounded-full bg-<?=$sc?>-100 dark:bg-<?=$sc?>-900/20 text-<?=$sc?>-600 dark:text-<?=$sc?>-400">
                                <iconify-icon icon="<?=$si?>"></iconify-icon>
                                <?=$statusLabel[$p['status']]?>
                            </span>
                        </div>
                        <div class="bg-gray-50 dark:bg-dark-border rounded-xl p-3 space-y-1.5">
                            <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                <iconify-icon icon="mdi:barcode" class="text-primary"></iconify-icon>
                                <span class="font-700 font-mono"><?=$p['kode_pendaftaran']?></span>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                <iconify-icon icon="mdi:calendar" class="text-primary"></iconify-icon>
                                <?=formatTanggal($p['tanggal_pelaksanaan'])?>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                <iconify-icon icon="mdi:map-marker" class="text-primary"></iconify-icon>
                                <?=$p['lokasi']?>
                            </div>
                        </div>
                        <?php if($p['status']=='menunggu'): ?>
                        <button onclick="batalDaftar(<?=$p['id']?>)" class="mt-3 w-full py-2 text-xs font-700 text-red-500 border border-red-200 dark:border-red-900 rounded-xl hover:bg-red-50 dark:hover:bg-red-900/20 transition-all flex items-center justify-center gap-1">
                            <iconify-icon icon="mdi:cancel"></iconify-icon> Batalkan Pendaftaran
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Tab Profil -->
        <div id="tab-profil" class="tab-content px-5">
            <div class="mt-3">
                <!-- Profile Card -->
                <div class="gradient-primary z-10 rounded-2xl p-5 mb-5 flex items-center gap-4">
                    <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center shadow-lg flex-shrink-0">
                        <iconify-icon icon="mdi:account" class="text-primary text-3xl"></iconify-icon>
                    </div>
                    <div>
                        <p class="text-white font-800 text-base"><?=$user['nama']?></p>
                        <p class="text-white/70 text-xs"><?=$user['email']?></p>
                        <p class="text-white/70 text-xs"><?=$user['no_hp']?></p>
                    </div>
                </div>

                <!-- Profile Info -->
                <div class="bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-2xl p-5 mb-4 space-y-4">
                    <h4 class="font-800 text-gray-900 dark:text-white text-sm">Informasi Akun</h4>
                    <?php $fields = [
                        ['icon'=>'mdi:account','label'=>'Nama Lengkap','value'=>$user['nama']],
                        ['icon'=>'mdi:email-outline','label'=>'Email','value'=>$user['email']],
                        ['icon'=>'mdi:phone','label'=>'Nomor HP','value'=>$user['no_hp']],
                        ['icon'=>'mdi:calendar','label'=>'Tanggal Lahir','value'=>$user['tanggal_lahir'] ? formatTanggal($user['tanggal_lahir']) : '-'],
                        ['icon'=>'mdi:gender-male-female','label'=>'Jenis Kelamin','value'=>$user['jenis_kelamin']=='L'?'Laki-laki':($user['jenis_kelamin']=='P'?'Perempuan':'-')],
                        ['icon'=>'mdi:map-marker-outline','label'=>'Alamat','value'=>$user['alamat'] ?: '-'],
                    ]; foreach($fields as $f): ?>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-primary-50 dark:bg-primary-900/20 rounded-xl flex items-center justify-center flex-shrink-0">
                            <iconify-icon icon="<?=$f['icon']?>" class="text-primary text-sm"></iconify-icon>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 dark:text-gray-500 font-500"><?=$f['label']?></p>
                            <p class="text-sm text-gray-800 dark:text-gray-200 font-600"><?=$f['value']?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Actions -->
                <div class="bg-white dark:bg-dark border border-gray-100 dark:border-dark-border rounded-2xl overflow-hidden mb-5">
                    <button onclick="$('#editProfilModal').addClass('show')" class="w-full flex items-center gap-3 p-4 hover:bg-gray-50 dark:hover:bg-dark-border transition-all border-b border-gray-100 dark:border-dark-border">
                        <iconify-icon icon="mdi:account-edit" class="text-primary text-xl"></iconify-icon>
                        <span class="text-sm font-700 text-gray-700 dark:text-gray-200 flex-1 text-left">Edit Profil</span>
                        <iconify-icon icon="mdi:chevron-right" class="text-gray-400"></iconify-icon>
                    </button>
                    <button onclick="$('#ubahPasswordModal').addClass('show')" class="w-full flex items-center gap-3 p-4 hover:bg-gray-50 dark:hover:bg-dark-border transition-all border-b border-gray-100 dark:border-dark-border">
                        <iconify-icon icon="mdi:lock-outline" class="text-primary text-xl"></iconify-icon>
                        <span class="text-sm font-700 text-gray-700 dark:text-gray-200 flex-1 text-left">Ubah Password</span>
                        <iconify-icon icon="mdi:chevron-right" class="text-gray-400"></iconify-icon>
                    </button>
                    <button onclick="doLogout()" class="w-full flex items-center gap-3 p-4 hover:bg-red-50 dark:hover:bg-red-900/10 transition-all">
                        <iconify-icon icon="mdi:logout" class="text-red-500 text-xl"></iconify-icon>
                        <span class="text-sm font-700 text-red-500 flex-1 text-left">Keluar</span>
                        <iconify-icon icon="mdi:chevron-right" class="text-gray-400"></iconify-icon>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-[430px] bg-white dark:bg-dark-card border-t border-gray-100 dark:border-dark-border px-2 pb-safe shadow-xl z-50">
        <div class="grid grid-cols-4 py-2">
            <?php $navs = [
                ['id'=>'tab-beranda','icon'=>'mdi:home','label'=>'Beranda'],
                ['id'=>'tab-lomba','icon'=>'mdi:trophy-outline','label'=>'Lomba'],
                ['id'=>'tab-pendaftaran','icon'=>'mdi:clipboard-list','label'=>'Daftar'],
                ['id'=>'tab-profil','icon'=>'mdi:account','label'=>'Profil'],
            ]; foreach($navs as $nav): ?>
            <button class="bottom-nav-item flex flex-col items-center py-2 gap-0.5 <?=$nav['id']=='tab-beranda'?'active':''?>" onclick="switchTab('<?=$nav['id']?>')">
                <iconify-icon icon="<?=$nav['icon']?>" class="text-gray-400 text-2xl transition-colors"></iconify-icon>
                <span class="text-xs text-gray-400 font-600 transition-colors"><?=$nav['label']?></span>
            </button>
            <?php endforeach; ?>
        </div>
    </nav>
</div>

<!-- Modal Daftar Lomba -->
<div id="modalLomba" class="modal items-end justify-center">
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" onclick="$('#modalLomba').removeClass('show')"></div>
    <div class="relative bg-white dark:bg-dark-card rounded-t-3xl w-full max-w-[430px] max-h-[90vh] overflow-y-auto z-10 pb-8">
        <div class="sticky top-0 bg-white dark:bg-dark-card px-5 py-4 border-b border-gray-100 dark:border-dark-border flex items-center justify-between">
            <h3 class="font-800 text-gray-900 dark:text-white">Daftar Lomba</h3>
            <button onclick="$('#modalLomba').removeClass('show')" class="w-8 h-8 bg-gray-100 dark:bg-dark-border rounded-xl flex items-center justify-center">
                <iconify-icon icon="mdi:close" class="text-gray-500"></iconify-icon>
            </button>
        </div>
        <div id="modalLombaContent" class="px-5 py-4">
            <div class="text-center py-10">
                <iconify-icon icon="mdi:loading" class="text-primary text-3xl animate-spin"></iconify-icon>
            </div>
        </div>
    </div>
</div>

<script>
// Theme
const html = document.documentElement;
if (localStorage.getItem('theme')==='dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme:dark)').matches)) html.classList.add('dark');
document.getElementById('themeToggle').addEventListener('click',()=>{
    html.classList.toggle('dark');
    localStorage.setItem('theme', html.classList.contains('dark')?'dark':'light');
});

function switchTab(id) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    document.querySelectorAll('.bottom-nav-item').forEach(btn => btn.classList.remove('active'));
    document.querySelector(`[onclick="switchTab('${id}')"]`)?.classList.add('active');
}

function formatDateJS(dateStr) {
    const bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    if (!dateStr || dateStr === '0000-00-00') return '-';
    const d = new Date(dateStr + 'T00:00:00');
    const tgl = d.getDate();
    const bln = d.getMonth() + 1;
    const thn = d.getFullYear();
    return tgl + ' ' + bulan[bln] + ' ' + thn;
}

function openLombaModal(lombaId) {
    $('#modalLomba').addClass('show');
    $('#modalLombaContent').html('<div class="text-center py-10"><iconify-icon icon="mdi:loading" class="text-primary text-3xl animate-spin"></iconify-icon></div>');
    $.get('ajax.php', { action: 'get_lomba', id: lombaId }, function(data) {
        console.log('Response:', data);
        if(!data.success) {
            $('#modalLombaContent').html('<div class="text-center py-6 text-red-600"><p>' + (data.message || 'Gagal memuat data lomba') + '</p></div>');
            return;
        }
        
        const l = data.lomba || data.data;
        if(!l) {
            $('#modalLombaContent').html('<div class="text-center py-6 text-red-600"><p>Data lomba tidak ditemukan</p></div>');
            return;
        }

        let html = '<div class="mb-4">';
        html += '<div class="h-2 rounded-full mb-4" style="background: linear-gradient(90deg, ' + l.warna + ', ' + l.warna + '80)"></div>';
        html += '<div class="flex items-center gap-3 mb-3">';
        html += '<div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background-color: ' + l.warna + '20">';
        html += '<iconify-icon icon="' + l.icon + '" style="color:' + l.warna + '" class="text-2xl"></iconify-icon>';
        html += '</div>';
        html += '<div>';
        html += '<p class="font-800 text-gray-900 dark:text-white text-base">' + l.nama_lomba + '</p>';
        html += '<span class="text-xs font-600 px-2 py-0.5 rounded-full text-white" style="background-color:' + l.warna + '">' + l.nama_kategori + '</span>';
        html += '</div></div>';
        html += '<p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed mb-4">' + (l.deskripsi || '') + '</p>';
        
        const biaya = l.biaya_pendaftaran > 0 ? 'Rp ' + parseInt(l.biaya_pendaftaran).toLocaleString('id-ID') : 'Gratis';
        html += '<div class="bg-gray-50 dark:bg-dark rounded-xl p-4 space-y-2.5 mb-4">';
        html += '<div class="flex items-center gap-2 text-sm"><iconify-icon icon="mdi:calendar" class="text-primary"></iconify-icon><span class="text-gray-700 dark:text-gray-300">' + formatDateJS(l.tanggal_pelaksanaan) + '</span></div>';
        html += '<div class="flex items-center gap-2 text-sm"><iconify-icon icon="mdi:map-marker" class="text-primary"></iconify-icon><span class="text-gray-700 dark:text-gray-300">' + (l.lokasi || '-') + '</span></div>';
        html += '<div class="flex items-center gap-2 text-sm"><iconify-icon icon="mdi:currency-usd" class="text-primary"></iconify-icon><span class="text-gray-700 dark:text-gray-300 font-700">' + biaya + '</span></div>';
        if((l.min_usia && l.min_usia > 0) || (l.max_usia && l.max_usia < 99)) {
            html += '<div class="flex items-center gap-2 text-sm"><iconify-icon icon="mdi:account" class="text-primary"></iconify-icon><span class="text-gray-700 dark:text-gray-300">Usia ' + (l.min_usia||0) + ' - ' + (l.max_usia||99) + ' tahun</span></div>';
        }
        html += '</div>';
        
        if(l.hadiah) {
            html += '<div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-xl p-4 mb-4">';
            html += '<p class="text-xs font-700 text-yellow-700 dark:text-yellow-400 mb-1"><iconify-icon icon="mdi:trophy"></iconify-icon> Hadiah</p>';
            html += '<p class="text-sm text-yellow-800 dark:text-yellow-300 whitespace-pre-line">' + l.hadiah + '</p>';
            html += '</div>';
        }
        
        if(l.syarat) {
            html += '<div class="mb-4">';
            html += '<p class="text-xs font-700 text-gray-700 dark:text-gray-200 mb-2"><iconify-icon icon="mdi:clipboard-list" class="text-primary"></iconify-icon> Persyaratan</p>';
            html += '<p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">' + l.syarat + '</p>';
            html += '</div>';
        }
        
        html += '</div>';
        html += '<div>';
        html += '<label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-1.5">Catatan (opsional)</label>';
        html += '<textarea id="catatanDaftar" rows="2" placeholder="Informasi tambahan..." class="input-field w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm outline-none font-500 resize-none text-gray-900 dark:text-white"></textarea>';
        html += '</div>';
        html += '<div id="daftarAlert" class="hidden mt-3 p-3 rounded-xl text-sm"></div>';
        html += '<button onclick="submitDaftar(' + lombaId + ')" id="btnDaftar" class="mt-4 w-full gradient-primary text-white font-800 py-4 rounded-2xl flex items-center justify-center gap-2 hover:opacity-90 transition-all shadow-lg shadow-primary/30">';
        html += '<iconify-icon icon="mdi:pencil-plus"></iconify-icon> Konfirmasi Pendaftaran</button>';
        
        $('#modalLombaContent').html(html);
    }).fail(function(err) {
        console.error('AJAX Error:', err);
        $('#modalLombaContent').html('<div class="text-center py-6 text-red-600"><p>Gagal terhubung ke server</p></div>');
    });
}

function submitDaftar(lombaId) {
    const btn = $('#btnDaftar');
    btn.prop('disabled', true).html('<iconify-icon icon="mdi:loading" class="animate-spin"></iconify-icon> Mendaftarkan...');
    $.ajax({
        url: 'ajax.php',
        method: 'POST',
        data: { action: 'daftar_lomba', lomba_id: lombaId, catatan: $('#catatanDaftar').val() },
        dataType: 'json',
        success: function(res) {
            if(res.success) {
                $('#daftarAlert').removeClass('hidden').addClass('bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400').html('<span class="font-700">Berhasil!</span> ' + res.message);
                btn.html('<iconify-icon icon="mdi:check-circle"></iconify-icon> Terdaftar!');
                setTimeout(() => { location.reload(); }, 1500);
            } else {
                $('#daftarAlert').removeClass('hidden').addClass('bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400').html(res.message);
                btn.prop('disabled', false).html('<iconify-icon icon="mdi:pencil-plus"></iconify-icon> Konfirmasi Pendaftaran');
            }
        }
    });
}

function batalDaftar(id) {
    if (!confirm('Yakin ingin membatalkan pendaftaran ini?')) return;
    $.post('ajax.php', { action: 'batal_daftar', id: id }, function(res) {
        if(res.success) location.reload();
        else alert(res.message);
    }, 'json');
}

function doLogout() {
    $.post('../auth/process.php', { action: 'logout' }, function(res) {
        window.location.href = '../index.php';
    });
}
</script>
</body>
</html>
