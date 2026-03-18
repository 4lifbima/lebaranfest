<?php
$pageTitle = 'Dashboard';
require_once 'header.php';
$db = getDB();

$stats = $db->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role='user') as total_user,
    (SELECT COUNT(*) FROM users WHERE role='user' AND status='aktif') as user_aktif,
    (SELECT COUNT(*) FROM lomba) as total_lomba,
    (SELECT COUNT(*) FROM lomba WHERE status='aktif') as lomba_aktif,
    (SELECT COUNT(*) FROM pendaftaran) as total_daftar,
    (SELECT COUNT(*) FROM pendaftaran WHERE status='menunggu') as daftar_menunggu,
    (SELECT COUNT(*) FROM pendaftaran WHERE status='diterima') as daftar_diterima,
    (SELECT COUNT(*) FROM kategori_lomba) as total_kategori")->fetch();

$lomba_populer = $db->query("SELECT l.nama as nama_lomba, k.nama as nama_kategori, k.warna, k.icon,
    COUNT(p.id) as jumlah_peserta, l.kuota
    FROM lomba l LEFT JOIN pendaftaran p ON l.id = p.lomba_id AND p.status != 'dibatalkan'
    JOIN kategori_lomba k ON l.kategori_id = k.id
    WHERE l.status='aktif'
    GROUP BY l.id ORDER BY jumlah_peserta DESC LIMIT 5")->fetchAll();

$recent_daftar = $db->query("SELECT p.*, u.nama as nama_user, u.email, l.nama as nama_lomba, k.warna, k.icon, p.kode_pendaftaran
    FROM pendaftaran p JOIN users u ON p.user_id=u.id JOIN lomba l ON p.lomba_id=l.id JOIN kategori_lomba k ON l.kategori_id=k.id
    ORDER BY p.created_at DESC LIMIT 8")->fetchAll();

$statusColors = ['menunggu'=>'yellow','diterima'=>'green','ditolak'=>'red','dibatalkan'=>'gray'];
$statusLabel = ['menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','dibatalkan'=>'Dibatalkan'];
?>

<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <?php
    $statCards = [
        ['label'=>'Total User','value'=>$stats['total_user'],'sub'=>$stats['user_aktif'].' aktif','icon'=>'mdi:account-group','color'=>'blue','bg'=>'from-blue-500 to-blue-600'],
        ['label'=>'Lomba Aktif','value'=>$stats['lomba_aktif'],'sub'=>'dari '.$stats['total_lomba'].' total','icon'=>'mdi:trophy','color'=>'yellow','bg'=>'from-yellow-500 to-orange-500'],
        ['label'=>'Total Daftar','value'=>$stats['total_daftar'],'sub'=>$stats['daftar_diterima'].' diterima','icon'=>'mdi:clipboard-check','color'=>'green','bg'=>'from-green-500 to-emerald-600'],
        ['label'=>'Menunggu','value'=>$stats['daftar_menunggu'],'sub'=>'perlu ditinjau','icon'=>'mdi:clock-outline','color'=>'purple','bg'=>'from-primary to-purple-600'],
    ];
    foreach($statCards as $c):
    ?>
    <div class="stat-card bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-5 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br <?=$c['bg']?> opacity-10 rounded-full -translate-y-8 translate-x-8"></div>
        <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br <?=$c['bg']?> rounded-2xl flex items-center justify-center shadow-lg">
                <iconify-icon icon="<?=$c['icon']?>" class="text-white text-2xl"></iconify-icon>
            </div>
        </div>
        <div class="text-3xl font-900 text-gray-900 dark:text-white mb-1"><?=$c['value']?></div>
        <div class="text-sm font-700 text-gray-700 dark:text-gray-200"><?=$c['label']?></div>
        <div class="text-xs text-gray-400 dark:text-gray-500 font-500 mt-0.5"><?=$c['sub']?></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <!-- Lomba Populer -->
    <div class="lg:col-span-2 bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-800 text-gray-900 dark:text-white">Lomba Terpopuler</h3>
            <a href="lomba.php" class="text-xs text-primary font-700 flex items-center gap-1 hover:underline">
                Lihat Semua <iconify-icon icon="mdi:arrow-right"></iconify-icon>
            </a>
        </div>
        <div class="space-y-4">
            <?php foreach($lomba_populer as $i => $l): $pct = $l['kuota'] ? min(100, ($l['jumlah_peserta']/$l['kuota'])*100) : 0; ?>
            <div class="flex items-center gap-4">
                <div class="w-8 h-8 bg-gray-100 dark:bg-dark-border rounded-xl flex items-center justify-center text-xs font-800 text-gray-500 flex-shrink-0"><?=$i+1?></div>
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color:<?=$l['warna']?>20">
                    <iconify-icon icon="<?=$l['icon']?>" style="color:<?=$l['warna']?>" class="text-lg"></iconify-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <p class="text-sm font-700 text-gray-800 dark:text-gray-100 truncate"><?=$l['nama_lomba']?></p>
                        <span class="text-xs font-700 text-gray-500 dark:text-gray-400 flex-shrink-0 ml-2"><?=$l['jumlah_peserta']?><?=$l['kuota']?'/'.$l['kuota']:''?></span>
                    </div>
                    <?php if($l['kuota']): ?>
                    <div class="h-1.5 bg-gray-100 dark:bg-dark-border rounded-full overflow-hidden">
                        <div class="h-full rounded-full" style="width:<?=$pct?>%; background-color:<?=$l['warna']?>"></div>
                    </div>
                    <?php else: ?>
                    <p class="text-xs text-gray-400"><?=$l['nama_kategori']?> - <?=$l['jumlah_peserta']?> peserta</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
        <h3 class="font-800 text-gray-900 dark:text-white mb-5">Aksi Cepat</h3>
        <div class="space-y-3">
            <?php $actions = [
                ['href'=>'lomba.php?action=add','icon'=>'mdi:plus-circle','label'=>'Tambah Lomba','color'=>'primary'],
                ['href'=>'kategori.php?action=add','icon'=>'mdi:shape-plus','label'=>'Tambah Kategori','color'=>'blue-500'],
                ['href'=>'pendaftaran.php?filter=menunggu','icon'=>'mdi:clipboard-check','label'=>'Tinjau Pendaftaran','color'=>'yellow-500','badge'=>$stats['daftar_menunggu']],
                ['href'=>'users.php','icon'=>'mdi:account-plus','label'=>'Kelola User','color'=>'green-500'],
                ['href'=>'pengumuman.php?action=add','icon'=>'mdi:bullhorn','label'=>'Buat Pengumuman','color'=>'purple-500'],
            ]; foreach($actions as $a): ?>
            <a href="<?=$a['href']?>" class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-dark-hover transition-all group">
                <div class="w-9 h-9 bg-primary-50 dark:bg-primary-900/20 rounded-xl flex items-center justify-center flex-shrink-0 group-hover:bg-primary group-hover:scale-110 transition-all">
                    <iconify-icon icon="<?=$a['icon']?>" class="text-primary group-hover:text-white text-lg transition-colors"></iconify-icon>
                </div>
                <span class="text-sm font-700 text-gray-700 dark:text-gray-200 flex-1"><?=$a['label']?></span>
                <?php if(isset($a['badge']) && $a['badge'] > 0): ?>
                <span class="text-xs font-800 px-2 py-0.5 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 rounded-full"><?=$a['badge']?></span>
                <?php else: ?>
                <iconify-icon icon="mdi:chevron-right" class="text-gray-400 group-hover:text-primary transition-colors"></iconify-icon>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Recent Pendaftaran -->
<div class="bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
    <div class="flex items-center justify-between mb-5">
        <h3 class="font-800 text-gray-900 dark:text-white">Pendaftaran Terbaru</h3>
        <a href="pendaftaran.php" class="text-xs text-primary font-700 flex items-center gap-1 hover:underline">
            Lihat Semua <iconify-icon icon="mdi:arrow-right"></iconify-icon>
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100 dark:border-dark-border">
                    <th class="pb-3 text-left text-xs font-700 text-gray-400 dark:text-gray-500 uppercase tracking-wider">Peserta</th>
                    <th class="pb-3 text-left text-xs font-700 text-gray-400 dark:text-gray-500 uppercase tracking-wider">Lomba</th>
                    <th class="pb-3 text-left text-xs font-700 text-gray-400 dark:text-gray-500 uppercase tracking-wider">Kode</th>
                    <th class="pb-3 text-left text-xs font-700 text-gray-400 dark:text-gray-500 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-dark-border">
                <?php foreach($recent_daftar as $p): $sc=$statusColors[$p['status']]; ?>
                <tr class="hover:bg-gray-50 dark:hover:bg-dark-hover transition-colors">
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 gradient-primary rounded-xl flex items-center justify-center flex-shrink-0">
                                <iconify-icon icon="mdi:account" class="text-white text-sm"></iconify-icon>
                            </div>
                            <div>
                                <p class="font-700 text-gray-800 dark:text-gray-200 text-xs"><?=$p['nama_user']?></p>
                                <p class="text-gray-400 dark:text-gray-500 text-xs"><?=$p['email']?></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-lg flex items-center justify-center" style="background-color:<?=$p['warna']?>20">
                                <iconify-icon icon="<?=$p['icon']?>" style="color:<?=$p['warna']?>" class="text-xs"></iconify-icon>
                            </div>
                            <span class="text-xs font-600 text-gray-700 dark:text-gray-300 truncate max-w-[140px]"><?=$p['nama_lomba']?></span>
                        </div>
                    </td>
                    <td class="py-3">
                        <span class="text-xs font-700 font-mono text-gray-600 dark:text-gray-400"><?=$p['kode_pendaftaran']?></span>
                    </td>
                    <td class="py-3">
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full bg-<?=$sc?>-100 dark:bg-<?=$sc?>-900/20 text-<?=$sc?>-600 dark:text-<?=$sc?>-400"><?=$statusLabel[$p['status']]?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
