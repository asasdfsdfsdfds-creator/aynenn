<?php
// api/duel_handler.php - "Anonim Düello" sayfası için API
// Yorumları alır (GET) veya yeni yorum ekler (POST)

require_once '../includes/init.php';
require_once '../includes/functions.php';

// Çıktı tipini JSON olarak ayarla
header('Content-Type: application/json');

// PDO'nun (veritabanı) yüklü olup olmadığını kontrol et
if (!isset($pdo)) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı bağlantısı kurulamadı.']);
    exit;
}

// === YORUM EKLEME (POST) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Gönderilen JSON verisini al
    $data = json_decode(file_get_contents("php://input"), true);

    // empty() yerine daha net bir kontrol
    if (!isset($data['topic_id']) || $data['topic_id'] === '' || 
        !isset($data['content']) || trim($data['content']) === '') {
        
        echo json_encode(['success' => false, 'message' => 'Konu veya yorum içeriği boş olamaz.']);
        exit;
    }

    // Verileri al ve temizle
    $topic_id = $data['topic_id'];
    $content = htmlspecialchars($data['content']); // XSS koruması
    $side = $data['side'] ?? 'neutral'; // 'agree', 'disagree', veya 'neutral' (AI için)
    
    // Kullanıcı adını belirle
    $username = 'Anonim'; // Varsayılan
    if ($user_is_logged_in && isset($current_username) && !empty($current_username)) {
        $username = $current_username;
    }
    // AI Moderatör yorumu mu?
    if (isset($data['username']) && $data['username'] === 'AI_Moderator') {
        $username = 'AI_Moderator';
    }


    try {
        // Yorumu veritabanına ekle
        $sql = "INSERT INTO duel_comments (topic_id, username, content, side) VALUES (:topic_id, :username, :content, :side)";
        $stmt = $pdo->prepare($sql);
        
        $stmt->bindParam(':topic_id', $topic_id, PDO::PARAM_STR);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->bindParam(':content', $content, PDO::PARAM_STR);
        $stmt->bindParam(':side', $side, PDO::PARAM_STR);
        
        $stmt->execute();

        // Başarılı olursa, tüm güncel yorumları geri döndür
        // (Böylece JavaScript anında listeyi günceller)
        
        // *** GÜNCELLENDİ: Gereksiz 'seconds_ago' kaldırıldı. ***
        $sql_get = "SELECT *
                   FROM duel_comments 
                   WHERE topic_id = :topic_id 
                   ORDER BY created_at ASC";
        $stmt_get = $pdo->prepare($sql_get);
        $stmt_get->bindParam(':topic_id', $topic_id, PDO::PARAM_STR);
        $stmt_get->execute();
        $comments = $stmt_get->fetchAll(PDO::FETCH_ASSOC);

        // *** GÜNCELLENDİ: Doğru 'time_ago' fonksiyonu kullanıldı. ***
        foreach ($comments as &$comment) {
            $comment['time_ago'] = time_ago($comment['created_at']);
        }

        echo json_encode(['success' => true, 'comments' => $comments]);
        exit;

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
        exit;
    }
}

// === YORUMLARI ALMA (GET) ===
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $topic_id = $_GET['topic_id'] ?? '';

    if ($topic_id === '') {
        echo json_encode(['success' => true, 'comments' => []]); // Boş konu, boş liste
        exit;
    }

    try {
        // Belirli bir konunun tüm yorumlarını al
        
        // *** GÜNCELLENDİ: Gereksiz 'seconds_ago' kaldırıldı. ***
        $sql = "SELECT *
                FROM duel_comments 
                WHERE topic_id = :topic_id 
                ORDER BY created_at ASC"; // En eskiden en yeniye
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':topic_id', $topic_id, PDO::PARAM_STR);
        $stmt->execute();
        
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // *** GÜNCELLENDİ: Doğru 'time_ago' fonksiyonu kullanıldı. ***
        foreach ($comments as &$comment) {
            $comment['time_ago'] = time_ago($comment['created_at']);
        }

        echo json_encode(['success' => true, 'comments' => $comments]);
        exit;

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Yorumlar alınırken veritabanı hatası: ' . $e->getMessage()]);
        exit;
    }
}

// Geçersiz istek metodu
echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
?>

