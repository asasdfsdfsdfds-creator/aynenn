<?php
// api/set_username.php - Kullanıcının seçtiği rumuzu veritabanına kaydeder.

header('Content-Type: application/json');

require_once '../includes/db.php';

// Token'ı cookie'den al (init.php'yi çağırmıyoruz çünkü o zaten cookie'yi set ediyor).
$user_token = isset($_COOKIE['user_token']) ? $_COOKIE['user_token'] : '';

$data = json_decode(file_get_contents('php://input'), true);
$username = isset($data['username']) ? trim($data['username']) : '';

if (empty($user_token) || empty($username)) {
    echo json_encode(['success' => false, 'message' => 'Eksik bilgi.']);
    exit;
}

try {
    // Önce bu rumuzun başkası tarafından alınıp alınmadığını tekrar kontrol et.
    $stmt_check = $pdo->prepare("SELECT 1 FROM users WHERE username = :username");
    $stmt_check->execute(['username' => $username]);
    if ($stmt_check->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Bu rumuz tam şu an başkası tarafından alındı.']);
        exit;
    }

    // Kullanıcıyı ve rumuzunu veritabanına ekle.
    $stmt = $pdo->prepare("INSERT INTO users (user_token, username) VALUES (:user_token, :username)");
    $stmt->execute(['user_token' => $user_token, 'username' => $username]);

    echo json_encode(['success' => true, 'message' => 'Rumuz başarıyla kaydedildi.']);

} catch (PDOException $e) {
    // 1062 hata kodu, UNIQUE kısıtlaması ihlali demektir (aynı token veya rumuz).
    if ($e->errorInfo[1] == 1062) {
        echo json_encode(['success' => false, 'message' => 'Bu rumuz zaten kullanımda.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Veritabanı hatası.']);
    }
}
?>

