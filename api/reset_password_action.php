<?php
// api/reset_password_action.php - Geçerli bir token ile yeni şifreyi ayarlar.
// GÜNCELLENDİ: Token doğrulama mantığı düzeltildi.

header('Content-Type: application/json');
require_once '../includes/db.php'; // Veritabanı bağlantısı ($pdo)

$reset_token = $_POST['reset_token'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// --- Doğrulamalar ---
if (empty($reset_token) || !preg_match('/^[a-f0-9]{64}$/i', $reset_token)) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz veya eksik şifre sıfırlama kodu formatı.']);
    exit;
}
if (empty($new_password) || strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Yeni şifre en az 6 karakter olmalıdır.']);
    exit;
}
if ($new_password !== $confirm_password) {
     echo json_encode(['success' => false, 'message' => 'Şifreler eşleşmiyor.']);
    exit;
}

try {
    // 1. Gönderilen token'ın hash'ini al (veritabanındaki ile karşılaştırmak için)
    //    NOT: Doğrudan hash'i saklamadığımız için bu adım aslında gereksiz.
    //    Doğru yöntem: Veritabanından hash'i çekip password_verify kullanmak.

    // 2. Token hash'ine ve süresine göre kullanıcıyı bul
    //    GÜNCELLENMİŞ SORGULAMA: Doğrudan hash'i WHERE içinde arıyoruz.
    $stmt_find = $pdo->prepare("
        SELECT id, reset_token_hash
        FROM users
        WHERE token_expiry > NOW()
          AND reset_token_hash IS NOT NULL
    ");
    $stmt_find->execute();

    $user_id_to_update = null;
    $found_user = null; // Eşleşen kullanıcıyı saklamak için

    // Tüm geçerli token hash'lerini çek ve PHP'de doğrula
    while ($user = $stmt_find->fetch(PDO::FETCH_ASSOC)) {
        // Gelen token ile veritabanındaki hash'i doğrula
        if (password_verify($reset_token, $user['reset_token_hash'])) {
            $user_id_to_update = $user['id'];
            $found_user = $user; // Kullanıcıyı sakla
            break; // Eşleşen kullanıcıyı bulduk, döngüden çık
        }
    }

    // 3. Geçerli bir kullanıcı bulundu mu?
    if (!$user_id_to_update) {
        echo json_encode(['success' => false, 'message' => 'Şifre sıfırlama kodunuz geçersiz veya süresi dolmuş. Lütfen işlemi tekrar başlatın.']);
        exit;
    }

    // --- GEÇERLİ TOKEN BULUNDU ---

    // 4. Yeni şifreyi hashle
    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

    // 5. Kullanıcının şifresini güncelle VE token'ı geçersiz kıl (tekrar kullanılmasın)
    $stmt_update = $pdo->prepare("
        UPDATE users SET
            password = :new_password,
            reset_token_hash = NULL,
            token_expiry = NULL
        WHERE id = :id
    ");
    $update_success = $stmt_update->execute([
        'new_password' => $new_password_hash,
        'id' => $user_id_to_update
    ]);

    if ($update_success) {
        // Başarılı yanıt gönder
        echo json_encode(['success' => true]);
    } else {
        // Güncelleme başarısız olursa hata ver
         echo json_encode(['success' => false, 'message' => 'Şifre güncellenirken bir veritabanı hatası oluştu. (Update başarısız)']);
    }


} catch (PDOException $e) {
    // Geliştirme için detaylı hata loglama
    error_log("Şifre Sıfırlama Hatası (reset_password_action.php): " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Şifre güncellenirken bir veritabanı hatası oluştu.',
        // Geliştirme sırasında hatayı görmek için:
        // 'debug_info' => $e->getMessage()
    ]);
}
?>

