<?php
// api/get_my_comments.php - Giriş yapmış kullanıcının kendi yorumlarını listeler.

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once '../includes/functions.php';

if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Bu içeriği görmek için giriş yapmalısınız.']);
    exit;
}

try {
    // Kullanıcının yorumlarını ve bu yorumların ait olduğu itirafların içeriğini çek.
    $sql = "
        SELECT 
            co.id, co.content, co.created_at, co.confession_id,
            c.content as confession_content
        FROM comments co
        JOIN confessions c ON co.confession_id = c.id
        WHERE co.user_id = :user_id
        ORDER BY co.created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $current_user_id]);
    $comments = $stmt->fetchAll();

    foreach ($comments as &$comment) {
        $comment['time_ago'] = time_ago($comment['created_at']);
        $comment['content'] = htmlspecialchars($comment['content']);
        // Yorumun ait olduğu itiraf içeriğini kısaltarak göster.
        $comment['confession_content'] = htmlspecialchars(mb_substr($comment['confession_content'], 0, 70)) . '...';
    }

    echo json_encode(['success' => true, 'comments' => $comments]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
}
?>
