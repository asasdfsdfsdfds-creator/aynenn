<?php
// kategori.php - Belirli bir AI kategorisindeki itirafları listeler
// GÜNCELLEME: Sayfa, 'footer.php'ye bağımlı kalmamak için
// JavaScript (API) yerine sunucu tarafında (PHP) render edilecek.
// GÜNCELLEME 2: Tasarım, kategoriye özel bir "Hero" alanı ile iyileştirildi.

require_once 'includes/init.php';
require_once 'includes/functions.php';

// Kategoriyi URL'den al
$kategori = filter_input(INPUT_GET, 'ad', FILTER_SANITIZE_STRING);

if (!$kategori) {
    header('Location: index.php'); // Kategori yoksa ana sayfaya at
    exit;
}

// === YENİ: Kategori Açıklamaları ve İkonları ===
$kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>'; // Varsayılan: Etiket ikonu
$kategori_desc = "Bu kategoride paylaşılan tüm anonim itiraflar."; // Varsayılan açıklama

// Ana kategoriler için özel açıklamalar ve ikonlar
switch (strtolower($kategori)) {
    case 'aşk':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 010 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>';
        $kategori_desc = "Kalp kırıklıkları, platonik sevdalar, mutlu anlar ve karmaşık ilişkiler üzerine paylaşılanlar.";
        break;
    case 'aile':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>';
        $kategori_desc = "Aile sırları, ebeveynlerle yaşananlar ve ev hayatına dair iç dökülenler.";
        break;
    case 'iş hayatı':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>';
        $kategori_desc = "Ofis dramaları, patronlarla yaşananlar ve kariyer yolculuğundaki itiraflar.";
        break;
    case 'pişmanlık':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0019 16V8a1 1 0 00-1.6-.8l-5.334 4zM4.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0011 16V8a1 1 0 00-1.6-.8l-5.334 4z"></path></svg>';
        $kategori_desc = "'Keşke' ile başlayan, geçmişe dönük hesaplaşmalar ve ders alınan anlar.";
        break;
    case 'okul':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>';
        $kategori_desc = "Lise koridorlarından üniversite anılarına, öğrencilik hayatına dair sırlar.";
        break;
    case 'komik':
        $kategori_icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
        $kategori_desc = "Hayatın absürt anları, gülünç tesadüfler ve komik talihsizlikler.";
        break;
}
// === YENİ BÖLÜM SONU ===


// === 1. VERİLERİ ÇEK (API/get_by_category.php'den taşındı) ===
$confessions = [];
try {
    $sql = "SELECT c.*, u.username AS user_username, u.role AS user_role 
            FROM confessions c 
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.ai_category = :kategori AND c.status = 'approved' 
            ORDER BY c.created_at DESC
            LIMIT 50";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':kategori', $kategori, PDO::PARAM_STR);
    $stmt->execute();
    
    $confessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // time_ago ve beğeni durumunu ekle
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $current_user_id = $user_is_logged_in ? $current_user_id : null;

    foreach ($confessions as &$confession) {
        $confession['time_ago'] = time_ago($confession['created_at']);
        
        // Beğeni durumu (Daha optimize bir sorgu)
        $like_check_sql = $user_is_logged_in
            ? "(user_id = :user_or_ip_value)"
            : "(user_id IS NULL AND ip_address = :user_or_ip_value)";
        $like_check_value = $user_is_logged_in ? $current_user_id : $ip_address;

        $likeStmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE confession_id = :conf_id AND $like_check_sql LIMIT 1");
        $likeStmt->execute(['conf_id' => $confession['id'], 'user_or_ip_value' => $like_check_value]);
        $confession['is_liked'] = $likeStmt->fetch() ? 1 : 0;
        
        $confession['username'] = ($confession['is_anonymous'] == 1 || empty($confession['user_username'])) 
                                    ? 'Anonim' 
                                    : $confession['user_username'];
    }
    unset($confession); // Referansı temizle

} catch (PDOException $e) {
    // Hata olursa (örn: $pdo yoksa), $confessions boş kalacak
    error_log("Kategori sayfası veritabanı hatası: " . $e->getMessage());
}
$total_confessions = count($confessions); // Toplam sayıyı al
// === VERİ ÇEKME BİTTİ ===


// --- Sayfa Yüklemesi ---
$page_title = htmlspecialchars($kategori) . " İtirafları - Aynenn.com";
$meta_description = htmlspecialchars($kategori_desc); // Meta açıklamasını da yeni açıklama ile güncelledik
$canonical_url = ($base_url ?? '') . '/kategori.php?ad=' . urlencode($kategori);

include 'templates/header.php';
include 'templates/main_header.php';

// Avatar fonksiyonunun 'sidebar.php' veya 'functions.php'de yüklendiğini varsayıyoruz.
if (!function_exists('getAvatarStyle')) {
    $avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];
    function getAvatarStyle($username) {
        global $avatarStyles;
        if (!$username || strtolower($username) === 'anonim') return 'pixel-art';
        $hash = 0; for ($i = 0; $i < strlen($username); $i++) { $char = ord($username[$i]); $hash = (($hash << 5) - $hash) + $char; $hash = $hash & $hash; }
        $index = abs($hash % (count($avatarStyles) - 1)) + 1;
        return $avatarStyles[$index];
    }
}
?>

<!-- === ANA İÇERİK BAŞLANGICI === -->
<main class="container mx-auto px-4 py-8 max-w-4xl">

    <!-- YENİ: ŞIK KATEGORİ BAŞLIĞI (HERO) -->
    <div class="mb-8 p-6 sm:p-8 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-2xl shadow-xl">
        <div class="flex items-center space-x-3">
            <span class="bg-white/20 p-2 rounded-full">
                <?php echo $kategori_icon; // SVG icon ?>
            </span>
            <h1 class="text-3xl sm:text-4xl font-bold">
                Kategori: <?php echo htmlspecialchars($kategori); ?>
            </h1>
        </div>
        <p class="text-lg text-purple-100 mt-4"><?php echo htmlspecialchars($kategori_desc); ?></p>
        <p class="text-sm text-purple-200 mt-4 pt-4 border-t border-white/20">
            Bu kategoride toplam **<?php echo $total_confessions; ?>** onaylanmış itiraf bulundu.
        </p>
    </div>
    <!-- YENİ BAŞLIK SONU -->
    

    <!-- 
    ============================================================
    SONUÇLARIN GÖSTERİLECEĞİ ALAN (PHP ile Dolduruldu)
    ============================================================
    -->
    <div id="confession-grid" class="space-y-4 md:space-y-6">
        
        <?php if (empty($confessions)): ?>
            <!-- Hiç itiraf bulunamadıysa -->
            <div id="no-results-message" class="text-center py-10 col-span-1">
                <svg class="w-16 h-16 text-slate-400 mx-auto" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"></path>
                </svg>
                <h3 class="mt-4 text-xl font-bold text-slate-700">Sonuç Bulunamadı</h3>
                <p class="text-slate-500 mt-1">Bu kategoride henüz ('onaylanmış') bir itiraf bulunamadı.</p>
            </div>

        <?php else: ?>
            <!-- İtiraflar bulundu, PHP foreach döngüsü ile bas -->
            <?php foreach ($confessions as $confession): ?>
                <?php
                // Kart tasarımını (index.php/footer.php'deki JavaScript'ten) buraya taşıdık
                $username = $confession['username'];
                $avatarStyle = getAvatarStyle($username);
                
                $usernameClass = 'font-semibold text-slate-800';
                if ($username === 'Anonim') {
                    $usernameClass = 'font-medium text-slate-500 italic';
                } elseif (isset($confession['user_role']) && $confession['user_role'] === 'admin') {
                    $usernameClass = 'font-bold text-blue-600';
                }

                $likeIconClass = ($confession['is_liked'] == '1') ? 'liked' : '';
                ?>
                
                <!-- === İTİRAF KARTI BAŞLANGICI === -->
                <div class="flow-card bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden transition-all duration-300 hover:shadow-xl">
                    <!-- Kart Başı (Avatar ve İsim) -->
                    <div class="flex justify-between items-start p-5">
                        <div class="flex items-center space-x-3 group">
                            <img src="https://api.dicebear.com/8.x/<?php echo $avatarStyle; ?>/svg?seed=<?php echo urlencode($username); ?>" alt="avatar" class="w-10 h-10 rounded-full bg-emerald-100 flex-shrink-0">
                            <div>
                                <p class="<?php echo $usernameClass; ?> flex items-center">
                                    <?php echo htmlspecialchars($username); ?>
                                    <?php if (isset($confession['user_role']) && $confession['user_role'] === 'admin' && $username !== 'Anonim'): ?>
                                        <span class="ml-2 text-xs font-bold uppercase px-2 py-0.5 rounded-full bg-blue-100 text-blue-800" title="Yönetici">Yönetici</span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-sm text-slate-400"><?php echo htmlspecialchars($confession['time_ago']); ?></p>
                            </div>
                        </div>
                        <!-- Seçenekler Menüsü (Raporlama vb.) -->
                        <div class="relative">
                            <!-- 'options-btn' sınıfı, sitenizin ana JS dosyasındaki (muhtemelen footer.php) menü açma kodunu tetikler -->
                            <button class="options-btn p-2 text-slate-400 hover:text-slate-600 rounded-full transition-colors opacity-0 group-hover:opacity-100" data-id="<?php echo $confession['id']; ?>" data-type="confession">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path></svg>
                            </button>
                            <!-- 'options-menu' sınıfı, sitenizin ana JS dosyası tarafından yönetilir -->
                            <div class="options-menu">
                                <button class="report-btn block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" data-type="confession" data-id="<?php echo $confession['id']; ?>">Bildir</button>

                            </div>
                        </div>
                    </div>

                    <!-- İtiraf İçeriği -->
                    <a href="view_confession.php?id=<?php echo $confession['id']; ?>" class="block px-5 pb-5 group">
                        <!-- 'break-words' sınıfı, 'aaaaa' gibi uzun kelimelerin taşmasını engeller -->
                        <p class="text-slate-700 leading-relaxed whitespace-pre-wrap break-words">
                            <?php echo htmlspecialchars($confession['content']); ?>
                        </p>
                    </a>

                    <!-- Kart Alt Bilgisi (Beğeni/Yorum) -->
                    <div class="bg-slate-50 border-t border-slate-100 px-5 py-3 flex justify-between items-center">
                        <!-- Kategori Linki (Opsiyonel) -->
                        <a href="kategori.php?ad=<?php echo urlencode($confession['ai_category']); ?>" class="text-xs font-medium bg-purple-100 text-purple-700 px-2.5 py-1 rounded-full hover:bg-purple-200 hover:text-purple-800 transition-colors">
                            <?php echo htmlspecialchars($confession['ai_category']); ?>
                        </a>
                        
                        <div class="flex items-center space-x-5 text-slate-500">
                            <!-- Beğeni Butonu -->
                            <!-- 'like-btn' sınıfı, sitenizin ana JS (muhtemelen footer.php) dosyası tarafından yönetilir -->
                            <button class="like-btn flex items-center space-x-1.5 hover:text-pink-500 transition-colors group <?php echo $likeIconClass; ?>" data-id="<?php echo $confession['id']; ?>">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                <span class="text-sm font-medium"><?php echo $confession['likes']; ?></span>
                            </button>
                            <!-- Yorumlar Linki -->
                            <a href="view_confession.php?id=<?php echo $confession['id']; ?>#comments-section" class="flex items-center space-x-1.5 hover:text-emerald-500 transition-colors group">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>
                                <span class="text-sm font-medium"><?php echo $confession['comments']; ?></span>
                            </a>
                        </div>
                    </div>
                </div>
                <!-- === İTİRAF KARTI BİTİŞİ === -->

            <?php endforeach; ?>
        <?php endif; ?>
        
    </div>
    
</main>
<!-- === ANA İÇERİK BİTİŞİ === -->


<?php 
// Sitenin Footer'ını (alt kısım) dahil et
// (Artık bu dosyanın içinde 'createConfessionCard' olmasına GEREK YOK)
require_once 'templates/footer.php'; 
?>

<!-- 
============================================================
JAVASCRIPT BÖLÜMÜ (TÜMÜ SİLİNDİ)
Sayfa artık PHP ile yüklendiği için bu 'fetch' kodlarına gerek kalmadı.
============================================================
-->