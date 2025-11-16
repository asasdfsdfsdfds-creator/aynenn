<?php
// api/get_user_gifts.php
// Kullanıcının envanterindeki 'gift' (hediye) tipi ürünleri listeler.

header('Content-Type: application/json');

// DÜZELTME: Sitenizin ana yapısına (init.php) bağlan
require_once '../includes/init.php'; 

// 1. Giriş kontrolü
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Hediyeleri görmek için giriş yapmalısınız.']);
    exit;
}
$user_id = $current_user_id; // $init.php'den gelen değişken

// $pdo'nun init.php'den geldiğini varsayıyoruz
if (!isset($pdo)) {
    error_log('api/get_user_gifts.php: $pdo değişkeni init.php tarafından tanımlanmadı!');
    echo json_encode(['success' => false, 'message' => 'Veritabanı bağlantı hatası.']);
    exit;
}

$gifts = [];
try {
    // Bu sorgu, kullanıcının envanterindeki (user_inventory) 'gift' tipi
    // tüm ürünleri, ürün bilgileriyle (shop_items) birleştirerek çeker.
    // ÖNEMLİ DÜZELTME: Hediyeleri gruplayarak sayar (Sanal Kahve x 3 gibi)
    
    $stmt = $pdo->prepare("
        SELECT 
            si.id AS item_id,
            si.name, 
            si.icon_svg,
            COUNT(ui.id) AS quantity,
            MIN(ui.id) AS first_inventory_id -- Gönderim için örnek bir envanter ID'si
        FROM user_inventory ui
        JOIN shop_items si ON ui.item_id = si.id
        WHERE 
            ui.user_id = ? AND si.type = 'gift'
        GROUP BY 
            si.id, si.name, si.icon_svg
        ORDER BY 
            si.name ASC
    ");
    $stmt->execute([$user_id]);
    $gifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'gifts' => $gifts]);

} catch (PDOException $e) {
    error_log("Kullanıcı hediyeleri çekilemedi (get_user_gifts.php): " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Envanter yüklenirken bir hata oluştu.']);
}
?>