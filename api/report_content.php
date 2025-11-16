<?php
// api/report_content.php - Kullanıcıların uygunsuz içeriği bildirmesini sağlar.

header('Content-Type: application/json');
require_once '../includes/init.php';

if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'İçerik bildirmek için giriş yapmalısınız.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$content_id = isset($data['id']) ? (int)$data['id'] : 0;
$content_type = isset($data['type']) ? $data['type'] : '';

if (empty($content_id) || !in_array($content_type, ['confession', 'comment'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

try {
    // Kullanıcının bu içeriği daha önce bildirip bildirmediğini kontrol et.
    $stmt_check = $pdo->prepare(
        "SELECT 1 FROM reports WHERE content_id = :content_id AND content_type = :content_type AND reporter_user_id = :reporter_user_id"
    );
    $stmt_check->execute([
        'content_id' => $content_id,
        'content_type' => $content_type,
        'reporter_user_id' => $current_user_id
    ]);

    if ($stmt_check->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Bu içeriği zaten bildirmişsiniz.']);
        exit;
    }

    // Bildirimi veritabanına ekle.
    $stmt_insert = $pdo->prepare(
        "INSERT INTO reports (content_id, content_type, reporter_user_id) VALUES (:content_id, :content_type, :reporter_user_id)"
    );
    $stmt_insert->execute([
        'content_id' => $content_id,
        'content_type' => $content_type,
        'reporter_user_id' => $current_user_id
    ]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
}
?>
