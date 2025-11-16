<?php
// api/add_comment.php - Yeni bir yorumu veritabanına ekler.
// GÜNCELLEME: Moderasyon sistemi eklendi.
// GÜNCELLEME 2: Onaylanan yorumlar için itiraf sahibine 'notifications' tablosuna kayıt ekler.

header('Content-Type: application/json');
require_once '../includes/init.php'; // Oturum ve $pdo
require_once '../includes/functions.php'; // check_for_banned_words()

if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Yorum yapmak için giriş yapmalısınız.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$confession_id = isset($data['confession_id']) ? (int)$data['confession_id'] : 0;
$content = isset($data['comment']) ? trim($data['comment']) : '';
$is_anonymous = isset($data['is_anonymous']) && $data['is_anonymous'] === true;

if (empty($confession_id) || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Eksik bilgi.']);
    exit;
}

$username_to_post = $is_anonymous ? 'Anonim' : $current_username;

// --- YENİ: MODERASYON KONTROLÜ ---
$is_banned = check_for_banned_words($content, $pdo);
$status = $is_banned ? 'pending' : 'approved';
// ----------------------------------

$confession_author_id = null; // Bildirim göndermek için itiraf sahibinin ID'si

try {
    $pdo->beginTransaction();

    // GÜNCELLEME: Sorguya 'status' sütunu eklendi
    $stmt_insert = $pdo->prepare(
        "INSERT INTO comments (confession_id, user_id, username, content, status) VALUES (:confession_id, :user_id, :username, :content, :status)"
    );
    $stmt_insert->execute([
        'confession_id' => $confession_id,
        'user_id' => $current_user_id,
        'username' => $username_to_post,
        'content' => $content,
        'status' => $status // Yeni eklenen durum
    ]);
    $last_comment_id = $pdo->lastInsertId();

    // GÜNCELLEME: Sadece onaylanan yorumlarda sayacı artır
    if ($status === 'approved') {
        $stmt_update = $pdo->prepare("UPDATE confessions SET comments = comments + 1 WHERE id = :confession_id");
        $stmt_update->execute(['confession_id' => $confession_id]);
    }

    $pdo->commit();
    
    // Geriye gönderilecek yorum bilgisini hazırla
    $new_comment_data = [
        'username' => htmlspecialchars($username_to_post),
        'content' => nl2br(htmlspecialchars($content)),
        'time_ago' => 'az önce'
    ];

    // GÜNCELLEME: Duruma göre farklı başarı mesajı gönder
    if ($status === 'pending') {
        echo json_encode([
            'success' => true, 
            'status' => 'pending', 
            'message' => 'Yorumun alındı ve yönetici onayı için bekliyor.'
            // 'comment' anahtarını göndermiyoruz ki JS hemen eklemesin
        ]);
    } else {
         echo json_encode([
            'success' => true, 
            'status' => 'approved',
            'comment' => $new_comment_data,
            'message' => 'Yorumun başarıyla eklendi!'
        ]);
    }
    
    // === YENİ: BİLDİRİM SİSTEMİ TETİKLEYİCİSİ ===
    // (Kullanıcıya yanıt gönderildikten SONRA çalışır, yavaşlatmaz)
    // Sadece onaylanan yorumlar için ve kişi kendi itirafına yorum yapmıyorsa
    if ($status === 'approved') {
        try {
            // 1. İtirafın sahibini bul
            $authorStmt = $pdo->prepare("SELECT user_id FROM confessions WHERE id = :cid LIMIT 1");
            $authorStmt->execute(['cid' => $confession_id]);
            $confession_author_id = $authorStmt->fetchColumn();

            // 2. Kendi kendine yorum yapmıyorsa bildirim gönder
            if ($confession_author_id && $confession_author_id != $current_user_id) {
                
                $notification_message = htmlspecialchars($username_to_post) . ", itirafına yorum yaptı.";
                $notification_link = "view_confession.php?id=" . $confession_id . "#comment-" . $last_comment_id;

                $notifyStmt = $pdo->prepare(
                    "INSERT INTO notifications (user_id, type, message, link) VALUES (:user_id, 'comment', :message, :link)"
                );
                $notifyStmt->execute([
                    'user_id' => $confession_author_id,
                    'message' => $notification_message,
                    'link' => $notification_link
                ]);
            }

        } catch (Exception $e) {
            // Hata olursa ana işlemi etkileme, sadece logla
            error_log("Bildirim oluşturma hatası (add_comment.php): " . $e->getMessage());
        }
    }
    // === BİLDİRİM SİSTEMİ SONU ===


} catch (PDOException $e) {
    $pdo->rollBack();
    // Geliştirme aşamasında hatayı görmek için:
    // echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
}
?>