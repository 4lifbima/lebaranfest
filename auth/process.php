<?php
require_once '../includes/functions.php';
startSession();

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'login':
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            jsonResponse(false, 'Email dan password wajib diisi.');
        }

        $result = login($email, $password);
        if ($result['success']) {
            $redirect = $result['role'] === 'admin' ? '../admin/dashboard.php' : '../user/dashboard.php';
            jsonResponse(true, 'Login berhasil', ['redirect' => $redirect]);
        }
        jsonResponse(false, $result['message']);
        break;

    case 'register':
        $nama           = sanitize($_POST['nama'] ?? '');
        $email          = sanitize($_POST['email'] ?? '');
        $no_hp          = sanitize($_POST['no_hp'] ?? '');
        $password       = $_POST['password'] ?? '';
        $tanggal_lahir  = sanitize($_POST['tanggal_lahir'] ?? '');
        $jenis_kelamin  = in_array($_POST['jenis_kelamin'] ?? '', ['L','P']) ? $_POST['jenis_kelamin'] : null;
        $alamat         = sanitize($_POST['alamat'] ?? '');

        if (!$nama || !$email || !$password) {
            jsonResponse(false, 'Nama, email, dan password wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Format email tidak valid.');
        }
        if (strlen($password) < 8) {
            jsonResponse(false, 'Password minimal 8 karakter.');
        }

        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            jsonResponse(false, 'Email sudah terdaftar. Gunakan email lain.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (nama, email, no_hp, password, tanggal_lahir, jenis_kelamin, alamat, role, status) VALUES (?,?,?,?,?,?,?,'user','aktif')");
        $stmt->execute([
            $nama, $email, $no_hp ?: null, $hash,
            $tanggal_lahir ?: null, $jenis_kelamin, $alamat ?: null
        ]);
        $userId = $db->lastInsertId();

        // Auto login
        $_SESSION['user_id'] = $userId;
        $_SESSION['nama']    = $nama;
        $_SESSION['email']   = $email;
        $_SESSION['role']    = 'user';

        jsonResponse(true, 'Akun berhasil dibuat!', ['redirect' => '../user/dashboard.php']);
        break;

    case 'logout':
        session_destroy();
        jsonResponse(true, 'Logout berhasil', ['redirect' => '../index.php']);
        break;

    default:
        jsonResponse(false, 'Aksi tidak dikenal.');
}
