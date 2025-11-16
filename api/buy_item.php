<?php
// api/buy_item.php
// Mağazadan bir ürün satın alma işlemini gerçekleştirir.

header('Content-Type: application/json');

// DÜZELTME: Sitenizin ana yapısına (init.php) bağlan
// Bu dosya $pdo, $user_is_logged_in, $current_user_id tanımlarını yapar.
require_once '../includes/init.php';

// 1. Giriş kontrolü
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Satın alım yapmak için giriş yapmalısınız.']);
    exit;
}
// $current_user_id'yi $user_id olarak atayalım (kısalık için)
$user_id = $current_user_id;

// 2. Gelen JSON verisini al
$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !isset($input['item_id'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek. Ürün IDsi eksik.']);
    exit;
}
$item_id = filter_var($input['item_id'], FILTER_VALIDATE_INT);
if (!$item_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz ürün IDsi.']);
    exit;
}

// 3. Veritabanı işlemleri (Transaction ile)
// $pdo'nun init.php'den geldiğini varsayıyoruz
if (!isset($pdo)) {
    error_log('api/buy_item.php: $pdo değişkeni init.php tarafından tanımlanmadı!');
    echo json_encode(['success' => false, 'message' => 'Veritabanı bağlantı hatası.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 4. Kullanıcının mevcut karmasını ve ürünün fiyatını KİLİTLEYEREK çek
    // (Aynı anda iki kez satın almayı engeller - FOR UPDATE)
    $stmt_check = $pdo->prepare("
        SELECT 
            u.karma, 
            s.price, 
            s.type 
        FROM users u, shop_items s 
        WHERE u.id = ? AND s.id = ? 
        FOR UPDATE
    ");
    $stmt_check->execute([$user_id, $item_id]);
    $result = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        throw new Exception("Ürün veya kullanıcı bulunamadı.");
    }

    $user_karma = (int) $result['karma'];
    $item_price = (int) $result['price'];
    $item_type = $result['type'];

    // 5. Bakiye kontrolü
    if ($user_karma < $item_price) {
        throw new Exception("Yeterli Karma puanın yok. (Gereken: $item_price, Mevcut: $user_karma)");
    }

    // 6. Eğer 'badge' veya 'feature' ise, zaten sahip olup olmadığını kontrol et
    if ($item_type == 'badge' || $item_type == 'feature') {
        $stmt_exists = $pdo->prepare("SELECT 1 FROM user_inventory WHERE user_id = ? AND item_id = ?");
        $stmt_exists->execute([$user_id, $item_id]);
        if ($stmt_exists->fetch()) {
            throw new Exception("Bu özelliğe zaten sahipsin.");
        }
    }

    // 7. Bakiye yeterli, satın almayı gerçekleştir
    
    // A. Kullanıcının karmasını düşür
    $new_karma = $user_karma - $item_price;
    $stmt_update_karma = $pdo->prepare("UPDATE users SET karma = ? WHERE id = ?");
    $stmt_update_karma->execute([$new_karma, $user_id]);

    // B. Ürünü kullanıcının envanterine ekle
    $stmt_add_inventory = $pdo->prepare("INSERT INTO user_inventory (user_id, item_id) VALUES (?, ?)");
    $stmt_add_inventory->execute([$user_id, $item_id]);

    // 8. İşlemi onayla
    $pdo->commit();

    // 9. Başarılı yanıtı döndür
    echo json_encode([
        'success' => true, 
        'message' => 'Başarıyla satın alındı!',
        'new_karma' => $new_karma
    ]);

} catch (Exception $e) {
    // Hata oluşursa işlemi geri al
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Hata mesajını logla ve kullanıcıya bildir
    error_log("Satın alma hatası (buy_item.php): " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>