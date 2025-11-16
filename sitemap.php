<?php
// sitemap.php - Dinamik site haritası
// GÜNCELLEME: robots.txt ile çelişen URL'ler (login, register) kaldırıldı.
// GÜNCELLEME: robots.txt'de izni açılan yasal sayfalar (gizlilik, kvkk vb.) eklendi.
// GÜNCELLEME 2: XML namespace (xmlns) format hatası düzeltildi.

// 1. Adım: Çıktı tamponlamasını başlat
ob_start();

// 2. Adım: Gerekli dosyaları çağır
require_once 'includes/init.php';

// 3. Adım: XML göndermeden önce 'init.php' veya 'db.php'den gelen
// istenmeyen boşlukları (tamponu) temizle.
ob_clean();

// 4. Adım: XML başlığını gönder
header('Content-Type: application/xml; charset=utf-8');

// 5. Adım: XML'i yazdırmaya başla
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
// --- KRİTİK HATA DÜZELTMESİ (xmlns formatı) ---
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
// --- DÜZELTME SONU ---

// $base_url'in sonunda / olmadığını varsayarak / ekliyoruz.
$base_url_slash = rtrim($base_url, '/') . '/';

// 1. Statik Sayfalar
// Ana Sayfa
echo "<url>\n";
echo "    <loc>" . htmlspecialchars($base_url_slash) . "</loc>\n";
echo "    <priority>1.0</priority>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "</url>\n";

// Keşfet Sayfası
echo "<url>\n";
echo "    <loc>" . htmlspecialchars($base_url_slash . "kesfet.php") . "</loc>\n";
echo "    <priority>0.8</priority>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "</url>\n";

// duello.php, destek.php ve blog.php
echo "<url>\n";
echo "    <loc>" . htmlspecialchars($base_url_slash . "duello.php") . "</loc>\n";
echo "    <priority>0.7</priority>\n";
echo "    <changefreq>weekly</changefreq>\n";
echo "</url>\n";
echo "<url>\n";
echo "    <loc>" . htmlspecialchars($base_url_slash . "destek.php") . "</loc>\n";
echo "    <priority>0.5</priority>\n";
echo "    <changefreq>monthly</changefreq>\n";
echo "</url>\n";
echo "<url>\n";
echo "    <loc>" . htmlspecialchars($base_url_slash . "blog.php") . "</loc>\n";
echo "    <priority>0.7</priority>\n";
echo "    <changefreq>weekly</changefreq>\n";
echo "</url>\n";

// --- DÜZELTME BAŞLANGICI ---

// YASAL SAYFALARI EKLE (Google'ın Güvenmesi İçin)
// Bu sayfalar robots.txt'de artık engelli DEĞİL.
$legal_pages = [
    'gizlilik-politikasi.php',
    'kullanim-kosullari.php',
    'kvkk-aydinlatma-metni.php',
    'cerez-politikasi.php',
    'kunye.php'
];

foreach ($legal_pages as $page) {
    echo "<url>\n";
    echo "    <loc>" . htmlspecialchars($base_url_slash . $page) . "</loc>\n";
    echo "    <priority>0.2</priority>\n"; // Düşük öncelik, ama taranmalı
    echo "    <changefreq>yearly</changefreq>\n"; // Yılda bir değişir
    echo "</url>\n";
}

// ÇELİŞKİYİ GİDER: login.php ve register.php KALDIRILDI
// Bu sayfalar robots.txt'de engellendiği için site haritasında OLMAMALIDIR.

// --- DÜZELTME SONU ---


// 2. Dinamik İtiraf Sayfaları (view_confession.php)
try {
    // GÜNCELLEME: Sadece 'onaylanmış' (approved) olanları seçtiğinizden emin olun.
    $stmt = $pdo->query("SELECT id FROM confessions WHERE status = 'approved' ORDER BY id DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<url>\n";
        echo "    <loc>" . htmlspecialchars($base_url_slash . "view_confession.php?id=" . $row['id']) . "</loc>\n";
        echo "    <changefreq>weekly</changefreq>\n"; 
        echo "    <priority>0.7</priority>\n";
        echo "</url>\n";
    }
} catch (PDOException $e) { /* Hata olursa sessiz kal */ }

// 3. Dinamik Blog Sayfaları (blog_post.php)
try {
    $stmt = $pdo->query("SELECT id, created_at FROM blog_posts ORDER BY id DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<url>\n";
        echo "    <loc>" . htmlspecialchars($base_url_slash . "blog_post.php?id=" . $row['id']) . "</loc>\n";
        // created_at tarihini W3C formatına çevirip <lastmod> olarak eklemek daha da iyidir
        echo "    <lastmod>" . date('Y-m-d\TH:i:sP', strtotime($row['created_at'])) . "</lastmod>\n";
        echo "    <changefreq>never</changefreq>\n"; // İçerik hiç değişmeyecek
        echo "    <priority>0.8</priority>\n";
        echo "</url>\n";
    }
} catch (PDOException $e) { /* Hata olursa sessiz kal */ }

// XML sonu
echo '</urlset>';

// 6. Adım: Temiz XML'i içeren tamponu gönder
ob_end_flush();
?>