<?php
require_once __DIR__ . '/../config/database.php';

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    startSession();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin($redirect = '../index.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit();
    }
}

function requireAdmin($redirect = '../auth/login.php') {
    if (!isLoggedIn() || !isAdmin()) {
        header("Location: $redirect");
        exit();
    }
}

function requireUser($redirect = '../auth/login.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit();
    }
    if (isAdmin()) {
        header("Location: ../admin/dashboard.php");
        exit();
    }
}

function login($email, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'aktif'");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        startSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        return ['success' => true, 'role' => $user['role']];
    }
    return ['success' => false, 'message' => 'Email atau password salah, atau akun tidak aktif.'];
}

function logout() {
    startSession();
    session_destroy();
    header('Location: ../index.php');
    exit();
}

function getCurrentUser() {
    startSession();
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function generateKodePendaftaran() {
    return 'LBF-' . date('y') . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
}

function sanitize($data) {
    return trim(strip_tags($data));
}

function jsonResponse(bool $success, string $message = '', $data = null) {
    header('Content-Type: application/json');
    $payload = ['success' => $success, 'message' => $message];
    if ($data !== null) $payload['data'] = $data;
    echo json_encode($payload);
    exit();
}

function formatRupiah($angka) {
    if ($angka == 0) return 'Gratis';
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($tanggal, $withTime = false) {
    if (!$tanggal || $tanggal === '0000-00-00') return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $dt = new DateTime($tanggal);
    $result = $dt->format('d') . ' ' . $bulan[(int)$dt->format('m')] . ' ' . $dt->format('Y');
    if ($withTime) $result .= ' ' . $dt->format('H:i');
    return $result;
}

function hitungUsia($tanggal_lahir) {
    if (!$tanggal_lahir) return null;
    return (int) (new DateTime($tanggal_lahir))->diff(new DateTime())->y;
}
