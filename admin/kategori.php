<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
requireAdmin();

$db = getDB();
$pageTitle = 'Kategori Lomba';
$activePage = 'kategori';

// Fetch all kategori with lomba count
$kategoris = $db->query("
    SELECT k.*, COUNT(l.id) as jumlah_lomba
    FROM kategori_lomba k
    LEFT JOIN lomba l ON k.id = l.kategori_id
    GROUP BY k.id
    ORDER BY k.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<div class="p-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Kategori Lomba</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kelola kategori perlombaan LebaranFest</p>
        </div>
        <button onclick="openModal()" class="flex items-center gap-2 px-4 py-2.5 bg-primary hover:bg-primary/90 text-white rounded-xl font-semibold text-sm transition-all shadow-lg shadow-primary/30">
            <iconify-icon icon="mdi:plus" width="18"></iconify-icon>
            Tambah Kategori
        </button>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Kategori</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= count($kategoris) ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Lomba</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= array_sum(array_column($kategoris, 'jumlah_lomba')) ?></p>
        </div>
    </div>

    <!-- Kategori Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4" id="kategorisGrid">
        <?php foreach ($kategoris as $k): ?>
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden hover:shadow-md transition-shadow group" data-id="<?= $k['id'] ?>">
            <!-- Card Top -->
            <div class="h-2 bg-gradient-to-r from-primary to-violet-500"></div>
            <div class="p-5">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-12 h-12 rounded-xl bg-primary/10 dark:bg-primary/20 flex items-center justify-center">
                        <iconify-icon icon="<?= htmlspecialchars($k['icon'] ?? 'mdi:trophy') ?>" width="24" class="text-primary" style="color:#6419fa"></iconify-icon>
                    </div>
                    <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick="editKategori(<?= $k['id'] ?>)" class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400" title="Edit">
                            <iconify-icon icon="mdi:pencil" width="16"></iconify-icon>
                        </button>
                        <button onclick="deleteKategori(<?= $k['id'] ?>, '<?= htmlspecialchars($k['nama']) ?>')" class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 text-red-500" title="Hapus">
                            <iconify-icon icon="mdi:trash-can" width="16"></iconify-icon>
                        </button>
                    </div>
                </div>
                <h3 class="font-bold text-gray-900 dark:text-white mb-1"><?= htmlspecialchars($k['nama']) ?></h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 mb-3"><?= htmlspecialchars($k['deskripsi'] ?: 'Tidak ada deskripsi') ?></p>
                <div class="flex items-center gap-1 text-xs text-primary font-semibold">
                    <iconify-icon icon="mdi:trophy-outline" width="14"></iconify-icon>
                    <?= $k['jumlah_lomba'] ?> Lomba
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($kategoris)): ?>
        <div class="col-span-full text-center py-16">
            <iconify-icon icon="mdi:folder-open-outline" width="64" class="text-gray-300 dark:text-gray-600 mb-4" style="display:block;margin:0 auto 16px"></iconify-icon>
            <p class="text-gray-500 dark:text-gray-400 font-medium">Belum ada kategori lomba</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Klik "Tambah Kategori" untuk memulai</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Kategori -->
<div id="modalKategori" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-primary to-violet-600 p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-white font-bold text-lg" id="modalTitle">Tambah Kategori</h3>
                    <button onclick="closeModal()" class="text-white/70 hover:text-white">
                        <iconify-icon icon="mdi:close" width="22"></iconify-icon>
                    </button>
                </div>
            </div>
            <!-- Modal Body -->
            <div class="p-6">
                <input type="hidden" id="kategoriId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Kategori <span class="text-red-500">*</span></label>
                        <input type="text" id="kategoriNama" placeholder="Contoh: Olahraga Tradisional"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Icon (Iconify)</label>
                        <div class="flex gap-2">
                            <input type="text" id="kategoriIcon" placeholder="Contoh: mdi:trophy" value="mdi:trophy"
                                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary">
                            <div class="w-12 h-12 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 flex items-center justify-center" id="iconPreview">
                                <iconify-icon icon="mdi:trophy" width="22" style="color:#6419fa" id="iconPreviewEl"></iconify-icon>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Cari icon di <a href="https://icon-sets.iconify.design/" target="_blank" class="text-primary underline">iconify.design</a></p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                        <textarea id="kategoriDeskripsi" rows="3" placeholder="Deskripsi singkat kategori..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary resize-none"></textarea>
                    </div>
                </div>
            </div>
            <!-- Modal Footer -->
            <div class="px-6 pb-6 flex gap-3">
                <button onclick="closeModal()" class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Batal
                </button>
                <button onclick="saveKategori()" id="btnSave" class="flex-1 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary/90 text-white font-semibold transition-all shadow-lg shadow-primary/30">
                    Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openModal(reset = true) {
    if (reset) {
        $('#modalTitle').text('Tambah Kategori');
        $('#kategoriId').val('');
        $('#kategoriNama').val('');
        $('#kategoriIcon').val('mdi:trophy');
        $('#kategoriDeskripsi').val('');
        updateIconPreview('mdi:trophy');
    }
    $('#modalKategori').removeClass('hidden');
}

function closeModal() {
    $('#modalKategori').addClass('hidden');
}

function updateIconPreview(icon) {
    $('#iconPreviewEl').attr('icon', icon);
}

$('#kategoriIcon').on('input', function() {
    updateIconPreview($(this).val());
});

function editKategori(id) {
    $.get('ajax.php', { action: 'get_kategori', id: id }, function(res) {
        if (res.success) {
            const d = res.data;
            $('#modalTitle').text('Edit Kategori');
            $('#kategoriId').val(d.id);
            $('#kategoriNama').val(d.nama);
            $('#kategoriIcon').val(d.icon || 'mdi:trophy');
            $('#kategoriDeskripsi').val(d.deskripsi || '');
            updateIconPreview(d.icon || 'mdi:trophy');
            openModal(false);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function saveKategori() {
    const data = {
        action: 'save_kategori',
        id: $('#kategoriId').val(),
        nama: $('#kategoriNama').val().trim(),
        icon: $('#kategoriIcon').val().trim() || 'mdi:trophy',
        deskripsi: $('#kategoriDeskripsi').val().trim()
    };

    if (!data.nama) {
        showToast('Nama kategori wajib diisi', 'error');
        return;
    }

    $('#btnSave').prop('disabled', true).text('Menyimpan...');
    $.post('ajax.php', data, function(res) {
        $('#btnSave').prop('disabled', false).text('Simpan');
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function deleteKategori(id, nama) {
    confirmAction(`Hapus kategori "${nama}"? Pastikan tidak ada lomba terkait.`, function() {
        $.post('ajax.php', { action: 'delete_kategori', id: id }, function(res) {
            if (res.success) {
                showToast(res.message, 'success');
                $(`[data-id="${id}"]`).fadeOut(300, function() { $(this).remove(); });
            } else {
                showToast(res.message, 'error');
            }
        });
    });
}
</script>

<?php include 'footer.php'; ?>
