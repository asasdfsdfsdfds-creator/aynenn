<?php
// api/vote_kapisma.php - Kapışma oyunu kaydeder
// GÜNCELLEME: JavaScript'e 'toast' gösterebilmesi için kazanılan karmayı yanıt olarak döner.
header('Content-Type: application/json');
require_once '../includes/init.php';

$data = json_decode(file_get_contents('php://input'), true);
$winner_id = isset($data['winner_id']) ? (int)$data['winner_id'] : 0;
$karma_to_add = 0; // Başlangıçta 0

if ($winner_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz ID', 'karma_earned' => 0]);
    exit;
}

try {
    // Kazananın 'duel_wins' sayısını 1 artır
    $stmt = $pdo->prepare("UPDATE confessions SET duel_wins = duel_wins + 1 WHERE id = ?");
    $stmt->execute([$winner_id]);

    // Oy verene de ödül (1 Karma)
    if ($user_is_logged_in) {
        $karma_to_add = 1; // 1 karma kazanıldı
        $karmaStmt = $pdo->prepare("UPDATE users SET karma = karma + :karma WHERE id = :id");
        $karmaStmt->execute([
            'karma' => $karma_to_add,
            'id' => $current_user_id
        ]);
    }

    // YENİ: Kazanılan karmayı JavaScript'e bildir
    echo json_encode(['success' => true, 'karma_earned' => $karma_to_add]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Kayıt hatası', 'karma_earned' => 0]);
}
?>