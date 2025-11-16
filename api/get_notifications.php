<?php
// api/get_notifications.php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/init.php';
require_once '../includes/functions.php'; // time_ago için

if (!$user_is_logged_in) {
    echo json_encode(['success' => false]);
    exit;
}

try {
    // Son 20 bildirimi çek
    $stmt = $pdo->prepare("
        SELECT id, type, message, link, is_read, created_at 
        FROM notifications 
        WHERE user_id = :uid 
        ORDER BY created_at DESC 
        LIMIT 20
    ");
    $stmt->execute(['uid' => $current_user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Okunmamış sayısını çek
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $countStmt->execute(['uid' => $current_user_id]);
    $unreadCount = $countStmt->fetchColumn();

    // Zamanı işle
    foreach ($notifications as &$notif) {
        $notif['time_ago'] = time_ago($notif['created_at']);
        // XSS koruması
        $notif['message'] = htmlspecialchars($notif['message']);
    }

    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => $unreadCount
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>