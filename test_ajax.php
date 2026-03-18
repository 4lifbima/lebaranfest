<?php
require_once 'includes/functions.php';
$_SESSION['user_id'] = 1;
$db = getDB();

// Test query
$stmt = $db->prepare("SELECT l.*, l.nama as nama_lomba, k.nama as nama_kategori, k.warna, k.icon FROM lomba l JOIN kategori_lomba k ON l.kategori_id = k.id WHERE l.id = ? AND l.status = ?");
$stmt->execute([1, 'aktif']);
$res = $stmt->fetch();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'data' => $res]);
?>