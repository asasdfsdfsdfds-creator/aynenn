<?php
// includes/init.php - TEMEL AYAR DOSYASI
// Hem kullanıcı oturumunu yönetir, "Beni Hatırla"yı kontrol eder, hem de SEO için temel değişkenleri ayarlar.
// GÜNCELLEME: Çevrimiçi kullanıcı sistemini beslemek için "last_seen" (son görülme) güncelleyici eklendi.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    require_once __DIR__ . '/db.php'; // Veritabanı bağlantısı ($pdo)
} catch (Exception $e) {
    die("Veritabanı yüklenirken kritik bir hata oluştu: " . $e->getMessage());
}

// --- Sitenizin Ana Adresi (SEO için Gerekli) ---
$base_url = getenv('BASE_URL') ?: 'https://www.aynenn.com';

// --- Varsayılan SEO Ayarları ---
$page_title_default = 'Aynenn - İçini Dök, Rahatla!';
$meta_description_default = 'Anonim olarak itiraflarını paylaş, diğer insanların sırlarını keşfet. Aynenn, Türkiye\'nin en dürüst itiraf platformu.';

// --- Kullanıcı ve Admin Kontrolü (Başlangıç Değerleri) ---
$user_is_logged_in = false;
$current_user_id = null;
$current_username = null;
$is_admin = false;

// --- 1. ADIM: Normal Oturum (Session) Kontrolü ---
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = :id");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $user_is_logged_in = true;
            $current_user_id = $user['id'];
            $current_username = $user['username'];
            $is_admin = ($user['role'] === 'admin');
        } else {
            // Veritabanında kullanıcı bulunamazsa oturumu temizle.
            session_unset();
            session_destroy();
            // Ve "Beni Hatırla" çerezini de temizle (varsa)
            setcookie('remember_me', '', time() - 3600, "/", "", isset($_SERVER['HTTPS']), true);
        }
    } catch (PDOException $e) {
        error_log("init.php Session User Check Error: " . $e->getMessage());
        // Hata durumunda güvenli tarafta kal, çıkış yapmış say
        session_unset();
        session_destroy();
        setcookie('remember_me', '', time() - 3600, "/", "", isset($_SERVER['HTTPS']), true);
    }
}

// --- 2. ADIM: "Beni Hatırla" Çerez (Cookie) Kontrolü ---
// Eğer kullanıcı normal oturumla giriş yapmamışsa VE "Beni Hatırla" çerezi varsa:
if (!$user_is_logged_in && isset($_COOKIE['remember_me'])) {
    list($user_id_from_cookie, $token_from_cookie) = explode(':', $_COOKIE['remember_me'], 2);

    if ($user_id_from_cookie && $token_from_cookie) {
        try {
            // Çerezdeki ID'ye sahip kullanıcıyı ve token bilgilerini veritabanından çek
            $stmt = $pdo->prepare("SELECT id, username, role, remember_token, token_expiry FROM users WHERE id = :id");
            $stmt->execute(['id' => $user_id_from_cookie]);
            $user_from_db = $stmt->fetch(PDO::FETCH_ASSOC);

            // Kullanıcı bulunduysa, token'ı varsa ve süresi dolmadıysa VE token eşleşiyorsa
            if ($user_from_db &&
                !empty($user_from_db['remember_token']) &&
                !empty($user_from_db['token_expiry']) &&
                strtotime($user_from_db['token_expiry']) > time() &&
                password_verify($token_from_cookie, $user_from_db['remember_token']) // Hashlenmiş token ile karşılaştır
            ) {
                // --- Başarılı Otomatik Giriş ---
                session_regenerate_id(true); // Yeni oturum ID'si oluştur
                $_SESSION['user_id'] = $user_from_db['id'];
                $_SESSION['username'] = $user_from_db['username'];
                $_SESSION['is_admin'] = ($user_from_db['role'] === 'admin');

                // Bu scriptin geri kalanının kullanıcıyı giriş yapmış görmesi için değişkenleri güncelle
                $user_is_logged_in = true;
                $current_user_id = $user_from_db['id'];
                $current_username = $user_from_db['username'];
                $is_admin = ($user_from_db['role'] === 'admin');
                /* BAN_CHECK_UNIFIED */
                try {
                    $now = new DateTime('now');
                    if (!empty($user_from_db['ban_until'])) {
                        $until = new DateTime($user_from_db['ban_until']);
                        if ($until > $now) {
                            // süreli ban aktif
                            session_unset(); session_destroy();
                            setcookie('remember_me','', time()-3600, '/', '', isset($_SERVER['HTTPS']), true);
                            $user_is_logged_in = false; $is_admin = false; $current_user_id = null; $current_username = null;
                            header('Location: /'); exit;
                        }
                    }
                    if ((int)$user_from_db['is_banned'] === 1) {
                        session_unset(); session_destroy();
                        setcookie('remember_me','', time()-3600, '/', '', isset($_SERVER['HTTPS']), true);
                        $user_is_logged_in = false; $is_admin = false; $current_user_id = null; $current_username = null;
                        header('Location: /'); exit;
                    }
                } catch (Throwable $____e) { /* ignore */ }

                if (!empty($user_from_db['ban_until'])) {
                    $now = new DateTime('now'); $until = new DateTime($user_from_db['ban_until']);
                    if ($until > $now) {
                        session_unset(); session_destroy();
                        setcookie('remember_me','', time()-3600, '/', '', isset($_SERVER['HTTPS']), true);
                        $user_is_logged_in = false; $is_admin = false; $current_user_id = null; $current_username = null;
                        header('Location: /'); exit;
                    }
                }

                // Güvenlik: Her otomatik girişte token'ı yenilemek isteyebilirsin (isteğe bağlı)
                // $new_token = bin2hex(random_bytes(32));
                // $new_expiry = date('Y-m-d H:i:s', time() + (86400 * 30));
                // $updateStmt = $pdo->prepare("UPDATE users SET remember_token = :token, token_expiry = :expiry WHERE id = :id");
                // $updateStmt->execute(['token' => password_hash($new_token, PASSWORD_DEFAULT), 'expiry' => $new_expiry, 'id' => $user_from_db['id']]);
                // $new_cookie_value = $user_from_db['id'] . ':' . $new_token;
                // setcookie('remember_me', $new_cookie_value, time() + (86400 * 30), "/", "", isset($_SERVER['HTTPS']), true);

            } else {
                // Geçersiz veya süresi dolmuş token durumu
                // Tarayıcıdaki çerezi temizle
                setcookie('remember_me', '', time() - 3600, "/", "", isset($_SERVER['HTTPS']), true);
                // Veritabanındaki token'ı temizle (eğer kullanıcı hala varsa)
                if ($user_from_db) {
                    $updateStmt = $pdo->prepare("UPDATE users SET remember_token = NULL, token_expiry = NULL WHERE id = :id");
                    $updateStmt->execute(['id' => $user_id_from_cookie]);
                }
            }
        } catch (PDOException $e) {
            error_log("init.php Remember Me Check Error: " . $e->getMessage());
            // Hata durumunda çerezi temizle
            setcookie('remember_me', '', time() - 3600, "/", "", isset($_SERVER['HTTPS']), true);
        }
    } else {
        // Çerez formatı bozuksa temizle
        setcookie('remember_me', '', time() - 3600, "/", "", isset($_SERVER['HTTPS']), true);
    }
}


// === YENİ: ÇEVRİMİÇİ KULLANICI İZLEYİCİ ===
//
// Bu blok, giriş yapmış her kullanıcının 'last_seen' zaman damgasını
// her sayfa yüklemesinde günceller.
//
if ($user_is_logged_in && isset($current_user_id) && $pdo) {
    try {
        // Kullanıcının son görülme zamanını 'ŞİMDİ' olarak güncelle
        $stmt = $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
        $stmt->execute([$current_user_id]);
    } catch (PDOException $e) {
        // Hata olursa sessiz kal, sayfanın çökmesini engelle
        // (İsteğe bağlı: error_log($e->getMessage());)
        error_log("Failed to update last_seen for user $current_user_id: " . $e->getMessage());
    }
}
// === İZLEYİCİ SONU ===


// --- Aktif Sayfa Adı (footer.php'deki menü için) ---
// Bu kod artık kullanıcı giriş yapmış olsa da olmasa da doğru çalışacak
$page_name = basename($_SERVER['PHP_SELF']);

?>