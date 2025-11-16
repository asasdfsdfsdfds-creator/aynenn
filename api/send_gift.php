<?php
// api/send_gift.php
// Kullanıcının envanterinden bir hediyeyi siler ve itirafa kaydeder.

header('Content-Type: application/json');

// DÜZELTME: Sitenizin ana yapısına (init.php) bağlan
require_once '../includes/init.php'; 

// 1. Giriş kontrolü
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Hediye göndermek için giriş yapmalısınız.']);
    exit;
}
$user_id = $current_user_id;

// 2. Gelen JSON verisini al
$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz JSON isteği.']);
    exit;
}

// DÜZELTME: JavaScript 'inventory_id' gönderiyor, 'item_id' değil
$inventory_id = filter_var($input['inventory_id'] ?? null, FILTER_VALIDATE_INT);
$confession_id = filter_var($input['confession_id'] ?? null, FILTER_VALIDATE_INT);

if (!$inventory_id || !$confession_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek. Hediye veya İtiraf IDsi eksik.']);
    exit;
}

// $pdo'nun init.php'den geldiğini varsayıyoruz
if (!isset($pdo)) {
    error_log('api/send_gift.php: $pdo değişkeni init.php tarafından tanımlanmadı!');
    echo json_encode(['success' => false, 'message' => 'Veritabanı bağlantı hatası.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 3. Hediyenin varlığını ve kullanıcıya ait olduğunu doğrula
    // (Aynı anda kullanmayı engellemek için kilitle - FOR UPDATE)
    $stmt_check = $pdo->prepare("
        SELECT item_id 
        FROM user_inventory 
        WHERE id = ? AND user_id = ? 
        FOR UPDATE
    ");
    $stmt_check->execute([$inventory_id, $user_id]);
    $item = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        // Bu hata, kullanıcının aynı hediyeyi iki kez göndermeye çalışması
        // veya envanterinde olmayan bir şeyi göndermeye çalışması durumunda oluşur.
        throw new Exception("Bu hediye artık envanterinde değil.");
    }

    $item_id = $item['item_id']; // Loglamak için item_id'yi al

    // 4. Hediyeyi envanterden sil
    $stmt_delete = $pdo->prepare("DELETE FROM user_inventory WHERE id = ?");
    $stmt_delete->execute([$inventory_id]);

    // 5. Hediye transferini kaydet (gift_transactions)
    $stmt_insert = $pdo->prepare("
        INSERT INTO gift_transactions (from_user_id, confession_id, item_id) 
        VALUES (?, ?, ?)
    ");
    $stmt_insert->execute([$user_id, $confession_id, $item_id]);

    // (İsteğe bağlı) İtiraf sahibine +Karma puanı verilebilir
    // $stmt_karma = $pdo->prepare("UPDATE users u 
    //                             JOIN confessions c ON u.id = c.user_id 
    //                             SET u.karma = u.karma + 10 
    //                             WHERE c.id = ? AND c.user_id != ?");
    // $stmt_karma->execute([$confession_id, $user_id]); // Kendine hediye atarsa puan almasın

    // 6. İşlemi onayla
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Hediye başarıyla gönderildi!']);

} catch (Exception $e) {
    // Hata oluşursa işlemi geri al
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Hediye gönderme hatası (send_gift.php): " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>