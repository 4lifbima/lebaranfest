<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
requireAdmin();

$db = getDB();
$pageTitle = 'Pengumuman';
$activePage = 'pengumuman';

$pengumumans = $db->query("
    SELECT p.*, u.nama as nama_author
    FROM pengumuman p
    LEFT JOIN users u ON p.author_id = u.id
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

include 'header.php';
?>

<div class="p-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Pengumuman</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kelola pengumuman untuk peserta LebaranFest</p>
        </div>
        <button onclick="openModal()" class="flex items-center gap-2 px-4 py-2.5 bg-primary hover:bg-primary/90 text-white rounded-xl font-semibold text-sm transition-all shadow-lg shadow-primary/30">
            <iconify-icon icon="mdi:plus" width="18"></iconify-icon>
            Buat Pengumuman
        </button>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-3 gap-4 mb-6">
        <?php
        $aktif = count(array_filter($pengumumans, fn($p) => $p['status'] === 'aktif'));
        $penting = count(array_filter($pengumumans, fn($p) => $p['tipe'] === 'penting'));
        ?>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= count($pengumumans) ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Aktif</p>
            <p class="text-2xl font-bold text-green-600"><?= $aktif ?></p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-100 dark:border-gray-700 shadow-sm">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Penting</p>
            <p class="text-2xl font-bold text-red-500"><?= $penting ?></p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex gap-2 mb-5 overflow-x-auto pb-1">
        <button class="filter-btn active px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap" data-filter="all">Semua</button>
        <button class="filter-btn px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap" data-filter="info">Info</button>
        <button class="filter-btn px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap" data-filter="penting">Penting</button>
        <button class="filter-btn px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap" data-filter="peringatan">Peringatan</button>
    </div>

    <!-- Pengumuman List -->
    <div class="space-y-3" id="pengumumanList">
        <?php foreach ($pengumumans as $p):
            $tipeConfig = match($p['tipe']) {
                'penting' => ['bg' => 'bg-red-50 dark:bg-red-900/10 border-red-200 dark:border-red-800', 'badge' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400', 'icon' => 'mdi:alert-circle', 'iconColor' => 'text-red-500'],
                'peringatan' => ['bg' => 'bg-amber-50 dark:bg-amber-900/10 border-amber-200 dark:border-amber-800', 'badge' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400', 'icon' => 'mdi:alert', 'iconColor' => 'text-amber-500'],
                default => ['bg' => 'bg-blue-50 dark:bg-blue-900/10 border-blue-200 dark:border-blue-800', 'badge' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400', 'icon' => 'mdi:information', 'iconColor' => 'text-blue-500'],
            };
        ?>
        <div class="rounded-2xl border p-4 <?= $tipeConfig['bg'] ?> transition-opacity <?= $p['status'] === 'nonaktif' ? 'opacity-60' : '' ?>" 
             data-tipe="<?= $p['tipe'] ?>" data-id="<?= $p['id'] ?>">
            <div class="flex items-start gap-3">
                <div class="mt-0.5">
                    <iconify-icon icon="<?= $tipeConfig['icon'] ?>" width="22" class="<?= $tipeConfig['iconColor'] ?>"></iconify-icon>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?= $tipeConfig['badge'] ?> capitalize"><?= ucfirst($p['tipe']) ?></span>
                                <?php if ($p['status'] === 'nonaktif'): ?>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">Nonaktif</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($p['judul']) ?></h3>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button onclick="editPengumuman(<?= $p['id'] ?>)" class="p-1.5 rounded-lg hover:bg-white/50 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400" title="Edit">
                                <iconify-icon icon="mdi:pencil" width="16"></iconify-icon>
                            </button>
                            <button onclick="togglePengumuman(<?= $p['id'] ?>)" class="p-1.5 rounded-lg hover:bg-white/50 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400" title="Toggle Status">
                                <iconify-icon icon="<?= $p['status'] === 'aktif' ? 'mdi:eye-off' : 'mdi:eye' ?>" width="16"></iconify-icon>
                            </button>
                            <button onclick="deletePengumuman(<?= $p['id'] ?>, '<?= htmlspecialchars($p['judul']) ?>')" class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 text-red-500" title="Hapus">
                                <iconify-icon icon="mdi:trash-can" width="16"></iconify-icon>
                            </button>
                        </div>
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300 mt-1 leading-relaxed"><?= nl2br(htmlspecialchars($p['konten'])) ?></p>
                    <div class="flex items-center gap-3 mt-2 text-xs text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1">
                            <iconify-icon icon="mdi:account" width="12"></iconify-icon>
                            <?= htmlspecialchars($p['nama_author'] ?? 'Admin') ?>
                        </span>
                        <span class="flex items-center gap-1">
                            <iconify-icon icon="mdi:clock-outline" width="12"></iconify-icon>
                            <?= formatTanggal($p['created_at']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($pengumumans)): ?>
        <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700">
            <iconify-icon icon="mdi:bullhorn-outline" width="64" class="text-gray-300 dark:text-gray-600" style="display:block;margin:0 auto 16px"></iconify-icon>
            <p class="text-gray-500 dark:text-gray-400 font-medium">Belum ada pengumuman</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Klik "Buat Pengumuman" untuk memulai</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah/Edit Pengumuman -->
<div id="modalPengumuman" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-primary to-violet-600 p-5 sticky top-0 z-10">
                <div class="flex items-center justify-between">
                    <h3 class="text-white font-bold text-lg" id="modalTitle">Buat Pengumuman</h3>
                    <button onclick="closeModal()" class="text-white/70 hover:text-white">
                        <iconify-icon icon="mdi:close" width="22"></iconify-icon>
                    </button>
                </div>
            </div>
            <!-- Modal Body -->
            <div class="p-6">
                <input type="hidden" id="pengumumanId">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Judul <span class="text-red-500">*</span></label>
                        <input type="text" id="pengumumanJudul" placeholder="Judul pengumuman..."
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tipe</label>
                            <select id="pengumumanTipe" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="info">Info</option>
                                <option value="penting">Penting</option>
                                <option value="peringatan">Peringatan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Status</label>
                            <select id="pengumumanStatus" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Konten <span class="text-red-500">*</span></label>
                        <textarea id="pengumumanKonten" rows="5" placeholder="Isi pengumuman..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary resize-none"></textarea>
                    </div>
                </div>
            </div>
            <!-- Modal Footer -->
            <div class="px-6 pb-6 flex gap-3 sticky bottom-0 bg-white dark:bg-gray-800">
                <button onclick="closeModal()" class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Batal
                </button>
                <button onclick="savePengumuman()" id="btnSave" class="flex-1 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary/90 text-white font-semibold transition-all shadow-lg shadow-primary/30">
                    Publikasikan
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.filter-btn {
    background: transparent;
    color: #6b7280;
    border: 1.5px solid #e5e7eb;
}
.dark .filter-btn {
    color: #9ca3af;
    border-color: #374151;
}
.filter-btn.active, .filter-btn:hover {
    background: #6419fa;
    color: white;
    border-color: #6419fa;
}
</style>

<script>
// Filter tabs
$('.filter-btn').on('click', function() {
    $('.filter-btn').removeClass('active');
    $(this).addClass('active');
    const filter = $(this).data('filter');
    
    $('#pengumumanList > div[data-id]').each(function() {
        if (filter === 'all' || $(this).data('tipe') === filter) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
});

function openModal(reset = true) {
    if (reset) {
        $('#modalTitle').text('Buat Pengumuman');
        $('#pengumumanId').val('');
        $('#pengumumanJudul').val('');
        $('#pengumumanKonten').val('');
        $('#pengumumanTipe').val('info');
        $('#pengumumanStatus').val('aktif');
        $('#btnSave').text('Publikasikan');
    }
    $('#modalPengumuman').removeClass('hidden');
}

function closeModal() {
    $('#modalPengumuman').addClass('hidden');
}

function editPengumuman(id) {
    $.get('ajax.php', { action: 'get_pengumuman', id: id }, function(res) {
        if (res.success) {
            const d = res.data;
            $('#modalTitle').text('Edit Pengumuman');
            $('#pengumumanId').val(d.id);
            $('#pengumumanJudul').val(d.judul);
            $('#pengumumanKonten').val(d.konten);
            $('#pengumumanTipe').val(d.tipe);
            $('#pengumumanStatus').val(d.status);
            $('#btnSave').text('Perbarui');
            openModal(false);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function savePengumuman() {
    const data = {
        action: 'save_pengumuman',
        id: $('#pengumumanId').val(),
        judul: $('#pengumumanJudul').val().trim(),
        konten: $('#pengumumanKonten').val().trim(),
        tipe: $('#pengumumanTipe').val(),
        status: $('#pengumumanStatus').val()
    };

    if (!data.judul || !data.konten) {
        showToast('Judul dan konten wajib diisi', 'error');
        return;
    }

    $('#btnSave').prop('disabled', true).text('Menyimpan...');
    $.post('ajax.php', data, function(res) {
        $('#btnSave').prop('disabled', false).text($('#pengumumanId').val() ? 'Perbarui' : 'Publikasikan');
        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function togglePengumuman(id) {
    $.post('ajax.php', { action: 'toggle_pengumuman', id: id }, function(res) {
        if (res.success) {
            showToast('Status pengumuman diperbarui', 'success');
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(res.message, 'error');
        }
    });
}

function deletePengumuman(id, judul) {
    confirmAction(`Hapus pengumuman "${judul}"?`, function() {
        $.post('ajax.php', { action: 'delete_pengumuman', id: id }, function(res) {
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
