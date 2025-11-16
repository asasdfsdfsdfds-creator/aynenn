<?php
// api/get_comments.php - Belirli bir itirafa ait yorumları veritabanından çeker.

header('Content-Type: application/json');

require_once '../includes/db.php';
require_once '../includes/functions.php';

$confession_id = isset($_GET['confession_id']) ? (int)$_GET['confession_id'] : 0;

if ($confession_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz itiraf ID.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM comments WHERE confession_id = :confession_id ORDER BY created_at ASC");
    $stmt->execute(['confession_id' => $confession_id]);
    $comments = $stmt->fetchAll();

    foreach ($comments as &$comment) {
        $comment['time_ago'] = time_ago($comment['created_at']);
        $comment['username'] = htmlspecialchars($comment['username']);
        $comment['content'] = nl2br(htmlspecialchars($comment['content']));
    }

    echo json_encode(['success' => true, 'comments' => $comments]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>
