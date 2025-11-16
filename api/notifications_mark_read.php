<?php
// api/notifications_mark_read.php — bildirimleri okundu işaretle
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['success'=>false,'message'=>'Giriş gerekli']); exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$ids = $data['ids'] ?? [];
$all = !empty($data['all']) ? 1 : 0;

try {
    if ($all) {
        $st = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE to_user_id = ? AND is_read = 0");
        $st->execute([$user_id]);
    } else {
        if (!is_array($ids) || empty($ids)) { echo json_encode(['success'=>false,'message'=>'Seçim yok']); exit; }
        $ids = array_map('intval', $ids);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        array_unshift($params, $user_id);
        $st = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE to_user_id = ? AND id IN ($in)");
        $st->execute($params);
    }
    echo json_encode(['success'=>true]);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>'Hata: '.$e->getMessage()]);
}
