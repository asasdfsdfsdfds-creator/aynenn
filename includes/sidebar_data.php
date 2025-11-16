<?php
// includes/sidebar_data.php
// Kenar çubuğu için tüm verileri çeker.
// index.php tarafından çağrılır.
// GÜNCELLEME: En Yeni Üyeler eklendi.

// Hata durumunda bile sitenin çökmemesi için varsayılan boş değerler
$stats = ['new_confessions' => 0, 'new_comments' => 0, 'total_users' => 0, 'total_confessions' => 0];
$popular_confessions = [];
$active_confessions = [];
$popular_users = [];
$newest_users = []; // YENİ: En yeni üyeler için boş dizi

try {
    if (isset($pdo)) {
        // 1. İstatistikler (Tümü ve Son 24 Saat)
        $stmt_stats = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM confessions WHERE created_at >= NOW() - INTERVAL 1 DAY AND status = 'approved') AS new_confessions,
                (SELECT COUNT(*) FROM comments WHERE created_at >= NOW() - INTERVAL 1 DAY AND status = 'approved') AS new_comments,
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM confessions WHERE status = 'approved') AS total_confessions
        ");
        $stmt_stats->execute();
        $stats_result = $stmt_stats->fetch(PDO::FETCH_ASSOC);
        if ($stats_result) {
            $stats['new_confessions'] = $stats_result['new_confessions'];
            $stats['new_comments'] = $stats_result['new_comments'];
            $stats['total_users'] = $stats_result['total_users'];
            $stats['total_confessions'] = $stats_result['total_confessions'];
        }

        // 2. En Çok Beğenilenler (Son 7 Gün)
        $stmt_popular = $pdo->prepare("
            SELECT
                c.id,
                LEFT(c.content, 60) AS content_short,
                c.likes AS likes_count
            FROM confessions c
            WHERE c.status = 'approved' AND c.created_at >= NOW() - INTERVAL 7 DAY AND c.likes > 0
            ORDER BY likes_count DESC, c.created_at DESC
            LIMIT 3
        ");
        $stmt_popular->execute();
        $popular_confessions = $stmt_popular->fetchAll(PDO::FETCH_ASSOC);

        // 3. Aktif Tartışmalar (En Son Yorum Alanlar)
        $stmt_active = $pdo->prepare("
            SELECT
                c.id,
                LEFT(c.content, 60) AS content_short,
                MAX(co.created_at) AS last_comment_time
            FROM confessions c
            JOIN comments co ON c.id = co.confession_id
            WHERE c.status = 'approved' AND co.status = 'approved'
            GROUP BY c.id, c.content
            ORDER BY last_comment_time DESC
            LIMIT 3
        ");
        $stmt_active->execute();
        $active_confessions = $stmt_active->fetchAll(PDO::FETCH_ASSOC);

        // 4. Popüler Kullanıcılar
        $stmt_pop_users = $pdo->prepare("
            SELECT
                username,
                SUM(likes) as total_likes
            FROM
                confessions
            WHERE
                is_anonymous = 0
                AND status = 'approved'
                AND username != 'Anonim' AND user_id IS NOT NULL
            GROUP BY
                user_id, username
            HAVING
                total_likes > 0
            ORDER BY
                total_likes DESC
            LIMIT 5
        ");
        $stmt_pop_users->execute();
        $popular_users = $stmt_pop_users->fetchAll(PDO::FETCH_ASSOC);

        // 5. YENİ: En Yeni Üyeler
        // Anonim olmayan ve kullanıcı adı 'Anonim' olmayan en son 5 kullanıcıyı çek
        $stmt_newest_users = $pdo->prepare("
            SELECT
                username,
                created_at
            FROM
                users
            WHERE
                username IS NOT NULL AND username != 'Anonim' AND password IS NOT NULL
            ORDER BY
                created_at DESC
            LIMIT 5
        ");
        $stmt_newest_users->execute();
        $newest_users = $stmt_newest_users->fetchAll(PDO::FETCH_ASSOC);


    }
} catch (PDOException $e) {
    // Veritabanı hatası olursa, kenar çubuğu boş görünür ama site çökmez.
    error_log("Sidebar Veri Hatası: " . $e->getMessage());
}
?>
