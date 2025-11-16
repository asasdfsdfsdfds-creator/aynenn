<?php
// api/register_action.php - Yeni kullanıcı kayıt işlemini gerçekleştirir ve kurtarma anahtarı oluşturur.
header('Content-Type: application/json');
require_once '../includes/db.php'; // Veritabanı bağlantısı ($pdo)

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// Temel doğrulamalar
if (strlen($username) < 3) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcı adı en az 3 karakter olmalıdır.']);
    exit;
}
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Şifre en az 6 karakter olmalıdır.']);
    exit;
}

try {
    // Kullanıcı adı zaten var mı diye kontrol et.
    $stmt_check = $pdo->prepare("SELECT 1 FROM users WHERE username = :username");
    $stmt_check->execute(['username' => $username]);
    if ($stmt_check->fetchColumn()) {
        echo json_encode(['success' => false, 'message' => 'Bu kullanıcı adı zaten alınmış.']);
        exit;
    }

    // --- Yeni Kurtarma Anahtarı Oluşturma ---
    $recovery_key = bin2hex(random_bytes(16)); // 32 karakterlik rastgele anahtar
    $recovery_key_hash = password_hash($recovery_key, PASSWORD_DEFAULT); // Anahtarı hashle

    // Şifreyi güvenli bir şekilde hash'le.
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Yeni kullanıcıyı ekle (hashlenmiş kurtarma anahtarı ile birlikte).
    $stmt_insert = $pdo->prepare("INSERT INTO users (username, password, recovery_key_hash) VALUES (:username, :password, :recovery_key_hash)");
    $stmt_insert->execute([
        'username' => $username,
        'password' => $hashed_password,
        'recovery_key_hash' => $recovery_key_hash // Hashlenmiş anahtarı kaydet
    ]);

    // Başarılı yanıtı, orijinal (hashlenmemiş) kurtarma anahtarı ile birlikte gönder.
    echo json_encode([
        'success' => true,
        'message' => 'Kayıt başarılı!',
        'recovery_key' => $recovery_key // Kullanıcıya gösterilecek anahtar
    ]);

} catch (PDOException $e) {
    // error_log("Kayıt veritabanı hatası: " . $e->getMessage()); // Hata loglama
    echo json_encode(['success' => false, 'message' => 'Kayıt sırasında bir veritabanı hatası oluştu.']);
} catch (Exception $e) {
    // error_log("Kurtarma anahtarı oluşturma hatası: " . $e->getMessage()); // random_bytes hatası için
    echo json_encode(['success' => false, 'message' => 'Güvenlik anahtarı oluşturulurken bir hata oluştu.']);
}
?>
