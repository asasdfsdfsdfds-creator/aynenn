<?php
// api/get_by_category.php
// Belirli bir AI kategorisindeki onaylanmış itirafları döndürür.

require_once '../includes/init.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($pdo) || !function_exists('time_ago')) {
    echo json_encode(['success' => false, 'message' => 'Sunucu yapılandırma hatası.']);
    exit;
}

$kategori = trim($_GET['kategori'] ?? '');

if (empty($kategori)) {
    echo json_encode(['success' => true, 'confessions' => []]);
    exit;
}

try {
    // Sadece 'approved' ve kategorisi eşleşenleri al
    $sql = "SELECT c.*, u.username AS user_username 
            FROM confessions c 
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.ai_category = :kategori AND c.status = 'approved' 
            ORDER BY c.created_at DESC
            LIMIT 50"; // (Bir sayfada en fazla 50 göster, gelecekte sayfalama eklenebilir)
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':kategori', $kategori, PDO::PARAM_STR);
    $stmt->execute();
    
    $confessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // time_ago ve beğeni durumunu ekle (index.php'deki API'niz gibi)
    $ip_address = $_SERVER['REMOTE_ADDR'];

    foreach ($confessions as &$confession) {
        $confession['time_ago'] = time_ago($confession['created_at']);
        
        // Beğeni durumu (Bu sorgu N+1 sorununa yol açabilir, ancak düşük trafik için uygundur)
        $likeStmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE confession_id = :conf_id AND ip_address = :ip_address LIMIT 1"); // (Basitleştirilmiş IP kontrolü)
        $likeStmt->execute(['conf_id' => $confession['id'], 'ip_address' => $ip_address]);
        $confession['is_liked'] = $likeStmt->fetch() ? 1 : 0;
        
        // Kullanıcı adını ayarla
        $confession['username'] = ($confession['is_anonymous'] == 1 || empty($confession['user_username'])) 
                                    ? 'Anonim' 
                                    : $confession['user_username'];
    }

    echo json_encode(['success' => true, 'confessions' => $confessions]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>