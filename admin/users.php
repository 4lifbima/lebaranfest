<?php
$pageTitle = 'Manajemen User';
require_once 'header.php';
$db = getDB();
$users = $db->query("SELECT u.*, (SELECT COUNT(*) FROM pendaftaran p WHERE p.user_id=u.id) as total_daftar FROM users u WHERE u.role='user' ORDER BY u.created_at DESC")->fetchAll();
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-sm text-gray-500 dark:text-gray-400"><?=count($users)?> user terdaftar</p>
    </div>
    <button onclick="openAddUserModal()" class="flex items-center gap-2 px-4 py-2.5 gradient-primary text-white text-sm font-700 rounded-xl hover:opacity-90 transition-all shadow-lg shadow-primary/20">
        <iconify-icon icon="mdi:account-plus"></iconify-icon>
        Tambah User
    </button>
</div>

<div class="bg-white dark:bg-dark-card rounded-2xl border border-gray-100 dark:border-dark-border p-6">
    <div class="overflow-x-auto">
        <table id="usersTable" class="w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left">No</th>
                    <th class="text-left">Nama & Email</th>
                    <th class="text-left">No HP</th>
                    <th class="text-left">Jenis Kelamin</th>
                    <th class="text-left">Total Daftar</th>
                    <th class="text-left">Status</th>
                    <th class="text-left">Bergabung</th>
                    <th class="text-left">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $i => $u): ?>
                <tr>
                    <td class="py-3 text-gray-500 dark:text-gray-500 font-500"><?=$i+1?></td>
                    <td class="py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 gradient-primary rounded-xl flex items-center justify-center flex-shrink-0">
                                <iconify-icon icon="mdi:account" class="text-white text-base"></iconify-icon>
                            </div>
                            <div>
                                <p class="font-700 text-gray-800 dark:text-gray-200"><?=htmlspecialchars($u['nama'])?></p>
                                <p class="text-xs text-gray-400 dark:text-gray-500"><?=htmlspecialchars($u['email'])?></p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 text-gray-600 dark:text-gray-400 font-500"><?=$u['no_hp']?></td>
                    <td class="py-3">
                        <?php if($u['jenis_kelamin']=='L'): ?>
                        <span class="flex items-center gap-1 text-xs font-700 text-blue-600 dark:text-blue-400"><iconify-icon icon="mdi:gender-male"></iconify-icon>Laki-laki</span>
                        <?php elseif($u['jenis_kelamin']=='P'): ?>
                        <span class="flex items-center gap-1 text-xs font-700 text-pink-500"><iconify-icon icon="mdi:gender-female"></iconify-icon>Perempuan</span>
                        <?php else: ?>
                        <span class="text-xs text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3">
                        <span class="inline-flex items-center gap-1 text-xs font-700 px-2.5 py-1 bg-primary-50 dark:bg-primary-900/20 text-primary rounded-full">
                            <iconify-icon icon="mdi:clipboard-list"></iconify-icon> <?=$u['total_daftar']?> lomba
                        </span>
                    </td>
                    <td class="py-3">
                        <span class="text-xs font-700 px-2.5 py-1 rounded-full <?=$u['status']=='aktif'?'bg-green-100 dark:bg-green-900/20 text-green-600 dark:text-green-400':'bg-red-100 dark:bg-red-900/20 text-red-600 dark:text-red-400'?>">
                            <?=ucfirst($u['status'])?>
                        </span>
                    </td>
                    <td class="py-3 text-xs text-gray-400 dark:text-gray-500 font-500"><?=date('d M Y', strtotime($u['created_at']))?></td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <button onclick="editUser(<?=json_encode($u)?>)" class="w-8 h-8 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center hover:bg-blue-100 dark:hover:bg-blue-900/40 transition-all" title="Edit">
                                <iconify-icon icon="mdi:pencil" class="text-sm"></iconify-icon>
                            </button>
                            <button onclick="toggleStatus(<?=$u['id']?>, '<?=$u['status']?>')" class="w-8 h-8 <?=$u['status']=='aktif'?'bg-yellow-50 dark:bg-yellow-900/20 text-yellow-600 dark:text-yellow-400':'bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400'?> rounded-xl flex items-center justify-center hover:opacity-80 transition-all" title="Toggle Status">
                                <iconify-icon icon="<?=$u['status']=='aktif'?'mdi:account-off':'mdi:account-check'?>" class="text-sm"></iconify-icon>
                            </button>
                            <button onclick="deleteUser(<?=$u['id']?>)" class="w-8 h-8 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl flex items-center justify-center hover:bg-red-100 dark:hover:bg-red-900/40 transition-all" title="Hapus">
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

<!-- Modal Add/Edit User -->
<div id="userModal" class="modal-admin items-center justify-center p-4">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" onclick="$('#userModal').removeClass('show')"></div>
    <div class="relative bg-white dark:bg-dark-card rounded-3xl w-full max-w-lg shadow-2xl z-10 overflow-hidden">
        <div class="gradient-primary px-6 py-5">
            <h3 class="text-lg font-800 text-white" id="userModalTitle">Tambah User</h3>
            <p class="text-white/70 text-xs mt-0.5">Isi data pengguna dengan lengkap</p>
        </div>
        <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
            <div id="userAlert" class="hidden p-3 rounded-xl text-sm font-500"></div>
            <form id="userForm">
                <input type="hidden" id="userId" name="user_id" value="">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Nama Lengkap</label>
                        <div class="relative">
                            <iconify-icon icon="mdi:account-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></iconify-icon>
                            <input type="text" name="nama" id="userNama" required class="input-admin w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Email</label>
                        <div class="relative">
                            <iconify-icon icon="mdi:email-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></iconify-icon>
                            <input type="email" name="email" id="userEmail" required class="input-admin w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">No HP</label>
                        <div class="relative">
                            <iconify-icon icon="mdi:phone" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></iconify-icon>
                            <input type="tel" name="no_hp" id="userHp" required class="input-admin w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="userTgl" class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                    </div>
                    <div>
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="userJk" class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                            <option value="">Pilih</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Status</label>
                        <select name="status" id="userStatus" class="input-admin w-full px-3 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Non-aktif</option>
                        </select>
                    </div>
                    <div class="col-span-2" id="passwordField">
                        <label class="block text-xs font-700 text-gray-600 dark:text-gray-300 mb-1.5">Password</label>
                        <div class="relative">
                            <iconify-icon icon="mdi:lock-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></iconify-icon>
                            <input type="password" name="password" id="userPass" placeholder="Minimal 8 karakter" class="input-admin w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark border border-gray-200 dark:border-dark-border rounded-xl text-sm text-gray-900 dark:text-white font-500">
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="px-6 pb-6 flex gap-3">
            <button onclick="$('#userModal').removeClass('show')" class="flex-1 py-3 border-2 border-gray-200 dark:border-dark-border text-gray-700 dark:text-gray-300 font-700 rounded-xl hover:border-gray-300 transition-all text-sm">Batal</button>
            <button onclick="saveUser()" id="btnSaveUser" class="flex-1 gradient-primary text-white font-800 py-3 rounded-xl hover:opacity-90 transition-all text-sm flex items-center justify-center gap-2">
                <iconify-icon icon="mdi:content-save"></iconify-icon> Simpan
            </button>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' },
        pageLength: 10,
        order: [[6,'desc']],
        columnDefs: [{ orderable: false, targets: [7] }]
    });
});

function openAddUserModal() {
    $('#userModalTitle').text('Tambah User');
    $('#userForm')[0].reset();
    $('#userId').val('');
    $('#passwordField').show();
    $('#userPass').attr('required', true);
    $('#userAlert').addClass('hidden');
    $('#userModal').addClass('show');
}

function editUser(u) {
    $('#userModalTitle').text('Edit User');
    $('#userId').val(u.id);
    $('#userNama').val(u.nama);
    $('#userEmail').val(u.email);
    $('#userHp').val(u.no_hp);
    $('#userTgl').val(u.tanggal_lahir || '');
    $('#userJk').val(u.jenis_kelamin || '');
    $('#userStatus').val(u.status);
    $('#passwordField').show();
    $('#userPass').val('').attr('required', false);
    $('#userAlert').addClass('hidden');
    $('#userModal').addClass('show');
}

function saveUser() {
    const btn = $('#btnSaveUser');
    btn.prop('disabled', true).html('<iconify-icon icon="mdi:loading" class="animate-spin"></iconify-icon> Menyimpan...');
    $('#userAlert').addClass('hidden');
    $.ajax({
        url: 'ajax.php',
        method: 'POST',
        data: { action: 'save_user', user_id: $('#userId').val(), nama: $('#userNama').val(), email: $('#userEmail').val(), no_hp: $('#userHp').val(), tanggal_lahir: $('#userTgl').val(), jenis_kelamin: $('#userJk').val(), status: $('#userStatus').val(), password: $('#userPass').val() },
        dataType: 'json',
        success: function(res) {
            if(res.success) {
                $('#userModal').removeClass('show');
                showToast('Berhasil', res.message, 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                $('#userAlert').removeClass('hidden').addClass('bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400').text(res.message);
            }
            btn.prop('disabled', false).html('<iconify-icon icon="mdi:content-save"></iconify-icon> Simpan');
        }
    });
}

function toggleStatus(id, current) {
    const newStatus = current === 'aktif' ? 'nonaktif' : 'aktif';
    $.post('ajax.php', { action: 'toggle_user_status', id, status: newStatus }, function(res) {
        if(res.success) { showToast('Berhasil', res.message, 'success'); setTimeout(()=>location.reload(),1000); }
        else showToast('Gagal', res.message, 'error');
    }, 'json');
}

function deleteUser(id) {
    confirmAction('Yakin hapus user ini? Semua pendaftaran akan ikut terhapus.', () => {
        $.post('ajax.php', { action: 'delete_user', id }, function(res) {
            if(res.success) { showToast('Berhasil', res.message, 'success'); setTimeout(()=>location.reload(),1000); }
            else showToast('Gagal', res.message, 'error');
        }, 'json');
    });
}
</script>

<?php require_once 'footer.php'; ?>
