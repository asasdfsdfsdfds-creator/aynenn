<?php
// api/delete_content.php - Kullanıcının kendi içeriğini (itiraf veya yorum) silmesini sağlar.

header('Content-Type: application/json');
require_once '../includes/init.php';

if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Bu işlemi yapmak için giriş yapmalısınız.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$type = $data['type'] ?? '';
$id = isset($data['id']) ? (int)$data['id'] : 0;

if (empty($id) || !in_array($type, ['confession', 'comment'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

try {
    $pdo->beginTransaction();

    if ($type === 'confession') {
        // İtirafı sil. FOREIGN KEY (ON DELETE CASCADE) sayesinde bağlı yorumlar da silinecek.
        $stmt = $pdo->prepare("DELETE FROM confessions WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $id, 'user_id' => $current_user_id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("İtiraf bulunamadı veya silme yetkiniz yok.");
        }
        
    } elseif ($type === 'comment') {
        // Yorumu silmeden önce ait olduğu itirafın ID'sini al.
        $stmt_get_conf_id = $pdo->prepare("SELECT confession_id FROM comments WHERE id = :id AND user_id = :user_id");
        $stmt_get_conf_id->execute(['id' => $id, 'user_id' => $current_user_id]);
        $confession_id = $stmt_get_conf_id->fetchColumn();
        
        if (!$confession_id) {
            throw new Exception("Yorum bulunamadı veya silme yetkiniz yok.");
        }

        // Yorumu sil.
        $stmt_delete = $pdo->prepare("DELETE FROM comments WHERE id = :id AND user_id = :user_id");
        $stmt_delete->execute(['id' => $id, 'user_id' => $current_user_id]);
        
        // İtirafın yorum sayacını düşür.
        $stmt_update = $pdo->prepare("UPDATE confessions SET comments = comments - 1 WHERE id = :id AND comments > 0");
        $stmt_update->execute(['id' => $confession_id]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
