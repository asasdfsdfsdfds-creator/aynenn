<?php
// api/search.php - Veritabanında arama yapar ve sonuçları döndürür.

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once '../includes/functions.php';

$ip_address = $_SERVER['REMOTE_ADDR'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = 10;
$offset = ($page - 1) * $limit;

if (empty($query)) {
    echo json_encode(['success' => true, 'confessions' => []]);
    exit;
}

// FULLTEXT araması için sorguyu hazırla.
$search_query = '+' . str_replace(' ', ' +', $query);

try {
    $sql = "
        SELECT 
            c.*, 
            CASE WHEN pl.ip_address IS NOT NULL THEN 1 ELSE 0 END AS is_liked,
            MATCH(c.username, c.content) AGAINST(:query IN BOOLEAN MODE) as relevance
        FROM confessions c
        LEFT JOIN post_likes pl ON c.id = pl.confession_id AND pl.ip_address = :ip_address
        WHERE MATCH(c.username, c.content) AGAINST(:query IN BOOLEAN MODE)
        ORDER BY relevance DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':ip_address', $ip_address, PDO::PARAM_STR);
    $stmt->bindParam(':query', $search_query, PDO::PARAM_STR);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $confessions = $stmt->fetchAll();

    foreach ($confessions as &$confession) {
        $confession['time_ago'] = time_ago($confession['created_at']);
        $confession['username'] = htmlspecialchars($confession['username']);
        $confession['content'] = htmlspecialchars($confession['content']);
    }

    echo json_encode(['success' => true, 'confessions' => $confessions]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Arama sırasında bir veritabanı hatası oluştu.']);
}
?>
