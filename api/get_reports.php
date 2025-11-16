<?php
// api/get_reports.php - Veritabanından bildirilmiş VE onay bekleyen içerikleri listeler.
// GÜNCELLENDİ: Onay bekleyen içerikler ('pending') eklendi.

header('Content-Type: application/json');
require_once '../includes/init.php';
require_once '../includes/functions.php';

// Bu API'yi sadece adminler kullanabilir.
if (!$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

$items = [];

try {
    // --- 1. ONAY BEKLEYEN İTİRAFLARI ÇEK ---
    $stmt_pending_conf = $pdo->prepare("
        SELECT 
            id as content_id, 
            'confession' as content_type, 
            content as content_text, 
            username as content_author, 
            created_at as item_date
        FROM confessions 
        WHERE status = 'pending' 
        ORDER BY created_at ASC -- En eski bekleyenler önce görünsün
    ");
    $stmt_pending_conf->execute();
    while ($row = $stmt_pending_conf->fetch(PDO::FETCH_ASSOC)) {
        $row['item_type'] = 'pending'; // Bu öğenin türünü belirt
        $row['item_date_formatted'] = time_ago($row['item_date']);
        $row['content_text_short'] = htmlspecialchars(mb_substr($row['content_text'], 0, 100)) . '...';
        $row['content_author'] = htmlspecialchars($row['content_author']);
        $items[] = $row;
    }

    // --- 2. ONAY BEKLEYEN YORUMLARI ÇEK ---
    $stmt_pending_comm = $pdo->prepare("
        SELECT 
            co.id as content_id, 
            'comment' as content_type, 
            co.content as content_text, 
            co.username as content_author, 
            co.created_at as item_date,
            co.confession_id -- Yorumun hangi itirafa ait olduğunu bilmek için
        FROM comments co
        WHERE co.status = 'pending' 
        ORDER BY co.created_at ASC
    ");
     $stmt_pending_comm->execute();
    while ($row = $stmt_pending_comm->fetch(PDO::FETCH_ASSOC)) {
        $row['item_type'] = 'pending';
        $row['item_date_formatted'] = time_ago($row['item_date']);
        $row['content_text_short'] = htmlspecialchars(mb_substr($row['content_text'], 0, 100)) . '...';
        $row['content_author'] = htmlspecialchars($row['content_author']);
        $items[] = $row;
    }


    // --- 3. BİLDİRİLEN İÇERİKLERİ ÇEK ---
    $stmt_reports = $pdo->prepare("
        SELECT 
            r.id as report_id,
            r.content_id,
            r.content_type,
            r.created_at as item_date, -- item_date olarak birleştir
            u.username as reporter_username,
            co.confession_id, 
            CASE
                WHEN r.content_type = 'confession' THEN c.content
                WHEN r.content_type = 'comment' THEN co.content
            END as content_text,
            CASE
                WHEN r.content_type = 'confession' THEN c.username
                WHEN r.content_type = 'comment' THEN co.username
            END as content_author
        FROM reports r
        JOIN users u ON r.reporter_user_id = u.id
        LEFT JOIN confessions c ON r.content_type = 'confession' AND r.content_id = c.id
        LEFT JOIN comments co ON r.content_type = 'comment' AND r.content_id = co.id
        WHERE c.id IS NOT NULL OR co.id IS NOT NULL -- İçerik silinmemişse getir
        ORDER BY r.created_at DESC -- En yeni raporlar önce görünsün
    ");
    $stmt_reports->execute();
     while ($row = $stmt_reports->fetch(PDO::FETCH_ASSOC)) {
        // İçerik (itiraf veya yorum) veritabanından silinmişse, bu raporu atla.
        // (WHERE koşulu bunu zaten yapmalı ama garantiye alalım)
        if ($row['content_text'] === null) {
            continue;
        }
        $row['item_type'] = 'reported'; // Bu öğenin türünü belirt
        $row['item_date_formatted'] = time_ago($row['item_date']);
        $row['content_text_short'] = htmlspecialchars(mb_substr($row['content_text'], 0, 100)) . '...';
        $row['reporter_username'] = htmlspecialchars($row['reporter_username']);
        $row['content_author'] = htmlspecialchars($row['content_author']);
        $items[] = $row;
    }
    
    // --- TÜM ÖĞELERİ TARİHE GÖRE SIRALA (En yeni üstte) ---
    // PHP tarafında sıralama yapıyoruz ki karışık liste mantıklı olsun.
    usort($items, function($a, $b) {
        return strtotime($b['item_date']) - strtotime($a['item_date']);
    });

    echo json_encode(['success' => true, 'items' => $items]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>
