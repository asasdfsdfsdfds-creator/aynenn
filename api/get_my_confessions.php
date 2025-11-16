<?php
// api/get_my_confessions.php - Giriş yapmış kullanıcının kendi itiraflarını listeler.

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once '../includes/functions.php';

if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Bu içeriği görmek için giriş yapmalısınız.']);
    exit;
}

try {
    // Sadece anonim olmayan, kullanıcının kendi gönderilerini çek.
    $sql = "
        SELECT * FROM confessions 
        WHERE user_id = :user_id AND is_anonymous = 0 
        ORDER BY created_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $current_user_id]);
    $confessions = $stmt->fetchAll();

    foreach ($confessions as &$confession) {
        $confession['time_ago'] = time_ago($confession['created_at']);
        $confession['content'] = htmlspecialchars($confession['content']);
        $confession['username'] = htmlspecialchars($confession['username']);
    }

    echo json_encode(['success' => true, 'confessions' => $confessions]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
}
?>
