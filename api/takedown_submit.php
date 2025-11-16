<?php
// api/takedown_submit.php — İçerik kaldırma talebi kaydı + yönlendirme
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    $confession_id = isset($_POST['confession_id']) ? (int)$_POST['confession_id'] : 0;
    $content_url   = trim((string)($_POST['content_url'] ?? ''));
    $reason        = trim((string)($_POST['reason'] ?? ''));
    $detail        = trim((string)($_POST['detail'] ?? ''));

    if ($confession_id <= 0 && $content_url === '') {
        throw new InvalidArgumentException('İtiraf ID veya içerik bağlantısı zorunludur.');
    }

    // "takedown" türünde rapor
    $content_id   = $confession_id > 0 ? $confession_id : 0;
    $content_type = 'takedown';
    $report_id = create_report($pdo, $content_id, $content_type, (int)($userId ?? 0));

    // takedown detaylarını meta tabloya yaz
    try {
        $st = $pdo->prepare("INSERT INTO takedown_meta (report_id, reason, detail, content_url, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
        $st->execute([$report_id, $reason, $detail, $content_url]);
    } catch (Throwable $e) { /* tablo yoksa atla */ }

    // Admin log (opsiyonel)
    try {
        $stmt = $pdo->prepare("INSERT INTO admin_actions (action, user_id, details, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
        $details = json_encode(['takedown'=>true, 'report_id'=>$report_id, 'reason'=>$reason, 'detail'=>$detail, 'url'=>$content_url, 'confession_id'=>$confession_id], JSON_UNESCAPED_UNICODE);
        $stmt->execute(['takedown_notice', (int)($userId ?? 0), $details]);
    } catch (Throwable $e) {}

    // HTML formdan gelindiyse Raporlar'a yönlendir
    header('Location: /reports.php?tab=takedown');
    exit;

} catch (Throwable $e) {
    http_response_code(400);
    echo '<!doctype html><meta charset="utf-8"><p>İşlem yapılamadı.</p>';
}
