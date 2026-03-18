<?php
$pageTitle = 'Manajemen Perlombaan';
require_once 'header.php';
$db = getDB();
$lomba = $db->query("SELECT l.*, k.nama as nama_kategori, k.warna, k.icon,
    (SELECT COUNT(*) FROM pendaftaran p WHERE p.lomba_id=l.id AND p.status!='dibatalkan') as jml_peserta
    FROM lomba l JOIN kategori_lomba k ON l.kategori_id=k.id ORDER BY l.created_at DESC")->fetchAll();
$kategori = $db->query("SELECT * FROM kategori_lomba ORDER BY nama")->fetchAll();
$statusColors = ['aktif'=>'green','nonaktif'=>'gray','selesai'=>'blue'];
$statusLabel = ['aktif'=>'Aktif','nonaktif'=>'Nonaktif','selesai'=>'Selesai'];
?>

<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-gray-500 dark:text-gray-400"><?=count($lomba)?> perlombaan</p>
    <button onclick="openAddLombaModal()" class="flex items-center gap-2 px-4 py-2.5 gradient-primary text-white text-sm font-700 rounded-xl hover:opacity-90 transition-all shadow-lg shadow-primary/20">
        <iconify-icon icon="mdi:plus-circle"></iconify-icon>
        Tambah Lomba
    </button>
</div>

<div class="bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
    <div class="overflow-x-auto">
        <table id="lombaTable" class="w-full text-sm">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Perlombaan</th>
                    <th>Kategori</th>
                    <th>Tanggal Lomba</th>
                    <th>Peserta</th>
                    <th>Biaya</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($lomba as $i => $l): $sc = $statusColors[$l['status']] ?? 'gray'; ?>
                <tr>
                    <td class="py-3 text-gray-500 font-500"><?=$i+1?></td>
                    <td class="py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background-color:<?=$l['warna']?>20">
                                <iconify-icon icon="<?=$l['icon']?>" style="color:<?=$l['warna']?>" class="text-xl"></iconify-icon>
                            </div>
                            <div>
                                <p class="font-700 text-gray-800 dark:text-gray-200 text-sm leading-tight"><?=htmlspecialchars($l['nama'])?></p>
                                <p class="text-xs text-gray-400 truncate max-w-[180px]"><?=$l['lokasi']?></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full text-white" style="background-color:<?=$l['warna']?>"><?=htmlspecialchars($l['nama_kategori'])?></span>
                    </td>
                    <td class="py-3 text-xs text-gray-600 dark:text-gray-400 font-500"><?=formatTanggal($l['tanggal_pelaksanaan'])?></td>
                    <td class="py-3">
                        <span class="text-xs font-700 text-gray-700 dark:text-gray-300">
                            <?=$l['jml_peserta']?><?=$l['kuota']?'/'.$l['kuota']:''?>
                        </span>
                        <?php if($l['kuota']): $pct=min(100,($l['jml_peserta']/$l['kuota'])*100); ?>
                        <div class="w-16 h-1 bg-gray-200 dark:bg-dark-border rounded-full mt-1"><div class="h-full rounded-full" style="width:<?=$pct?>%;background-color:<?=$l['warna']?>"></div></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-3">
                        <?php if($l['biaya_pendaftaran']==0): ?>
                        <span class="text-xs font-700 text-green-600 dark:text-green-400">Gratis</span>
                        <?php else: ?>
                        <span class="text-xs font-700 text-gray-700 dark:text-gray-300"><?=formatRupiah($l['biaya_pendaftaran'])?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3">
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full bg-<?=$sc?>-100 dark:bg-<?=$sc?>-900/20 text-<?=$sc?>-600 dark:text-<?=$sc?>-400"><?=$statusLabel[$l['status']] ?? ucfirst($l['status'])?></span>
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-1">
                            <button onclick="editLomba(<?=json_encode($l)?>)" class="w-8 h-8 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center hover:opacity-80 transition-all">
                                <iconify-icon icon="mdi:pencil" class="text-sm"></iconify-icon>
                            </button>
                            <button onclick="deleteLomba(<?=$l['id']?>)" class="w-8 h-8 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl flex items-center justify-center hover:opacity-80 transition-all">
                                <iconify-icon icon="mdi:delete" class="text-sm"></iconify-icon>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add/Edit Lomba -->
<div id="lombaModal" class="modal-admin items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="$('#lombaModal').removeClass('show')"></div>
    <div class="relative bg-white dark:bg-dark-card rounded-3xl w-full max-w-2xl shadow-2xl z-10 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="gradient-primary px-6 py-5 flex-shrink-0">
            <h3 class="text-lg font-800 text-white" id="lombaModalTitle">Tambah Perlombaan</h3>
        </div>
        <div class="flex-1 overflow-y-auto p-6">
            <div id="lombaAlert" class="hidden p-3 rounded-xl text-sm font-500 mb-4"></div>
            <form id="lombaForm">
                <input type="hidden" id="lombaId" name="lomba_id">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Nama Lomba</label>
                        <input type="text" name="nama" id="lombaNama" required placeholder="Nama perlombaan" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Kategori</label>
                        <select name="kategori_id" id="lombaKat" required class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                            <option value="">Pilih Kategori</option>
                            <?php foreach($kategori as $k): ?>
                            <option value="<?=$k['id']?>"><?=$k['nama']?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Status</label>
                        <select name="status" id="lombaStatus" class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Deskripsi</label>
                        <textarea name="deskripsi" id="lombaDesc" rows="3" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500 resize-none"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Tanggal Pendaftaran Mulai</label>
                        <input type="date" name="tanggal_mulai" id="lombaMulai" required class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Tanggal Pendaftaran Tutup</label>
                        <input type="date" name="tanggal_selesai" id="lombaSelesai" required class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Tanggal Pelaksanaan</label>
                        <input type="date" name="tanggal_pelaksanaan" id="lombaTgl" required class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Lokasi</label>
                        <input type="text" name="lokasi" id="lombaLokasi" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Batas Usia Min</label>
                        <input type="number" name="min_usia" id="lombaAminA" min="0" max="99" placeholder="Kosong = bebas" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Batas Usia Maks</label>
                        <input type="number" name="max_usia" id="lombaAmaxA" min="0" max="99" placeholder="Kosong = bebas" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Maks Peserta</label>
                        <input type="number" name="kuota" id="lombaMax" min="1" placeholder="Kosong = tidak terbatas" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Biaya Pendaftaran (Rp)</label>
                        <input type="number" name="biaya_pendaftaran" id="lombaBiaya" min="0" value="0" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Persyaratan</label>
                        <textarea name="syarat" id="lombaSyarat" rows="3" placeholder="Tuliskan syarat (satu per baris)" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500 resize-none"></textarea>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Hadiah</label>
                        <textarea name="hadiah" id="lombaHadiah" rows="3" placeholder="Tuliskan hadiah yang tersedia" class="input-admin w-full px-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500 resize-none"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="px-6 pb-6 flex gap-3 flex-shrink-0 border-t border-gray-100 dark:border-dark-border pt-4">
            <button onclick="$('#lombaModal').removeClass('show')" class="flex-1 py-3 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-300 font-700 rounded-xl text-sm">Batal</button>
            <button onclick="saveLomba()" class="flex-1 gradient-primary text-white font-800 py-3 rounded-xl text-sm flex items-center justify-center gap-2 hover:opacity-90">
                <iconify-icon icon="mdi:content-save"></iconify-icon> Simpan
            </button>
        </div>
    </div>
</div>

<script>
$(document).ready(function(){
    $('#lombaTable').DataTable({ language:{url:'//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'}, pageLength:10, order:[[0,'desc']], columnDefs:[{orderable:false,targets:[7]}] });
});

function openAddLombaModal() {
    $('#lombaModalTitle').text('Tambah Perlombaan');
    $('#lombaForm')[0].reset();
    $('#lombaId').val('');
    $('#lombaAlert').addClass('hidden');
    $('#lombaModal').addClass('show');
}

function editLomba(l) {
    $('#lombaModalTitle').text('Edit Perlombaan');
    $('#lombaId').val(l.id);
    $('#lombaNama').val(l.nama);
    $('#lombaKat').val(l.kategori_id);
    $('#lombaStatus').val(l.status);
    $('#lombaDesc').val(l.deskripsi);
    $('#lombaMulai').val(l.tanggal_mulai);
    $('#lombaSelesai').val(l.tanggal_selesai);
    $('#lombaTgl').val(l.tanggal_pelaksanaan);
    $('#lombaLokasi').val(l.lokasi);
    $('#lombaAminA').val(l.min_usia||'');
    $('#lombaAmaxA').val(l.max_usia||'');
    $('#lombaMax').val(l.kuota||'');
    $('#lombaBiaya').val(l.biaya_pendaftaran||0);
    $('#lombaSyarat').val(l.syarat||'');
    $('#lombaHadiah').val(l.hadiah||'');
    $('#lombaAlert').addClass('hidden');
    $('#lombaModal').addClass('show');
}

function saveLomba() {
    const data = { action: 'save_lomba', lomba_id:$('#lombaId').val(), nama:$('#lombaNama').val(), kategori_id:$('#lombaKat').val(), status:$('#lombaStatus').val(), deskripsi:$('#lombaDesc').val(), tanggal_mulai:$('#lombaMulai').val(), tanggal_selesai:$('#lombaSelesai').val(), tanggal_pelaksanaan:$('#lombaTgl').val(), lokasi:$('#lombaLokasi').val(), min_usia:$('#lombaAminA').val(), max_usia:$('#lombaAmaxA').val(), kuota:$('#lombaMax').val(), biaya_pendaftaran:$('#lombaBiaya').val(), syarat:$('#lombaSyarat').val(), hadiah:$('#lombaHadiah').val() };
    $.post('ajax.php', data, function(res) {
        if(res.success) { $('#lombaModal').removeClass('show'); showToast('Berhasil', res.message,'success'); setTimeout(()=>location.reload(),1200); }
        else { $('#lombaAlert').removeClass('hidden').addClass('bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400').text(res.message); }
    }, 'json');
}

function deleteLomba(id) {
    confirmAction('Yakin hapus lomba ini? Semua pendaftaran akan ikut terhapus.', () => {
        $.post('ajax.php',{action:'delete_lomba',id}, function(res){ if(res.success){showToast('Berhasil',res.message,'success');setTimeout(()=>location.reload(),1000);}else showToast('Gagal',res.message,'error'); },'json');
    });
}
</script>

<?php require_once 'footer.php'; ?>
