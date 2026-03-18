<?php
require_once '../includes/functions.php';
requireUser();

$db     = getDB();
$action = $_REQUEST['action'] ?? '';
$userId = $_SESSION['user_id'];

switch ($action) {

    case 'get_lomba':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $db->prepare("
            SELECT l.*, l.nama as nama_lomba, k.nama as nama_kategori, k.warna, k.icon
            FROM lomba l
            JOIN kategori_lomba k ON l.kategori_id = k.id
            WHERE l.id = ? AND l.status = 'aktif'
        ");
        $stmt->execute([$id]);
        $lomba = $stmt->fetch();
        if (!$lomba) jsonResponse(false, 'Lomba tidak ditemukan');

        // cek apakah sudah daftar
        $cek = $db->prepare("SELECT id FROM pendaftaran WHERE user_id=? AND lomba_id=?");
        $cek->execute([$userId, $id]);
        $lomba['sudah_daftar'] = (bool)$cek->fetch();

        // hitung peserta
        $cnt = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE lomba_id=? AND status != 'dibatalkan'");
        $cnt->execute([$id]);
        $lomba['peserta_terdaftar'] = (int)$cnt->fetchColumn();

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'lomba' => $lomba]);
        exit();

    case 'get_lomba_list':
        $stmt = $db->prepare("
            SELECT l.*, l.nama as nama_lomba, k.nama as nama_kategori, k.warna, k.icon,
                   (SELECT COUNT(*) FROM pendaftaran WHERE lomba_id=l.id AND status!='dibatalkan') as peserta_terdaftar,
                   (SELECT COUNT(*) FROM pendaftaran WHERE lomba_id=l.id AND user_id=? AND status!='dibatalkan') as sudah_daftar
            FROM lomba l
            JOIN kategori_lomba k ON l.kategori_id = k.id
            WHERE l.status = 'aktif'
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$userId]);
        jsonResponse(true, 'OK', $stmt->fetchAll());
        break;

    case 'get_pendaftaran_list':
        $stmt = $db->prepare("
             SELECT p.*, l.nama as nama_lomba, l.tanggal_pelaksanaan, l.lokasi,
                 k.nama as nama_kategori, k.warna, k.icon
            FROM pendaftaran p
            JOIN lomba l ON p.lomba_id = l.id
            JOIN kategori_lomba k ON l.kategori_id = k.id
            WHERE p.user_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$userId]);
        jsonResponse(true, 'OK', $stmt->fetchAll());
        break;

    case 'daftar_lomba':
        $lombaId = (int)($_POST['lomba_id'] ?? 0);
        $catatan = sanitize($_POST['catatan'] ?? '');

        // Cek lomba ada & aktif
        $stmt = $db->prepare("SELECT * FROM lomba WHERE id=? AND status='aktif'");
        $stmt->execute([$lombaId]);
        $lomba = $stmt->fetch();
        if (!$lomba) jsonResponse(false, 'Lomba tidak tersedia.');

        // Cek sudah daftar
        $cek = $db->prepare("SELECT id FROM pendaftaran WHERE user_id=? AND lomba_id=?");
        $cek->execute([$userId, $lombaId]);
        if ($cek->fetch()) jsonResponse(false, 'Kamu sudah mendaftar lomba ini.');

        // Cek kuota
        if ($lomba['kuota'] > 0) {
            $cnt = $db->prepare("SELECT COUNT(*) FROM pendaftaran WHERE lomba_id=? AND status!='dibatalkan'");
            $cnt->execute([$lombaId]);
            if ($cnt->fetchColumn() >= $lomba['kuota']) {
                jsonResponse(false, 'Maaf, kuota lomba ini sudah penuh.');
            }
        }

        // Cek usia
        if ($lomba['min_usia'] > 0 || $lomba['max_usia'] < 99) {
            $userStmt = $db->prepare("SELECT tanggal_lahir FROM users WHERE id=?");
            $userStmt->execute([$userId]);
            $userData = $userStmt->fetch();
            if ($userData['tanggal_lahir']) {
                $age = (int)(new DateTime($userData['tanggal_lahir']))->diff(new DateTime())->y;
                if ($age < $lomba['min_usia']) {
                    jsonResponse(false, "Usia minimal untuk lomba ini adalah {$lomba['min_usia']} tahun.");
                }
                if ($lomba['max_usia'] < 99 && $age > $lomba['max_usia']) {
                    jsonResponse(false, "Usia maksimal untuk lomba ini adalah {$lomba['max_usia']} tahun.");
                }
            }
        }

        $kode = generateKodePendaftaran();
        $ins  = $db->prepare("INSERT INTO pendaftaran (user_id, lomba_id, kode_pendaftaran, catatan, status) VALUES (?,?,?,?,'menunggu')");
        $ins->execute([$userId, $lombaId, $kode, $catatan ?: null]);
        jsonResponse(true, "Pendaftaran berhasil! Kode: <strong>$kode</strong>", ['kode' => $kode]);
        break;

    case 'batal_daftar':
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE pendaftaran SET status='dibatalkan', updated_at=NOW() WHERE id=? AND user_id=? AND status='menunggu'");
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount() > 0) {
            jsonResponse(true, 'Pendaftaran berhasil dibatalkan.');
        }
        jsonResponse(false, 'Gagal membatalkan. Mungkin status sudah berubah.');
        break;

    case 'update_profil':
        $nama          = sanitize($_POST['nama'] ?? '');
        $no_hp         = sanitize($_POST['no_hp'] ?? '');
        $tanggal_lahir = sanitize($_POST['tanggal_lahir'] ?? '');
        $jenis_kelamin = in_array($_POST['jenis_kelamin'] ?? '', ['L','P']) ? $_POST['jenis_kelamin'] : null;
        $alamat        = sanitize($_POST['alamat'] ?? '');

        if (!$nama) jsonResponse(false, 'Nama tidak boleh kosong.');

        $stmt = $db->prepare("UPDATE users SET nama=?, no_hp=?, tanggal_lahir=?, jenis_kelamin=?, alamat=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$nama, $no_hp ?: null, $tanggal_lahir ?: null, $jenis_kelamin, $alamat ?: null, $userId]);
        $_SESSION['nama'] = $nama;
        jsonResponse(true, 'Profil berhasil diperbarui.');
        break;

    case 'ubah_password':
        $old = $_POST['password_lama'] ?? '';
        $new = $_POST['password_baru'] ?? '';
        $confirm = $_POST['password_konfirmasi'] ?? '';

        if (!$old || !$new || !$confirm) jsonResponse(false, 'Semua field wajib diisi.');
        if (strlen($new) < 8) jsonResponse(false, 'Password baru minimal 8 karakter.');
        if ($new !== $confirm) jsonResponse(false, 'Konfirmasi password tidak cocok.');

        $stmt = $db->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!password_verify($old, $user['password'])) {
            jsonResponse(false, 'Password lama tidak sesuai.');
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?")->execute([$hash, $userId]);
        jsonResponse(true, 'Password berhasil diubah.');
        break;

    case 'get_pengumuman':
        $stmt = $db->query("SELECT * FROM pengumuman WHERE status='aktif' ORDER BY created_at DESC LIMIT 10");
        jsonResponse(true, 'OK', $stmt->fetchAll());
        break;

    default:
        jsonResponse(false, 'Aksi tidak dikenal.');
}
