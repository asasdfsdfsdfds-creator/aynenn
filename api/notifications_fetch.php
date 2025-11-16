<?php
// api/notifications_fetch.php — oturum kullanıcısının bildirimlerini getirir
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['success'=>false,'message'=>'Giriş gerekli']); exit;
}

$limit  = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 20;
$after  = isset($_GET['after_id']) ? (int)$_GET['after_id'] : 0;
$only_unread = isset($_GET['only_unread']) ? (int)$_GET['only_unread'] : 0;

try {
    $conds = ['n.to_user_id = :uid'];
    $params = [':uid' => $user_id];
    if ($after > 0) {
        $conds[] = 'n.id > :after';
        $params[':after'] = $after;
    }
    if ($only_unread) {
        $conds[] = 'n.is_read = 0';
    }
    $where = 'WHERE ' . implode(' AND ', $conds);

    $sql = "SELECT n.id, n.type, n.ref_type, n.ref_id, n.actor_user_id, n.message, n.is_read, n.created_at,
                   u.username AS actor_username
            FROM notifications n
            LEFT JOIN users u ON u.id = n.actor_user_id
            $where
            ORDER BY n.id DESC
            LIMIT :lim";
    $st = $pdo->prepare($sql);
    foreach ($params as $k=>$v) { $st->bindValue($k, $v); }
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $cst = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE to_user_id = ? AND is_read = 0");
    $cst->execute([$user_id]);
    $unread = (int)$cst->fetchColumn();

    echo json_encode(['success'=>true,'unread'=>$unread,'items'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>'Hata: '.$e->getMessage()]);
}
