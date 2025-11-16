<?php
// api/get_confessions.php — Akış verileri (latest); time_ago ve is_anonymous eklendi.
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/init.php';
require_once '../includes/functions.php';

try {
    // Oturumdaki kullanıcı (beğenmiş mi kontrolü için)
    $current_user_id = $_SESSION['user_id'] ?? 0;
    $user_param = ($current_user_id && is_numeric($current_user_id)) ? (int)$current_user_id : 0;

    // Sayfalama
    $limit  = isset($_GET['limit'])  ? max(1, (int)$_GET['limit'])  : 20;
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;

    // Temel akış: en yeni gönderiler (HEDİYE BİLGİSİ EKLENDİ)
    $sql = "
        SELECT
            c.id,
            c.user_id,
            c.username,
            c.content,
            c.status,
            c.is_anonymous,
            c.likes,
            c.comments,
            c.created_at,
            CASE WHEN EXISTS (
                SELECT 1 FROM post_likes pl
                 WHERE pl.confession_id = c.id
                   AND pl.user_id = :user_id
            ) THEN 1 ELSE 0 END AS is_liked,
            GROUP_CONCAT(DISTINCT si.name, '::FIELD::', si.icon_svg, '::FIELD::', gt_counts.gift_count SEPARATOR '::RECORD::') AS gifts_data
        FROM confessions c
        LEFT JOIN (
            SELECT confession_id, item_id, COUNT(id) as gift_count
            FROM gift_transactions
            GROUP BY confession_id, item_id
        ) AS gt_counts ON c.id = gt_counts.confession_id
        LEFT JOIN shop_items si ON gt_counts.item_id = si.id AND si.type = 'gift'
        WHERE c.status = 'approved'
        GROUP BY c.id
        ORDER BY c.created_at DESC
        LIMIT :lim OFFSET :off
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', $user_param, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kart şablonunun beklediği alanları tamamla + XSS için güvenli hale getir
    foreach ($rows as &$row) {
        // Zaman metni
        $row['time_ago'] = time_ago($row['created_at']);

        // Güvenli metinler (kartta innerHTML kullanıldığı için)
        $row['content']  = htmlspecialchars($row['content'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $row['username'] = htmlspecialchars($row['username'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Türleri normalize et (JS tarafı bekliyor)
        $row['likes']        = (int)($row['likes'] ?? 0);
        $row['comments']     = (int)($row['comments'] ?? 0);
        $row['is_anonymous'] = (int)($row['is_anonymous'] ?? 0);
        $row['is_liked']     = (int)($row['is_liked'] ?? 0);

        // Hediyeleri işle
        $row['gifts'] = [];
        if (!empty($row['gifts_data'])) {
            $gifts_pairs = explode('::RECORD::', $row['gifts_data']);
            foreach ($gifts_pairs as $pair) {
                $parts = explode('::FIELD::', $pair);
                if (count($parts) === 3) {
                    list($name, $icon_svg, $count) = $parts;
                    $row['gifts'][] = [
                        'gift_name' => htmlspecialchars($name),
                        'gift_image_url' => $icon_svg,
                        'gift_count' => (int)$count,
                    ];
                }
            }
        }
        unset($row['gifts_data']);
    }
    unset($row);

    // Geriye uyumluluk: hem 'confessions' hem 'data' anahtarlarını dön
    $payload = [
        'success'      => true,
        'confessions'  => $rows,
        'data'         => $rows,
        'count'        => count($rows),
        'next_offset'  => $offset + $limit
    ];

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    // error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Sunucu hatası.'], JSON_UNESCAPED_UNICODE);
}
