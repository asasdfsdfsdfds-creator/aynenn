<?php
// includes/functions.php - Sık kullanılan fonksiyonlar.

/**
 * Bir tarih ve saat bilgisini "X zaman önce" formatına çevirir.
 * @param string $datetime Tarih (Y-m-d H:i:s formatında)
 * @return string
 */
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) {
        return 'az önce';
    }
    
    $intervals = array(
        31536000 => 'yıl',
        2592000 => 'ay',
        604800 => 'hafta',
        86400 => 'gün',
        3600 => 'saat',
        60 => 'dakika'
    );

    foreach ($intervals as $secs => $str) {
        $d = $diff / $secs;
        if ($d >= 1) {
            $r = round($d);
            return $r . ' ' . $str . ' önce';
        }
    }
}


/**
 * YENİ FONKSİYON: Otomatik Moderasyon
 * Bir metin içinde yasaklı kelime olup olmadığını kontrol eder.
 * @param string $content Kontrol edilecek metin.
 * @param PDO $pdo Veritabanı bağlantısı.
 * @return bool True (yasaklı kelime bulundu) veya False (temiz).
 */
function check_for_banned_words($content, $pdo) {
    try {
        // Tüm yasaklı kelimeleri veritabanından çek
        // Bu sorgu, veritabanında çok fazla kelime yoksa hızlıdır.
        // Eğer 1000'den fazla kelime olacaksa, bu sorgu optimize edilmelidir.
        $stmt = $pdo->query("SELECT word FROM banned_words");
        $banned_words = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($banned_words)) {
            return false; // Kontrol edilecek yasaklı kelime yoksa, temiz kabul et
        }

        // Metni küçük harfe çevir (büyük/küçük harf duyarsız kontrol için)
        $content_lower = mb_strtolower($content, 'UTF-8');

        foreach ($banned_words as $word) {
            // Kelimeyi de küçük harfe çevir
            $banned_word_lower = mb_strtolower(trim($word), 'UTF-8');
            
            // Eğer metin, yasaklı kelimeyi içeriyorsa
            // strpos() kullanıyoruz çünkü daha hızlıdır.
            if ($banned_word_lower !== '' && strpos($content_lower, $banned_word_lower) !== false) {
                return true; // Yasaklı kelime bulundu
            }
        }

        return false; // Metin temiz

    } catch (PDOException $e) {
        // Veritabanı hatası olursa (örn: tablo bulunamadı),
        // riske atma ve "yasaklı kelime bulundu" gibi davran (veya logla).
        // Şimdilik, hatayı görmezden gelip temiz kabul edelim ki site durmasın.
        // error_log('Yasaklı kelime kontrol hatası: ' . $e->getMessage());
        return false; 
    }
}
?>
