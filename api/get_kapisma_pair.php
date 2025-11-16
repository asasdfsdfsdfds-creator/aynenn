<?php
// api/get_kapisma_pair.php - Rastgele 2 itiraf getirir
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/init.php';
require_once '../includes/functions.php';

try {
    // Rastgele 2 onaylanmış itiraf seç
    $stmt = $pdo->query("
        SELECT id, content, username, is_anonymous, created_at, ai_category 
        FROM confessions 
        WHERE status = 'approved' 
        ORDER BY RAND() 
        LIMIT 2
    ");
    
    $pair = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($pair) < 2) {
        echo json_encode(['success' => false, 'message' => 'Yeterli itiraf yok.']);
        exit;
    }

    foreach ($pair as &$p) {
        $p['time_ago'] = time_ago($p['created_at']);
        $p['content'] = htmlspecialchars($p['content'], ENT_QUOTES, 'UTF-8');
        // Kartlara sığması için çok uzun metinleri kısalt
        if (mb_strlen($p['content']) > 300) {
            $p['content'] = mb_substr($p['content'], 0, 297) . '...';
        }
    }

    echo json_encode(['success' => true, 'pair' => $pair]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
}
?>