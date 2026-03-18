<?php
$pageTitle = 'Manajemen Pendaftaran';
require_once 'header.php';
$db = getDB();
$filter = $_GET['filter'] ?? 'semua';

$where = $filter !== 'semua' ? "WHERE p.status = '$filter'" : '';
$pendaftaran = $db->query("SELECT p.*, u.nama as nama_user, u.email, u.no_hp, l.nama as nama_lomba, l.tanggal_pelaksanaan, l.lokasi, k.nama as nama_kategori, k.warna, k.icon
    FROM pendaftaran p JOIN users u ON p.user_id=u.id JOIN lomba l ON p.lomba_id=l.id JOIN kategori_lomba k ON l.kategori_id=k.id
    $where ORDER BY p.created_at DESC")->fetchAll();

$statusColors = ['menunggu'=>'yellow','diterima'=>'green','ditolak'=>'red','dibatalkan'=>'gray'];
$statusLabel = ['menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','dibatalkan'=>'Dibatalkan'];
$counts = [];
foreach(['semua','menunggu','diterima','ditolak','dibatalkan'] as $s) {
    $w = $s === 'semua' ? '' : "WHERE status='$s'";
    $counts[$s] = $db->query("SELECT COUNT(*) FROM pendaftaran $w")->fetch(PDO::FETCH_NUM)[0];
}
?>

<!-- Filter Tabs -->
<div class="flex flex-wrap gap-2 mb-6">
    <?php foreach(['semua'=>'Semua','menunggu'=>'Menunggu','diterima'=>'Diterima','ditolak'=>'Ditolak','dibatalkan'=>'Dibatalkan'] as $val=>$label): ?>
    <a href="?filter=<?=$val?>" class="flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-700 transition-all <?=$filter===$val?'gradient-primary text-white shadow-lg shadow-primary/20':'bg-white dark:bg-dark-card border border-gray-200 dark:border-dark-border text-gray-600 dark:text-gray-400 hover:border-primary hover:text-primary'?>">
        <?=$label?> <span class="text-xs font-800 px-1.5 py-0.5 rounded-full <?=$filter===$val?'bg-white/20 text-white':'bg-gray-100 dark:bg-dark-border text-gray-500 dark:text-gray-400'?>"><?=$counts[$val]?></span>
    </a>
    <?php endforeach; ?>
</div>

<div class="bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
    <div class="overflow-x-auto">
        <table id="daftarTable" class="w-full text-sm">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Peserta</th>
                    <th>Lomba</th>
                    <th>Tanggal Lomba</th>
                    <th>Tanggal Daftar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($pendaftaran as $i => $p): $sc=$statusColors[$p['status']]; ?>
                <tr>
                    <td class="py-3 text-gray-500 font-500"><?=$i+1?></td>
                    <td class="py-3"><span class="text-xs font-700 font-mono text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-dark-border px-2 py-1 rounded-lg"><?=$p['kode_pendaftaran']?></span></td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 gradient-primary rounded-xl flex items-center justify-center flex-shrink-0">
                                <iconify-icon icon="mdi:account" class="text-white text-sm"></iconify-icon>
                            </div>
                            <div>
                                <p class="font-700 text-gray-800 dark:text-gray-200 text-xs"><?=htmlspecialchars($p['nama_user'])?></p>
                                <p class="text-gray-400 text-xs"><?=$p['email']?></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center" style="background-color:<?=$p['warna']?>20">
                                <iconify-icon icon="<?=$p['icon']?>" style="color:<?=$p['warna']?>" class="text-sm"></iconify-icon>
                            </div>
                            <span class="text-xs font-600 text-gray-700 dark:text-gray-300 max-w-[140px] truncate"><?=$p['nama_lomba']?></span>
                        </div>
                    </td>
                    <td class="py-3 text-xs text-gray-600 dark:text-gray-400"><?=formatTanggal($p['tanggal_pelaksanaan'])?></td>
                    <td class="py-3 text-xs text-gray-400"><?=date('d M Y', strtotime($p['created_at']))?></td>
                    <td class="py-3">
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full bg-<?=$sc?>-100 dark:bg-<?=$sc?>-900/20 text-<?=$sc?>-600 dark:text-<?=$sc?>-400"><?=$statusLabel[$p['status']]?></span>
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-1">
                            <button onclick="detailPendaftaran(<?=json_encode($p)?>)" class="w-8 h-8 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center hover:opacity-80 transition-all" title="Detail">
                                <iconify-icon icon="mdi:eye" class="text-sm"></iconify-icon>
                            </button>
                            <?php if($p['status']==='menunggu'): ?>
                            <button onclick="updateStatus(<?=$p['id']?>,'diterima')" class="w-8 h-8 bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400 rounded-xl flex items-center justify-center hover:opacity-80 transition-all" title="Terima">
                                <iconify-icon icon="mdi:check" class="text-sm"></iconify-icon>
                            </button>
                            <button onclick="showTolakModal(<?=$p['id']?>)" class="w-8 h-8 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl flex items-center justify-center hover:opacity-80 transition-all" title="Tolak">
                                <iconify-icon icon="mdi:close" class="text-sm"></iconify-icon>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail -->
<div id="detailModal" class="modal-admin items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="$('#detailModal').removeClass('show')"></div>
    <div class="relative bg-white dark:bg-dark-card rounded-3xl w-full max-w-md shadow-2xl z-10 overflow-hidden">
        <div class="gradient-primary px-6 py-5">
            <h3 class="font-800 text-white">Detail Pendaftaran</h3>
        </div>
        <div id="detailContent" class="p-6 space-y-3"></div>
        <div class="px-6 pb-6">
            <button onclick="$('#detailModal').removeClass('show')" class="w-full py-3 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-300 font-700 rounded-xl text-sm">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Tolak -->
<div id="tolakModal" class="modal-admin items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="$('#tolakModal').removeClass('show')"></div>
    <div class="relative bg-white dark:bg-dark-card rounded-3xl w-full max-w-sm shadow-2xl z-10 overflow-hidden">
        <div class="px-6 py-5 border-b border-gray-100 dark:border-dark-border">
            <h3 class="font-800 text-gray-900 dark:text-white">Tolak Pendaftaran</h3>
        </div>
        <div class="p-6">
            <input type="hidden" id="tolakId">
            <label class="block text-sm font-700 text-gray-700 dark:text-gray-200 mb-2">Alasan Penolakan</label>
            <textarea id="alasanTolak" rows="3" placeholder="Berikan alasan penolakan..." class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm outline-none font-500 resize-none text-gray-900 dark:text-white"></textarea>
        </div>
        <div class="px-6 pb-6 flex gap-3">
            <button onclick="$('#tolakModal').removeClass('show')" class="flex-1 py-3 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-300 font-700 rounded-xl text-sm">Batal</button>
            <button onclick="konfirmasiTolak()" class="flex-1 bg-red-500 text-white font-800 py-3 rounded-xl text-sm flex items-center justify-center gap-2 hover:opacity-90">
                <iconify-icon icon="mdi:close-circle"></iconify-icon> Tolak
            </button>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#daftarTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' },
        pageLength: 15,
        order: [[5,'desc']],
        columnDefs: [{ orderable: false, targets: [7] }]
    });
});

function detailPendaftaran(p) {
    const sc = {menunggu:'text-yellow-600',diterima:'text-green-600',ditolak:'text-red-600',dibatalkan:'text-gray-500'};
    const sl = {menunggu:'Menunggu',diterima:'Diterima',ditolak:'Ditolak',dibatalkan:'Dibatalkan'};
    $('#detailContent').html(`
        <div class="space-y-3">
            <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-dark rounded-xl">
                <span class="text-xs text-gray-400 font-700 uppercase">Kode</span>
                <span class="text-sm font-800 font-mono text-primary">${p.kode_pendaftaran}</span>
            </div>
            <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-dark rounded-xl">
                <span class="text-xs text-gray-400 font-700 uppercase">Status</span>
                <span class="text-sm font-800 ${sc[p.status]}">${sl[p.status]}</span>
            </div>
            <div class="p-3 bg-gray-50 dark:bg-dark rounded-xl">
                <p class="text-xs text-gray-400 font-700 uppercase mb-1">Peserta</p>
                <p class="text-sm font-700 text-gray-800 dark:text-gray-200">${p.nama_user}</p>
                <p class="text-xs text-gray-500">${p.email} | ${p.no_hp}</p>
            </div>
            <div class="p-3 bg-gray-50 dark:bg-dark rounded-xl">
                <p class="text-xs text-gray-400 font-700 uppercase mb-1">Perlombaan</p>
                <p class="text-sm font-700 text-gray-800 dark:text-gray-200">${p.nama_lomba}</p>
                <p class="text-xs text-gray-500">${p.lokasi}</p>
            </div>
            ${p.catatan ? `<div class="p-3 bg-gray-50 dark:bg-dark rounded-xl"><p class="text-xs text-gray-400 font-700 uppercase mb-1">Catatan</p><p class="text-sm text-gray-700 dark:text-gray-300">${p.catatan}</p></div>` : ''}
            ${p.alasan_penolakan ? `<div class="p-3 bg-red-50 dark:bg-red-900/20 rounded-xl"><p class="text-xs text-red-600 dark:text-red-400 font-700 uppercase mb-1">Alasan Penolakan</p><p class="text-sm text-red-700 dark:text-red-300">${p.alasan_penolakan}</p></div>` : ''}
        </div>
    `);
    $('#detailModal').addClass('show');
}

function updateStatus(id, status) {
    confirmAction(`Yakin ubah status menjadi "${status}"?`, () => {
        $.post('ajax.php', { action: 'update_status_pendaftaran', id, status }, function(res) {
            if(res.success) { showToast('Berhasil', res.message, 'success'); setTimeout(()=>location.reload(),1000); }
            else showToast('Gagal', res.message, 'error');
        }, 'json');
    });
}

function showTolakModal(id) {
    $('#tolakId').val(id);
    $('#alasanTolak').val('');
    $('#tolakModal').addClass('show');
}

function konfirmasiTolak() {
    const id = $('#tolakId').val();
    const alasan = $('#alasanTolak').val();
    $.post('ajax.php', { action: 'update_status_pendaftaran', id, status: 'ditolak', alasan }, function(res) {
        if(res.success) { $('#tolakModal').removeClass('show'); showToast('Berhasil', res.message, 'success'); setTimeout(()=>location.reload(),1000); }
        else showToast('Gagal', res.message, 'error');
    }, 'json');
}
</script>

<?php require_once 'footer.php'; ?>
