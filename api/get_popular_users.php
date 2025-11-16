<?php
// api/get_popular_users.php - En çok beğeni alan kullanıcıları listeler.

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once '../includes/functions.php';

// Bu API'yi sadece giriş yapmış kullanıcılar görebilir.
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

try {
    // Popülerliği belirlemek için, kullanıcıların anonim olmadan
    // paylaştıkları gönderilerin toplam beğeni sayısını hesaplıyoruz.
    $sql = "
        SELECT 
            username, 
            SUM(likes) as total_likes,
            UPPER(SUBSTR(username, 1, 1)) as avatar_char
        FROM 
            confessions
        WHERE 
            is_anonymous = 0 
            AND status = 'approved'
            AND username != 'Anonim'
        GROUP BY 
            user_id, username
        ORDER BY 
            total_likes DESC
        LIMIT 10
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $popular_users = $stmt->fetchAll();

    echo json_encode(['success' => true, 'users' => $popular_users]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcılar yüklenirken bir veritabanı hatası oluştu.']);
}
?>

