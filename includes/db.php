<?php
// includes/db.php - Veritabanı bağlantısını kurar.
// .env (env) değişkenlerini önceleyerek config.php'deki sabitleri geriye dönük uyum için yedek olarak kullanır.

// Kurulum yapılmamışsa, kullanıcıyı install.php'ye yönlendir.
if (!file_exists(__DIR__.'/../config.php')) {
    // config.php yoksa env üzerinden devam etmeyi deneyin; yoksa yönlendirin
    if (!getenv('DB_HOST') || !getenv('DB_NAME') || !getenv('DB_USER')) {
        header('Location: install.php');
        exit;
    }
} else {
    require_once __DIR__.'/../config.php';
}

// .env desteği (Apache/PHP-FPM ortam değişkenleri)
$DB_HOST   = getenv('DB_HOST')   ?: (defined('DB_HOST') ? DB_HOST : null);
$DB_NAME   = getenv('DB_NAME')   ?: (defined('DB_NAME') ? DB_NAME : null);
$DB_USER   = getenv('DB_USER')   ?: (defined('DB_USER') ? DB_USER : null);
$DB_PASS   = getenv('DB_PASS')   ?: (defined('DB_PASS') ? DB_PASS : null);
$DB_CHARSET= getenv('DB_CHARSET')?: (defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4');

if (!$DB_HOST || !$DB_NAME || !$DB_USER) {
    die("Veritabanı yapılandırması eksik. Lütfen .env veya config.php ayarlarını kontrol edin.");
}

try {
    $dsn = "mysql:host=" . $DB_HOST . ";dbname=" . $DB_NAME . ";charset=" . $DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    // Üretimde hatayı kullanıcıya açmadan loglayın.
    // error_log("DB bağlantı hatası: " . $e->getMessage());
    die("Veritabanı bağlantısı kurulamadı.");
}
?>
