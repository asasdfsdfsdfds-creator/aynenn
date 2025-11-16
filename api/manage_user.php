<?php
// api/manage_user.php
// Adminin "Yasakla", "Admin Yap" gibi kullanıcı eylemlerini işler.

header('Content-Type: application/json');
require_once '../includes/init.php'; // $pdo, $is_admin

// Sadece adminlerin erişebilmesini sağla
if (!$user_is_logged_in || !$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$action = $data['action'] ?? null;
$user_id = $data['user_id'] ?? null;

if (!$action || !$user_id) {
    echo json_encode(['success' => false, 'message' => 'Eksik parametre.']);
    exit;
}

// Kendi kendini silmesini/yasaklamasını engelle
if ($user_id == $current_user_id) {
     echo json_encode(['success' => false, 'message' => 'Kendi üzerinizde işlem yapamazsınız.']);
    exit;
}

try {
    switch ($action) {
        case 'ban':
            $stmt = $pdo->prepare("UPDATE users SET status = 'banned' WHERE id = :id");
            break;
        case 'unban':
            $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = :id");
            break;
        case 'make_admin':
            $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id");
            break;
        case 'remove_admin':
            $stmt = $pdo->prepare("UPDATE users SET role = 'user' WHERE id = :id");
            break;
        case 'delete':
            // Kullanıcıyı silmek, ilişkili tüm içeriği (itiraflar, yorumlar) de siler
            $pdo->prepare("DELETE FROM confessions WHERE user_id = :id")->execute(['id' => $user_id]);
            $pdo->prepare("DELETE FROM comments WHERE user_id = :id")->execute(['id' => $user_id]);
            $pdo->prepare("DELETE FROM post_likes WHERE user_id = :id")->execute(['id' => $user_id]);
            //...
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
            break;
        default:
            throw new Exception('Geçersiz eylem.');
    }
    
    $stmt->execute(['id' => $user_id]);

    echo json_encode(['success' => true, 'message' => 'İşlem başarılı.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Genel hata: ' . $e->getMessage()]);
}
?>