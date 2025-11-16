<?php
// api/toggle_item.php
// Envanterdeki bir öğeyi (çerçeve/rozet) aktif veya pasif yapar.

header('Content-Type: application/json');

// DÜZELTME: Sitenizin ana yapısına (init.php) bağlan
require_once '../includes/init.php'; 

// 1. Giriş kontrolü
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Bu işlemi yapmak için giriş yapmalısınız.']);
    exit;
}
$user_id = $current_user_id;

// 2. Gelen JSON verisini al
$input = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !isset($input['inventory_id'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek. Envanter IDsi eksik.']);
    exit;
}
$inventory_id = filter_var($input['inventory_id'], FILTER_VALIDATE_INT);
if (!$inventory_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz envanter IDsi.']);
    exit;
}

// $pdo'nun init.php'den geldiğini varsayıyoruz
if (!isset($pdo)) {
    error_log('api/toggle_item.php: $pdo değişkeni init.php tarafından tanımlanmadı!');
    echo json_encode(['success' => false, 'message' => 'Veritabanı bağlantı hatası.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 3. Öğenin varlığını ve kullanıcıya ait olduğunu doğrula (Kilitleyerek)
    $stmt_check = $pdo->prepare("
        SELECT ui.is_active, si.type 
        FROM user_inventory ui
        JOIN shop_items si ON ui.item_id = si.id
        WHERE ui.id = ? AND ui.user_id = ?
        FOR UPDATE
    ");
    $stmt_check->execute([$inventory_id, $user_id]);
    $item = $stmt_check->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        throw new Exception("Böyle bir öğeye sahip değilsin.");
    }

    $current_status = (int) $item['is_active'];
    $item_type = $item['type'];
    $new_status = $current_status ? 0 : 1; // Durumu tersine çevir (1->0, 0->1)

    // 4. Eğer 'feature' (çerçeve) tipi bir öğeyi AKTİF yapıyorsak,
    // o kullanıcıya ait diğer tüm 'feature' tipi öğeleri pasif yapmalıyız.
    // (Aynı anda sadece bir çerçeve aktif olabilir)
    if ($item_type == 'feature' && $new_status == 1) {
        $stmt_deactivate_others = $pdo->prepare("
            UPDATE user_inventory ui
            JOIN shop_items si ON ui.item_id = si.id
            SET ui.is_active = 0
            WHERE 
                ui.user_id = ? AND si.type = 'feature'
        ");
        $stmt_deactivate_others->execute([$user_id]);
    }
    
    // 5. Seçilen öğenin durumunu güncelle
    $stmt_update = $pdo->prepare("UPDATE user_inventory SET is_active = ? WHERE id = ?");
    $stmt_update->execute([$new_status, $inventory_id]);

    // 6. İşlemi onayla
    $pdo->commit();

    $message = $new_status ? 'Öğe başarıyla aktifleştirildi!' : 'Öğe devre dışı bırakıldı.';
    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    // Hata oluşursa işlemi geri al
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Öğe toggle hatası (toggle_item.php): " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>