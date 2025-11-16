<?php
// api/like_confession.php — Hızlı + bildirimli like/unlike
// GÜNCELLEME: +2 Karma sistemi eklendi.
// GÜNCELLEME 2: 'notify_user' fonksiyonu kaldırıldı, yerine 'notifications' tablosuna (yeni zil ikonu sistemi) kayıt ekleme özelliği getirildi.

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/init.php';
// require_once __DIR__ . '/../includes/notify.php'; // ESKİ BİLDİRİM SİSTEMİ - Kaldırıldı

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$confession_id = isset($data['id']) ? (int)$data['id'] : 0;
$action = isset($data['action']) ? (string)$data['action'] : '';
$current_user_id = $_SESSION['user_id'] ?? 0;

if ($current_user_id <= 0) { echo json_encode(['success'=>false,'message'=>'Giriş gerekli']); exit; }
if ($confession_id <= 0 || !in_array($action, ['like','unlike'], true)) { echo json_encode(['success'=>false,'message'=>'Geçersiz istek']); exit; }

$delta = 0;
$newLikes = 0;
$owner_id = 0;

try {
    // === 1. ATOMİK VERİTABANI İŞLEMİ ===
    $pdo->beginTransaction();

    if ($action === 'like') {
        $stmt = $pdo->prepare('INSERT INTO post_likes (confession_id, user_id) VALUES (?, ?)');
        try {
            $stmt->execute([$confession_id, $current_user_id]);
            $delta = 1; // Başarılı insert
        } catch (PDOException $e) {
            $sqlstate = $e->getCode(); $errno = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
            if ($sqlstate === '23000' || $errno == 1062) { // Zaten beğenilmiş
                $delta = 0; 
            } else { 
                throw $e; // Başka bir veritabanı hatası
            }
        }
    } else { // 'unlike'
        $stmt = $pdo->prepare('DELETE FROM post_likes WHERE confession_id = ? AND user_id = ?');
        $stmt->execute([$confession_id, $current_user_id]);
        $delta = ($stmt->rowCount() > 0) ? -1 : 0; // Beğeni geri alındı
    }

    // Beğeni sayısını sadece gerçekten bir değişiklik olduysa güncelle
    if ($delta === 1) {
        $upd = $pdo->prepare('UPDATE confessions SET likes = likes + 1 WHERE id = ?');
        $upd->execute([$confession_id]);
    } elseif ($delta === -1) {
        $upd = $pdo->prepare('UPDATE confessions SET likes = GREATEST(likes - 1, 0) WHERE id = ?');
        $upd->execute([$confession_id]);
    }

    // Yeni toplamı ve gönderi sahibini *commit'ten önce* al
    $sel = $pdo->prepare('SELECT c.likes, c.user_id AS owner_id FROM confessions c WHERE c.id = ? LIMIT 1');
    $sel->execute([$confession_id]);
    $row = $sel->fetch(PDO::FETCH_ASSOC);
    $newLikes = (int)($row['likes'] ?? 0);
    $owner_id = (int)($row['owner_id'] ?? 0);

    // Değişiklikleri kaydet
    $pdo->commit();

} catch (Throwable $e) {
    // İşlem sırasında herhangi bir hata olursa geri al
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    // Başarısızlık bildir ve script'i durdur
    echo json_encode(['success'=>false,'message'=>'Veritabanı hatası: ' . $e->getMessage()]);
    exit; 
}

// === 2. POST-COMMIT İŞLEMLERİ (Bildirim, Karma ve Durum Kontrolü) ===
// Bu kısım sadece yukarıdaki 'try' bloğu başarılıysa çalışır.

// Sadece yeni bir like eklendiğinde çalış
if ($delta === 1 && $owner_id > 0) {
    
    // === KARMA SİSTEMİ (Mevcut kodunuz, +2 Puan veriyor) ===
    try {
        $stmt_get_author = $pdo->prepare("SELECT is_anonymous FROM confessions WHERE id = :confession_id");
        $stmt_get_author->execute(['confession_id' => $confession_id]);
        $confession_is_anonymous = $stmt_get_author->fetchColumn(); // 'is_anonymous' (0 or 1)

        if ($confession_is_anonymous == 0 && $owner_id != $current_user_id) {
            $karmaStmt = $pdo->prepare("UPDATE users SET karma = karma + 2 WHERE id = :author_id");
            $karmaStmt->execute(['author_id' => $owner_id]);
        }
    } catch (Throwable $e) {
        error_log('Karma sistemi hatası: ' . $e->getMessage());
    }
    // === KARMA SİSTEMİ SONU ===

    // === YENİ BİLDİRİM SİSTEMİ (ZİL İKONU) ===
    // (Eski 'notify_user' fonksiyonu yerine)
    try {
        // 1. Beğenen kişinin adını al (eğer anonim beğenmiyorsa)
        // (Eğer 'anonim beğeni' yoksa, $current_username'i (init.php'den) direkt kullanabiliriz)
        $actor_name = htmlspecialchars($current_username ?? 'Biri');
        
        // 2. Kendi kendine beğeni yapmıyorsa bildirim gönder
        if ($owner_id != $current_user_id) {
            
            $notification_message = $actor_name . ", itirafını beğendi.";
            $notification_link = "view_confession.php?id=" . $confession_id; // Yoruma değil, itirafa gitsin

            $notifyStmt = $pdo->prepare(
                "INSERT INTO notifications (user_id, type, message, link) VALUES (:user_id, 'like', :message, :link)"
            );
            $notifyStmt->execute([
                'user_id' => $owner_id, // İtiraf sahibine
                'message' => $notification_message,
                'link' => $notification_link
            ]);
        }
    } catch (Throwable $e) {
        error_log('Yeni Bildirim sistemi hatası (like_confession.php): ' . $e->getMessage());
    }
    // === YENİ BİLDİRİM SİSTEMİ SONU ===
}

// Nihai beğenme durumunu belirle
$liked_now = ($action === 'like');
if ($delta === 0) { 
    try {
        $chk = $pdo->prepare('SELECT 1 FROM post_likes WHERE confession_id = ? AND user_id = ? LIMIT 1');
        $chk->execute([$confession_id, $current_user_id]);
        $liked_now = $chk->fetchColumn() ? true : false;
    } catch (Throwable $e) {
        error_log('Like durumu kontrol hatası: ' . $e->getMessage());
        $liked_now = ($action === 'like');
    }
}

// Başarılı yanıtı gönder
echo json_encode(['success'=>true,'liked'=>$liked_now,'newLikes'=>$newLikes]);
?>