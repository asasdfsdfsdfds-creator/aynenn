<?php
// api/verify_recovery_key.php - Kullanıcı adı ve kurtarma anahtarını doğrular,
// başarılı ise tek kullanımlık şifre sıfırlama anahtarı oluşturur.

header('Content-Type: application/json');
require_once '../includes/db.php'; // Veritabanı bağlantısı ($pdo)

session_start(); // Session kullanmayacağız ama güvenlik için başlatılabilir.

$username = $_POST['username'] ?? '';
$recovery_key = $_POST['recovery_key'] ?? '';

if (empty($username) || empty($recovery_key)) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcı adı ve kurtarma anahtarı gereklidir.']);
    exit;
}

// Güvenlik: Kurtarma anahtarının beklenen formatta olduğunu kontrol et (32 hex karakter)
if (!preg_match('/^[a-f0-9]{32}$/', $recovery_key)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kurtarma anahtarı formatı.']);
    exit;
}

try {
    // 1. Kullanıcıyı ve kurtarma anahtarı hash'ini al
    $stmt_user = $pdo->prepare("SELECT id, recovery_key_hash FROM users WHERE username = :username");
    $stmt_user->execute(['username' => $username]);
    $user = $stmt_user->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı.']);
        exit;
    }

    if (empty($user['recovery_key_hash'])) {
         echo json_encode(['success' => false, 'message' => 'Bu kullanıcı için kurtarma anahtarı ayarlanmamış.']);
        exit;
    }

    // 2. Girilen kurtarma anahtarını veritabanındaki hash ile karşılaştır
    if (!password_verify($recovery_key, $user['recovery_key_hash'])) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz kurtarma anahtarı.']);
        exit;
    }

    // 3. Kurtarma anahtarı doğruysa, tek kullanımlık şifre sıfırlama anahtarı oluştur
    $reset_token = bin2hex(random_bytes(32)); // 64 karakterlik token
    $reset_token_hash = password_hash($reset_token, PASSWORD_DEFAULT);
    $token_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes')); // 15 dakika geçerli

    // 4. Şifre sıfırlama anahtarını ve son kullanma tarihini veritabanına kaydet
    $stmt_update = $pdo->prepare("UPDATE users SET reset_token_hash = :token_hash, token_expiry = :expiry WHERE id = :user_id");
    $stmt_update->execute([
        'token_hash' => $reset_token_hash,
        'expiry' => $token_expiry,
        'user_id' => $user['id']
    ]);

    // 5. Başarılı yanıtı ve hash'lenmemiş token'ı geri gönder
    echo json_encode(['success' => true, 'reset_token' => $reset_token]);

} catch (PDOException $e) {
    // Veritabanı hatası oluşursa, detaylı bilgiyle birlikte hata mesajı gönder
    error_log("Verify Recovery Key Error: " . $e->getMessage()); // Sunucu loglarına yazdır
    echo json_encode([
        'success' => false,
        'message' => 'Şifre sıfırlama anahtarı oluşturulurken bir veritabanı hatası oluştu.',
        'debug_info' => $e->getMessage() // HATA AYIKLAMA İÇİN
    ]);
}
?>

