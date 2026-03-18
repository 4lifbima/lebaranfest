<?php
require_once '../includes/functions.php';
require_once '../config/database.php';
requireAdmin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();

switch ($action) {

    // =========== USER MANAGEMENT ===========
    case 'save_user':
        $id = intval($_POST['id'] ?? 0);
        $nama = sanitize($_POST['nama'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $no_hp = sanitize($_POST['no_hp'] ?? '');
        $role = in_array($_POST['role'] ?? '', ['admin','user']) ? $_POST['role'] : 'user';
        $password = $_POST['password'] ?? '';

        if (!$nama || !$email) {
            jsonResponse(false, 'Nama dan email wajib diisi');
        }

        if ($id > 0) {
            // Update
            $checkEmail = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $checkEmail->execute([$email, $id]);
            if ($checkEmail->fetch()) {
                jsonResponse(false, 'Email sudah digunakan');
            }

            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET nama=?, email=?, no_hp=?, role=?, password=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$nama, $email, $no_hp, $role, $hash, $id]);
            } else {
                $stmt = $db->prepare("UPDATE users SET nama=?, email=?, no_hp=?, role=?, updated_at=NOW() WHERE id=?");
                $stmt->execute([$nama, $email, $no_hp, $role, $id]);
            }
            jsonResponse(true, 'User berhasil diperbarui');
        } else {
            // Insert
            if (!$password) jsonResponse(false, 'Password wajib diisi untuk user baru');

            $checkEmail = $db->prepare("SELECT id FROM users WHERE email = ?");
            $checkEmail->execute([$email]);
            if ($checkEmail->fetch()) {
                jsonResponse(false, 'Email sudah terdaftar');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $tanggal_lahir = sanitize($_POST['tanggal_lahir'] ?? '');
            $jenis_kelamin = in_array($_POST['jenis_kelamin'] ?? '', ['L','P']) ? $_POST['jenis_kelamin'] : 'L';
            $alamat = sanitize($_POST['alamat'] ?? '');

            $stmt = $db->prepare("INSERT INTO users (nama, email, password, no_hp, role, tanggal_lahir, jenis_kelamin, alamat, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nama, $email, $hash, $no_hp, $role, $tanggal_lahir ?: null, $jenis_kelamin, $alamat]);
            jsonResponse(true, 'User berhasil ditambahkan');
        }
        break;

    case 'get_user':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT id, nama, email, no_hp, role, tanggal_lahir, jenis_kelamin, alamat, status FROM users WHERE id=?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            jsonResponse(true, 'OK', $user);
        } else {
            jsonResponse(false, 'User tidak ditemukan');
        }
        break;

    case 'toggle_user_status':
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT status FROM users WHERE id=?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) jsonResponse(false, 'User tidak ditemukan');

        $newStatus = $user['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $db->prepare("UPDATE users SET status=? WHERE id=?")->execute([$newStatus, $id]);
        jsonResponse(true, 'Status berhasil diubah', ['status' => $newStatus]);
        break;

    case 'delete_user':
        $id = intval($_POST['id'] ?? 0);
        $currentUser = getCurrentUser();
        if ($id == $currentUser['id']) jsonResponse(false, 'Tidak dapat menghapus akun sendiri');

        $db->prepare("DELETE FROM pendaftaran WHERE user_id=?")->execute([$id]);
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        jsonResponse(true, 'User berhasil dihapus');
        break;

    // =========== KATEGORI MANAGEMENT ===========
    case 'save_kategori':
        $id = intval($_POST['id'] ?? 0);
        $nama = sanitize($_POST['nama'] ?? '');
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'mdi:trophy');
        $warna = sanitize($_POST['warna'] ?? '#6419fa');

        if (!$nama) jsonResponse(false, 'Nama kategori wajib diisi');

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE kategori_lomba SET nama=?, deskripsi=?, icon=?, warna=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$nama, $deskripsi, $icon, $warna, $id]);
            jsonResponse(true, 'Kategori berhasil diperbarui');
        } else {
            $stmt = $db->prepare("INSERT INTO kategori_lomba (nama, deskripsi, icon, warna, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$nama, $deskripsi, $icon, $warna]);
            jsonResponse(true, 'Kategori berhasil ditambahkan');
        }
        break;

    case 'get_kategori':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM kategori_lomba WHERE id=?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) jsonResponse(true, 'OK', $data);
        else jsonResponse(false, 'Kategori tidak ditemukan');
        break;

    case 'delete_kategori':
        $id = intval($_POST['id'] ?? 0);
        $check = $db->prepare("SELECT COUNT(*) FROM lomba WHERE kategori_id=?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            jsonResponse(false, 'Kategori tidak dapat dihapus karena masih memiliki lomba');
        }
        $db->prepare("DELETE FROM kategori_lomba WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Kategori berhasil dihapus');
        break;

    // =========== LOMBA MANAGEMENT ===========
    case 'save_lomba':
        $id = intval($_POST['id'] ?? 0);
        $nama = sanitize($_POST['nama'] ?? '');
        $kategori_id = intval($_POST['kategori_id'] ?? 0);
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');
        $syarat = sanitize($_POST['syarat'] ?? '');
        $hadiah = sanitize($_POST['hadiah'] ?? '');
        $biaya_pendaftaran = floatval($_POST['biaya_pendaftaran'] ?? 0);
        $kuota = intval($_POST['kuota'] ?? 0);
        $min_usia = intval($_POST['min_usia'] ?? 0);
        $max_usia = intval($_POST['max_usia'] ?? 99);
        $tanggal_mulai = sanitize($_POST['tanggal_mulai'] ?? '');
        $tanggal_selesai = sanitize($_POST['tanggal_selesai'] ?? '');
        $tanggal_pelaksanaan = sanitize($_POST['tanggal_pelaksanaan'] ?? '');
        $lokasi = sanitize($_POST['lokasi'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['aktif','nonaktif','selesai']) ? $_POST['status'] : 'aktif';

        if (!$nama || !$kategori_id) jsonResponse(false, 'Nama dan kategori wajib diisi');

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE lomba SET nama=?, kategori_id=?, deskripsi=?, syarat=?, hadiah=?, biaya_pendaftaran=?, kuota=?, min_usia=?, max_usia=?, tanggal_mulai=?, tanggal_selesai=?, tanggal_pelaksanaan=?, lokasi=?, status=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$nama, $kategori_id, $deskripsi, $syarat, $hadiah, $biaya_pendaftaran, $kuota, $min_usia, $max_usia, $tanggal_mulai ?: null, $tanggal_selesai ?: null, $tanggal_pelaksanaan ?: null, $lokasi, $status, $id]);
            jsonResponse(true, 'Lomba berhasil diperbarui');
        } else {
            $stmt = $db->prepare("INSERT INTO lomba (nama, kategori_id, deskripsi, syarat, hadiah, biaya_pendaftaran, kuota, min_usia, max_usia, tanggal_mulai, tanggal_selesai, tanggal_pelaksanaan, lokasi, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nama, $kategori_id, $deskripsi, $syarat, $hadiah, $biaya_pendaftaran, $kuota, $min_usia, $max_usia, $tanggal_mulai ?: null, $tanggal_selesai ?: null, $tanggal_pelaksanaan ?: null, $lokasi, $status]);
            jsonResponse(true, 'Lomba berhasil ditambahkan');
        }
        break;

    case 'get_lomba':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM lomba WHERE id=?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) jsonResponse(true, 'OK', $data);
        else jsonResponse(false, 'Lomba tidak ditemukan');
        break;

    case 'delete_lomba':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM pendaftaran WHERE lomba_id=?")->execute([$id]);
        $db->prepare("DELETE FROM lomba WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Lomba berhasil dihapus');
        break;

    // =========== PENDAFTARAN MANAGEMENT ===========
    case 'get_pendaftaran':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("
            SELECT p.*, u.nama as nama_user, u.email, u.no_hp, u.tanggal_lahir, u.jenis_kelamin,
                   l.nama as nama, l.lokasi, l.tanggal_pelaksanaan, l.biaya_pendaftaran,
                   k.nama as nama
            FROM pendaftaran p
            JOIN users u ON p.user_id = u.id
            JOIN lomba l ON p.lomba_id = l.id
            JOIN kategori_lomba k ON l.kategori_id = k.id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) jsonResponse(true, 'OK', $data);
        else jsonResponse(false, 'Data tidak ditemukan');
        break;

    case 'update_status_pendaftaran':
        $id = intval($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $alasan = sanitize($_POST['alasan'] ?? '');

        $allowedStatus = ['menunggu','diterima','ditolak','dibatalkan'];
        if (!in_array($status, $allowedStatus)) jsonResponse(false, 'Status tidak valid');

        $stmt = $db->prepare("UPDATE pendaftaran SET status=?, alasan_penolakan=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$status, $alasan ?: null, $id]);
        jsonResponse(true, 'Status pendaftaran berhasil diperbarui');
        break;

    // =========== PENGUMUMAN MANAGEMENT ===========
    case 'save_pengumuman':
        $id = intval($_POST['id'] ?? 0);
        $judul = sanitize($_POST['judul'] ?? '');
        $konten = sanitize($_POST['konten'] ?? '');
        $tipe = in_array($_POST['tipe'] ?? '', ['info','penting','peringatan']) ? $_POST['tipe'] : 'info';
        $status = in_array($_POST['status'] ?? '', ['aktif','nonaktif']) ? $_POST['status'] : 'aktif';
        $user = getCurrentUser();

        if (!$judul || !$konten) jsonResponse(false, 'Judul dan konten wajib diisi');

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE pengumuman SET judul=?, konten=?, tipe=?, status=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$judul, $konten, $tipe, $status, $id]);
            jsonResponse(true, 'Pengumuman berhasil diperbarui');
        } else {
            $stmt = $db->prepare("INSERT INTO pengumuman (judul, konten, tipe, status, author_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$judul, $konten, $tipe, $status, $user['id']]);
            jsonResponse(true, 'Pengumuman berhasil ditambahkan');
        }
        break;

    case 'get_pengumuman':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM pengumuman WHERE id=?");
        $stmt->execute([$id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) jsonResponse(true, 'OK', $data);
        else jsonResponse(false, 'Pengumuman tidak ditemukan');
        break;

    case 'toggle_pengumuman':
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("SELECT status FROM pengumuman WHERE id=?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p) jsonResponse(false, 'Pengumuman tidak ditemukan');
        $newStatus = $p['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $db->prepare("UPDATE pengumuman SET status=? WHERE id=?")->execute([$newStatus, $id]);
        jsonResponse(true, 'Status diperbarui', ['status' => $newStatus]);
        break;

    case 'delete_pengumuman':
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM pengumuman WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Pengumuman berhasil dihapus');
        break;

    // =========== STATS FOR DASHBOARD ===========
    case 'get_stats':
        $stats = [];
        $stats['total_users'] = $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
        $stats['total_lomba'] = $db->query("SELECT COUNT(*) FROM lomba WHERE status='aktif'")->fetchColumn();
        $stats['total_pendaftaran'] = $db->query("SELECT COUNT(*) FROM pendaftaran")->fetchColumn();
        $stats['menunggu_verifikasi'] = $db->query("SELECT COUNT(*) FROM pendaftaran WHERE status='menunggu'")->fetchColumn();
        jsonResponse(true, 'OK', $stats);
        break;

    default:
        jsonResponse(false, 'Action tidak dikenal');
}
