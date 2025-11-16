<?php
// api/moderate_content.php - Yöneticinin bildirilmiş veya onay bekleyen içeriği yönetmesini sağlar.
// GÜNCELLENDİ: Onaylama ('approve_content') ve reddetme ('reject_content') eklendi.

header('Content-Type: application/json');
require_once '../includes/init.php';

if (!$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Yetkisiz erişim.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Gelen verileri al
$action = isset($data['action']) ? $data['action'] : '';
$report_id = isset($data['report_id']) ? (int)$data['report_id'] : null; // Bildirimler için
$content_id = isset($data['content_id']) ? (int)$data['content_id'] : null; // Onay bekleyenler için
$content_type = isset($data['content_type']) ? $data['content_type'] : null; // Onay bekleyenler için

// Gerekli parametre kontrolleri
$valid_actions = ['delete_content', 'dismiss_report', 'approve_content', 'reject_content'];
if (empty($action) || !in_array($action, $valid_actions)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz eylem.']);
    exit;
}
// Bildirimle ilgili işlemlerde report_id zorunlu
if (($action === 'delete_content' || $action === 'dismiss_report') && empty($report_id)) {
     echo json_encode(['success' => false, 'message' => 'Rapor ID eksik.']);
    exit;
}
// Onaylama/Reddetme işlemlerinde content_id ve content_type zorunlu
if (($action === 'approve_content' || $action === 'reject_content') && (empty($content_id) || empty($content_type))) {
     echo json_encode(['success' => false, 'message' => 'İçerik ID veya türü eksik.']);
    exit;
}


try {
    $pdo->beginTransaction();

    // --- BİLDİRİLEN İÇERİK İŞLEMLERİ ---
    if ($action === 'delete_content' || $action === 'dismiss_report') {
        // Önce raporun detaylarını al (içerik ID ve türünü öğrenmek için)
        $stmt_get_report = $pdo->prepare("SELECT content_id, content_type FROM reports WHERE id = :report_id");
        $stmt_get_report->execute(['report_id' => $report_id]);
        $report = $stmt_get_report->fetch();

        if (!$report) {
            throw new Exception("Rapor bulunamadı.");
        }
        $reported_content_id = $report['content_id'];
        $reported_content_type = $report['content_type'];

        if ($action === 'delete_content') {
            // İlgili içeriği (itiraf veya yorum) sil.
            if ($reported_content_type === 'confession') {
                $stmt_delete = $pdo->prepare("DELETE FROM confessions WHERE id = :id");
                $stmt_delete->execute(['id' => $reported_content_id]);
            } elseif ($reported_content_type === 'comment') {
                // Yorumu silmeden önce ait olduğu itirafın yorum sayacını düşür.
                $stmt_update = $pdo->prepare("UPDATE confessions SET comments = GREATEST(0, comments - 1) WHERE id = (SELECT confession_id FROM comments WHERE id = :id)");
                $stmt_update->execute(['id' => $reported_content_id]);

                $stmt_delete = $pdo->prepare("DELETE FROM comments WHERE id = :id");
                $stmt_delete->execute(['id' => $reported_content_id]);
            }
            // İçerik silindiği için, bu içeriğe ait TÜM raporları temizle.
            $stmt_clear_reports = $pdo->prepare("DELETE FROM reports WHERE content_id = :content_id AND content_type = :content_type");
            $stmt_clear_reports->execute(['content_id' => $reported_content_id, 'content_type' => $reported_content_type]);

        } elseif ($action === 'dismiss_report') {
            // Sadece bu tek raporu sil.
            $stmt_dismiss = $pdo->prepare("DELETE FROM reports WHERE id = :report_id");
            $stmt_dismiss->execute(['report_id' => $report_id]);
        }
    }

    // --- ONAY BEKLEYEN İÇERİK İŞLEMLERİ ---
    elseif ($action === 'approve_content') {
        // İçeriğin durumunu 'approved' yap.
        if ($content_type === 'confession') {
            $stmt_approve = $pdo->prepare("UPDATE confessions SET status = 'approved' WHERE id = :id AND status = 'pending'");
            $stmt_approve->execute(['id' => $content_id]);
        } elseif ($content_type === 'comment') {
            $stmt_approve = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = :id AND status = 'pending'");
            $stmt_approve->execute(['id' => $content_id]);

            // Yorum onaylandığı için ait olduğu itirafın yorum sayacını artır.
            $stmt_update_count = $pdo->prepare("UPDATE confessions SET comments = comments + 1 WHERE id = (SELECT confession_id FROM comments WHERE id = :id)");
            $stmt_update_count->execute(['id' => $content_id]);
        }
    }
    elseif ($action === 'reject_content') {
        // İçeriği kalıcı olarak sil (reddetmek = silmek).
        if ($content_type === 'confession') {
            $stmt_delete = $pdo->prepare("DELETE FROM confessions WHERE id = :id AND status = 'pending'");
            $stmt_delete->execute(['id' => $content_id]);
        } elseif ($content_type === 'comment') {
            $stmt_delete = $pdo->prepare("DELETE FROM comments WHERE id = :id AND status = 'pending'");
            $stmt_delete->execute(['id' => $content_id]);
            // Not: Yorum sayacı zaten artmamıştı, düşürmeye gerek yok.
        }
         // İçerik reddedildiği/silindiği için, bu içeriğe ait TÜM raporları da (varsa) temizle.
        $stmt_clear_reports = $pdo->prepare("DELETE FROM reports WHERE content_id = :content_id AND content_type = :content_type");
        $stmt_clear_reports->execute(['content_id' => $content_id, 'content_type' => $content_type]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
