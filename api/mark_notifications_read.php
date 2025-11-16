<?php
// api/mark_notifications_read.php
header('Content-Type: application/json');
require_once '../includes/init.php';

if (!$user_is_logged_in) {
    echo json_encode(['success' => false]);
    exit;
}

try {
    // Tüm bildirimleri okundu yap (Basit yöntem)
    // İsterseniz sadece belirli bir ID'yi de yapabilirsiniz.
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
    $stmt->execute(['uid' => $current_user_id]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false]);
}
?>