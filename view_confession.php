<?php
// --- YZ API HANDLER BÖLÜMÜ ---
// Betik, bir 'action' içeren bir JSON POST isteği alırsa,
// API modunda çalışır, JSON döndürür ve durur.

$input = json_decode(file_get_contents('php://input'), true);

// YZ API modu için veritabanı bağlantısını da dahil et (SADECE GEREKTİĞİNDE)
if (json_last_error() === JSON_ERROR_NONE && isset($input['action'])) {
    
    // API modu, header'ı JSON olarak ayarla
    header('Content-Type: application/json');

    // 1. API Anahtarınız (Güvenli bir şekilde ortam değişkeninden veya yapılandırma dosyasından alınmalıdır)
    $apiKey = getenv('GEMINI_API_KEY') ?: ''; // Örnek: Ortam değişkeninden al

    if (empty($apiKey)) {
        echo json_encode(['error' => 'API Anahtarı yapılandırılmamış.']);
        exit;
    }

    $action = $input['action'];
    $text = $input['text'] ?? null; // Bazı eylemler metin gerektirmeyebilir
    $response = null;

    // 3. İsteğin "eylemine" göre ilgili modeli ve prompt'u çağırın
    switch ($action) {
        case 'tts':
            // Fikir 7: Sesli Okuma
            $response = callTtsApi($text, "Kore", $apiKey);
            break;
        
        // YENİ: ASENKRON DUYGU ANALİZİ VE KAYDETME
        case 'get_emotions_and_save':
            if (empty($text) || !isset($input['id'])) {
                $response = ['error' => 'Metin veya ID eksik.'];
                break;
            }
            
            $confession_id = $input['id'];
            $prompt = "Bu itirafın en belirgin 3 duygusunu JSON dizisi olarak döndür. Format: [{\"emoji\": \"😠\", \"label\": \"Kızgın\"}, {\"emoji\": \"😢\", \"label\": \"Pişman\"}]. Sadece JSON dizisini döndür, başka bir metin ekleme. İtiraf: " . $text;
            $emotionsResult = callGeminiApi('gemini-2.5-flash-preview-09-2025', $prompt, $apiKey, true);

            if (isset($emotionsResult['text'])) {
                $ai_emotions_json = $emotionsResult['text'];
                
                // DB'ye kaydetmek için init.php'yi çağır
                try {
                    // DİKKAT: $pdo'nun zaten yüklenmiş olup olmadığını
                    // kontrol etmek yerine, 'init.php'yi tekrar çağırıyoruz.
                    // Bu, en güvenli yoldur, 'init.php' 'require_once' kullanıyorsa sorun olmaz.
                    require_once 'includes/init.php'; // $pdo'yu almak için
                    if (isset($pdo)) {
                         $pdo->prepare("UPDATE confessions SET ai_emotions = ? WHERE id = ?")->execute([$ai_emotions_json, $confession_id]);
                    } else {
                        throw new Exception("$pdo tanımlanmadı.");
                    }
                } catch (Exception $e) {
                    // DB hatası olursa logla, ancak YZ yanıtını yine de döndür
                    error_log("DB guncelleme hatasi (ai_emotions): " . $e->getMessage());
                }
                
                // JSON'u JavaScript'e geri döndür ki anında gösterebilsin
                $response = ['emotions' => json_decode($ai_emotions_json, true)];

            } else {
                $response = ['error' => $emotionsResult['error'] ?? 'Duygu analizi basarisiz.'];
            }
            break;

        default:
            $response = ['error' => 'Bilinmeyen eylem.'];
    }

    // 4. Sonucu JavaScript'e JSON olarak geri gönder ve betiği sonlandır
    echo json_encode($response);
    exit;

} // --- YZ API HANDLER BÖLÜMÜ SONU ---


// --- API YARDIMCI FONKSİYONLARI (API mantığının çalışması için gereklidir) ---
// Bu fonksiyonlar, sayfa normal yüklendiğinde tanımlanır ancak çağrılmaz.
// Sadece API modunda (yukarıdaki if bloğu) çağrılırlar.

/**
 * Gemini Flash modelini (metin üretimi için) çağıran fonksiyon.
 */
if (!function_exists('callGeminiApi')) {
    function callGeminiApi($model, $prompt, $apiKey, $expectJson = false) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/$model:generateContent?key=$apiKey";
        
        $data = [
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ]
        ];

        if ($expectJson) {
            $data['generationConfig'] = [
                'responseMimeType' => 'application/json'
            ];
        }

        $options = [
            'http' => [
                'header'  => "Content-Type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($data),
                'ignore_errors' => true
            ]
        ];

        $context  = stream_context_create($options);
        $result = @file_get_contents($url, false, $context); // Hataları bastır
        
        if ($result === FALSE) {
            return ['error' => 'API isteği başarısız oldu. Sunucu loglarını kontrol edin.'];
        }

        $response = json_decode($result, true);

        if (isset($response['error'])) {
            return ['error' => 'API Hatası: ' . $response['error']['message']];
        }

        if (!isset($response['candidates'][0]['content']['parts'][0]['text'])) {
            return ['error' => 'Beklenmeyen API yanıtı.'];
        }

        $textResponse = $response['candidates'][0]['content']['parts'][0]['text'];
        return ['text' => $textResponse];
    }
}

/**
 * TTS modelini (ses üretimi için) çağıran fonksiyon.
 */
if (!function_exists('callTtsApi')) {
    function callTtsApi($text, $voice, $apiKey) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-tts:generateContent?key=$apiKey";
        
        $data = [
            'contents' => [
                ['parts' => [['text' => $text]]]
            ],
            'generationConfig' => [
                'responseModalities' => ['AUDIO'],
                'speechConfig' => [
                    'voiceConfig' => [
                        'prebuiltVoiceConfig' => ['voiceName' => $voice]
                    ]
                ]
            ],
            'model' => 'gemini-2.5-flash-preview-tts'
        ];

        $options = [
            'http' => [
                'header'  => "Content-Type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($data),
                'ignore_errors' => true
            ]
        ];

        $context  = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);

        if ($result === FALSE) {
            return ['error' => 'TTS API isteği başarısız oldu.'];
        }
        
        $response = json_decode($result, true);

        if (isset($response['error'])) {
            return ['error' => 'TTS API Hatası: ' . $response['error']['message']];
        }

        if (!isset($response['candidates'][0]['content']['parts'][0]['inlineData']['data'])) {
            return ['error' => 'Ses verisi alınamadı.'];
        }

        $audioData = $response['candidates'][0]['content']['parts'][0]['inlineData']['data'];
        $mimeType = $response['candidates'][0]['content']['parts'][0]['inlineData']['mimeType'];

        return ['audioData' => $audioData, 'mimeType' => $mimeType];
    }
}
// --- YARDIMCI FONKSİYONLAR SONU ---


// --- NORMAL SAYFA YÜKLEMESİ (GET İSTEĞİ) ---
require_once 'includes/init.php';

try {
    require_once 'includes/functions.php';
} catch (Exception $e) {
    // functions.php yüklenemezse (genellikle init.php'de zaten çağrılır),
    // time_ago için bir yedek fonksiyon tanımla
    if (!function_exists('time_ago')) {
        function time_ago($datetime) { return $datetime; }
    }
}

$avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];

if (!function_exists('getAvatarStyle')) {
    function getAvatarStyle($username) {
        global $avatarStyles;
        if (!$username || strtolower($username) === 'anonim') return 'pixel-art';
        $hash = 0;
        for ($i = 0; $i < strlen($username); $i++) {
            $char = ord($username[$i]);
            $hash = (($hash << 5) - $hash) + $char;
            $hash = $hash & $hash;
        }
        $index = abs($hash % (count($avatarStyles) -1)) + 1;
        return $avatarStyles[$index];
    }
}

$confession_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$confession = null;
$comments = [];
$other_confessions_by_author = [];
$debug_error_message = null;
$ai_emotions = [];
$gifts_received = []; // KARMA EKONOMİSİ (ADIM 5): Hediye dizisini başlat

if ($confession_id) {
    try {
        // ANA SORGULAMA: İtirafın kendisini, yazarın rolünü ve karma puanını çek
        $stmt = $pdo->prepare("
            SELECT c.*, u.username AS user_username, u.role AS user_role, u.karma AS user_karma
            FROM confessions c
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.id = :id
        ");
        $stmt->execute(['id' => $confession_id]);
        $confession = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($confession) {
            if ($confession['status'] != 'approved' && !$is_admin) {
                http_response_code(404);
                $page_title = "İtiraf Bulunamadı - Aynenn.com";
                $meta_robots = "noindex";
                $confession = null;
            } else {
                $page_title = htmlspecialchars(mb_substr($confession['content'], 0, 60)) . "... - Aynenn.com";
                $meta_description = htmlspecialchars(mb_substr($confession['content'], 0, 155)) . "...";
                $canonical_url = ($base_url ?? 'https://aynenn.com') . "/view_confession.php?id=" . $confession_id;

                // Beğeni durumu
                $confession['is_liked'] = 0;
                $like_check_sql = $user_is_logged_in
                    ? "(user_id = :user_or_ip_value)"
                    : "(user_id IS NULL AND ip_address = :user_or_ip_value)";
                $like_check_value = $user_is_logged_in ? $current_user_id : $_SERVER['REMOTE_ADDR'];
                try {
                    $likeStmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE confession_id = :conf_id AND $like_check_sql LIMIT 1");
                    $likeStmt->execute(['conf_id' => $confession_id, 'user_or_ip_value' => $like_check_value]);
                    if ($likeStmt->fetch()) {
                        $confession['is_liked'] = 1;
                    }
                } catch (PDOException $e) { /* Logla */ }

                // Yorumlar
                try {
                    $commentStmt = $pdo->prepare("
                        SELECT co.*, u.username, u.role AS user_role
                        FROM comments co
                        LEFT JOIN users u ON co.user_id = u.id
                        WHERE co.confession_id = :confession_id AND co.status = 'approved'
                        ORDER BY co.created_at ASC
                    ");
                    $commentStmt->execute(['confession_id' => $confession_id]);
                    $comments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) { /* Logla */ }

                // Yazarın diğer itirafları
                if (!$confession['is_anonymous'] && !empty($confession['user_id'])) {
                    try {
                        $otherStmt = $pdo->prepare("
                            SELECT id, LEFT(content, 70) as content_short, created_at
                            FROM confessions
                            WHERE user_id = :user_id AND id != :current_id AND status = 'approved' AND is_anonymous = 0
                            ORDER BY created_at DESC
                            LIMIT 3
                        ");
                        $otherStmt->execute(['user_id' => $confession['user_id'], 'current_id' => $confession_id]);
                        $other_confessions_by_author = $otherStmt->fetchAll(PDO::FETCH_ASSOC);
                    } catch (PDOException $e) { /* Logla */ }
                }

                // YZ Duygu Etiketleri
                $ai_emotions_json = $confession['ai_emotions'] ?? null;
                $ai_emotions = json_decode($ai_emotions_json ?? '[]', true);
                
                // --- KARMA EKONOMİSİ (ADIM 5): BU İTİRAFA GELEN HEDİYELERİ ÇEK ---
                try {
                    $stmt_gifts = $pdo->prepare("
                        SELECT 
                            si.name, 
                            si.icon_svg, 
                            COUNT(gt.id) as gift_count
                        FROM gift_transactions gt
                        JOIN shop_items si ON gt.item_id = si.id
                        WHERE 
                            gt.confession_id = ? AND si.type = 'gift'
                        GROUP BY 
                            gt.item_id, si.name, si.icon_svg
                        ORDER BY 
                            gift_count DESC
                    ");
                    $stmt_gifts->execute([$confession_id]);
                    $gifts_received = $stmt_gifts->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    error_log("Hediye verileri çekilemedi (view_confession.php): " . $e->getMessage());
                    $gifts_received = []; // Hata durumunda boş dizi olarak devam et
                }
                // --- KARMA EKONOMİSİ (ADIM 5) KOD SONU ---

            }
        } else {
            http_response_code(404);
            $page_title = "İtiraf Bulunamadı - Aynenn.com";
            $meta_robots = "noindex";
        }

    } catch (PDOException $e) {
        http_response_code(500);
        $page_title = "Veritabanı Hatası - Aynenn.com";
        $meta_robots = "noindex";
        $debug_error_message = $e->getMessage();
    }
} else {
    http_response_code(400);
    $page_title = "Geçersiz İstek - Aynenn.com";
    $meta_robots = "noindex";
}

require_once 'includes/sidebar_data.php';
require_once 'templates/header.php';
require_once 'templates/main_header.php';
?>

<!-- YZ Butonları ve KARMA EKONOMİSİ (ADIM 4) Modal Stilleri Eklendi -->
<style>
    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner { animation: spin 1s linear infinite; }
    .poll-bar-fill { transition: width 0.5s ease-in-out; }
    button:disabled { opacity: 0.5; cursor: not-allowed; }

    /* --- KARMA EKONOMİSİ (ADIM 4) STİLLERİ --- */
    #giftModal {
        display: none; /* Varsayılan olarak gizli */
        position: fixed;
        z-index: 50; /* Diğer modallardan düşük veya eşit olabilir */
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.7); /* Koyu arka plan */
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    #giftModal.show {
        display: flex;
    }
    .modal-content {
        position: relative;
        padding: 1.5rem; /* p-6 */
        width: 100%;
        max-width: 500px; /* max-w-lg */
        background-color: #ffffff; /* bg-white */
        border-radius: 0.75rem; /* rounded-xl */
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }
    .dark .modal-content {
        background-color: #1F2937; /* dark:bg-gray-800 */
        border: 1px solid #374151; /* dark:border-gray-700 */
    }
    .modal-close-btn {
        position: absolute;
        top: 0.75rem;
        right: 0.75rem;
        font-size: 1.5rem;
        font-weight: bold;
        color: #9CA3AF; /* text-gray-400 */
        cursor: pointer;
        line-height: 1;
    }
    .modal-close-btn:hover {
        color: #374151; /* dark:text-gray-200 */
    }
    #gift-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
        gap: 1rem;
        max-height: 40vh;
        overflow-y: auto;
        padding-top: 1rem;
        padding-bottom: 1rem;
        border-top: 1px solid #E5E7EB; /* dark:border-gray-700 */
        border-bottom: 1px solid #E5E7EB; /* dark:border-gray-700 */
        margin-top: 1rem;
        margin-bottom: 1.5rem;
    }
    .gift-item-btn {
        background-color: #F3F4F6; /* bg-gray-100 */
        border-radius: 0.5rem; /* rounded-lg */
        padding: 1rem;
        text-align: center;
        border: 2px solid transparent;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .dark .gift-item-btn {
        background-color: #374151; /* dark:bg-gray-700 */
    }
    .gift-item-btn:hover {
        background-color: #E5E7EB; /* dark:bg-gray-600 */
    }
    .gift-item-btn.selected {
        border-color: #34D399; /* emerald-500 */
        background-color: #E5E7EB; /* dark:bg-gray-600 */
        box-shadow: 0 0 10px rgba(52, 211, 153, 0.5);
    }
    .gift-item-icon {
        font-size: 2.5rem;
        display: block;
        margin-bottom: 0.5rem;
        line-height: 1;
    }
    .gift-item-name {
        font-size: 0.875rem; /* text-sm */
        font-weight: 500;
        color: #1F2937; /* dark:text-white */
    }
    .gift-item-quantity {
        font-size: 0.75rem; /* text-xs */
        font-weight: 700;
        color: #34D399; /* emerald-500 */
        margin-top: 4px;
    }
    #gift-loader {
        text-align: center;
        padding: 2rem;
        font-style: italic;
        color: #6B7280; /* dark:text-gray-400 */
    }
    #gift-send-btn {
        width: 100%;
        padding: 0.75rem;
        font-size: 1rem;
        font-weight: 600;
        color: white;
        background-color: #34D399; /* bg-emerald-500 */
        border: none;
        border-radius: 0.5rem; /* rounded-lg */
        cursor: pointer;
        transition: background-color 0.2s ease;
    }
    #gift-send-btn:hover:not(:disabled) {
        background-color: #059669; /* bg-emerald-600 */
    }
    /* --- KARMA EKONOMİSİ STİLLERİ SONU --- */
</style>

<main id="mainContent" class="container mx-auto max-w-6xl px-4 py-8 md:py-12" data-page="view-confession" data-confession-id="<?php echo $confession_id ?? 0; ?>">
    <div class="lg:grid lg:grid-cols-3 lg:gap-8">
        <div class="lg:col-span-2">
            <?php if ($confession): ?>
                <?php
                $confession_username = ($confession['is_anonymous'] == 1 || empty($confession['user_username'])) ? 'Anonim' : $confession['user_username'];
                $avatar_style = getAvatarStyle($confession_username);
                $is_author_admin = isset($confession['user_role']) && $confession['user_role'] === 'admin';
                $author_rank = isset($confession['user_karma']) ? get_user_rank($confession['user_karma']) : null;
                ?>
                <article class="bg-white p-4 sm:p-6 rounded-2xl shadow-xl flex flex-col border border-gray-200 mb-8">
                    <div class="flex-grow">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center space-x-3 mb-4 group">
                                <img src="https://api.dicebear.com/8.x/<?php echo $avatar_style; ?>/svg?seed=<?php echo urlencode($confession_username); ?>" alt="avatar" class="w-10 h-10 rounded-full bg-emerald-100 flex-shrink-0">
                                <div>
                                    <p class="font-semibold text-base text-slate-800 flex items-center">
                                        <?php echo htmlspecialchars($confession_username); ?>
                                        <?php if ($is_author_admin && !$confession['is_anonymous']): // Admin rozeti ?>
                                            <span class="ml-2 text-xs font-bold uppercase px-2 py-0.5 rounded-full bg-blue-100 text-blue-800" title="Yönetici">Yönetici</span>
                                        <?php elseif ($author_rank): ?>
                                            <span class="ml-2 text-xs font-bold px-2 py-0.5 rounded-full <?php echo $author_rank['color']; ?>" title="Rütbe: <?php echo htmlspecialchars($author_rank['name']); ?>"><?php echo htmlspecialchars($author_rank['name']); ?></span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-sm text-slate-400"><?php echo function_exists('time_ago') ? time_ago($confession['created_at']) : $confession['created_at']; ?></p>
                                    
                                    <!-- YZ Fikir 5: Duygu Etiketleri (PHP ile DB'den çekildi) -->
                                    <div id="ai-emotion-tags" class="flex flex-wrap gap-1.5 mt-2">
                                        <?php if (!empty($ai_emotions) && is_array($ai_emotions)): ?>
                                            <?php foreach ($ai_emotions as $emotion): ?>
                                                <span class="text-xs font-medium bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full flex items-center">
                                                    <?php echo htmlspecialchars($emotion['emoji']); ?> <?php echo htmlspecialchars($emotion['label']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- YZ Fikir 7: Sesli Okuma Butonu -->
                            <button id="ai-tts-btn" title="İtirafı Sesli Dinle" class="p-2 text-slate-400 hover:text-emerald-600 rounded-full transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5 9v6a1 1 0 001 1h3l5 4V4L9 8H6a1 1 0 00-1 1z"></path></svg>
                            </button>
                            <!-- Gizli Ses Oynatıcı -->
                            <audio id="ai-tts-player" class="hidden"></audio>

                            <?php if ($user_is_logged_in): ?>
                            <div class="relative">
                                <button class="options-btn p-2 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path></svg>
                                </button>
                                <div class="options-menu">
                                    <button class="report-btn block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" data-type="confession" data-id="<?php echo $confession['id']; ?>">Bildir</button>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- JavaScript'in metni alabilmesi için id="confession-content" eklendi -->
                        <p id="confession-content" class="text-slate-700 text-base leading-relaxed whitespace-pre-wrap"><?php echo htmlspecialchars($confession['content']); ?></p>
                    </div>
                    
                    <!-- YZ Özellikleri Bölümü (Özet + Görsel) -->
                    <div class="mt-6 text-sm space-y-3">
                        <!-- "Kıssadan Hisse" bölümü kaldırıldı -->
                    </div>

                    <?php
                    // Paylaşım için URL ve metin hazırla
                    $share_url = urlencode($canonical_url);
                    $share_text = urlencode('"' . htmlspecialchars(mb_substr($confession['content'], 0, 100)) . '..."');
                    $twitter_url = "https://twitter.com/intent/tweet?url={$share_url}&text={$share_text}";
                    $facebook_url = "https://www.facebook.com/sharer/sharer.php?u={$share_url}";
                    $whatsapp_url = "https://api.whatsapp.com/send?text={$share_text}%20{$share_url}";
                    ?>
                    <div class="mt-6 pt-6 border-t border-slate-100 flex justify-between items-center text-slate-500">
                        <!-- Buton Grubu -->
                        <div class="flex items-center space-x-5">
                            <!-- Beğen Butonu -->
                            <button class="like-btn flex items-center space-x-1.5 hover:text-pink-500 transition-colors group <?php echo $confession['is_liked'] ? 'liked' : ''; ?>" data-id="<?php echo $confession['id']; ?>">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                                <span class="text-sm font-medium"><?php echo $confession['likes']; ?></span>
                            </button>
                            <!-- Yorum Butonu -->
                            <a href="#comments-section" class="flex items-center space-x-1.5 hover:text-emerald-600 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>
                                <span id="comment-counter" class="text-sm font-medium"><?php echo count($comments); ?></span>
                            </a>
                            
                            <!-- KARMA EKONOMİSİ (ADIM 4): HEDİYE GÖNDER BUTONU EKLENDİ -->
                            <?php if ($user_is_logged_in): ?>
                            <button id="openGiftModalBtn" title="Hediye Gönder" class="flex items-center space-x-1.5 text-yellow-500 hover:text-yellow-600 transition-colors">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd" fill-rule="evenodd"></path></svg>
                                <span class="text-sm font-medium">Hediye</span>
                            </button>
                            <?php endif; ?>
                            <!-- KARMA EKONOMİSİ (ADIM 4) KOD SONU -->

                            <!-- Mesaj Gönder Butonu -->
                            <?php if ($user_is_logged_in && !$confession['is_anonymous'] && $confession['user_id'] != $current_user_id): ?>
                            <a href="messages.php?receiver_id=<?php echo $confession['user_id']; ?>" title="Yazara Mesaj Gönder" class="flex items-center space-x-1.5 text-blue-500 hover:text-blue-600 transition-colors">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"></path><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"></path></svg>
                                <span class="text-sm font-medium">Mesaj Gönder</span>
                            </a>
                            <?php endif; ?>
                            
                        </div>

                        <!-- Paylaşım Butonları -->
                        <div class="flex items-center space-x-2">
                            <span class="text-sm font-medium hidden sm:block">Paylaş:</span>
                            <a href="<?php echo $twitter_url; ?>" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-[#1DA1F2] transition-colors" title="Twitter'da Paylaş">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M23.643 4.937c-.835.37-1.732.62-2.675.733.962-.576 1.7-1.49 2.048-2.578-.9.534-1.897.922-2.958 1.13-.85-.904-2.06-1.47-3.4-1.47-2.572 0-4.658 2.086-4.658 4.66 0 .364.042.718.12 1.06-3.873-.195-7.304-2.05-9.602-4.87-.4.678-.62 1.47-.62 2.32 0 1.616.823 3.043 2.072 3.878-.764-.025-1.482-.234-2.11-.583v.06c0 2.257 1.605 4.14 3.737 4.568-.39.106-.803.163-1.227.163-.3 0-.593-.028-.877-.082.593 1.85 2.313 3.198 4.352 3.234-1.595 1.25-3.604 1.995-5.786 1.995-.376 0-.747-.022-1.112-.065 2.062 1.32 4.51 2.093 7.14 2.093 8.57 0 13.255-7.098 13.255-13.254 0-.2-.005-.402-.014-.602.91-.658 1.7-1.477 2.323-2.41z"></path></svg>
                            </a>
                            <a href="<?php echo $facebook_url; ?>" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-[#1877F2] transition-colors" title="Facebook'ta Paylaş">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.99 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.99 22 12z"></path></svg>
                            </a>
                            <a href="<?php echo $whatsapp_url; ?>" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-[#25D366] transition-colors" title="WhatsApp'ta Paylaş">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zM12.04 20.15c-1.48 0-2.93-.4-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31c-.82-1.31-1.26-2.83-1.26-4.39 0-4.54 3.69-8.23 8.24-8.23 4.54 0 8.23 3.69 8.23 8.23 0 4.54-3.69 8.23-8.23 8.23zm4.52-6.2c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.07-.39-2.04-1.26-.75-.67-1.26-1.5-1.41-1.75-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.42h-.5c-.17 0-.43.06-.66.31-.22.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.76 2.68 4.27 3.76 2.51 1.08 2.51.72 2.96.69.45-.03 1.47-.6 1.68-1.18.2-.58.2-1.08.14-1.18-.05-.1-.19-.16-.43-.28z"></path></svg>
                            </a>
                        </div>
                    </div>
                    
                    
                    <!-- KARMA EKONOMİSİ (ADIM 5): HEDİYE GÖSTERİM ALANI -->
                    <?php if (!empty($gifts_received)): ?>
                    <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-3 tracking-wider uppercase">
                            Bu İtirafa Gelen Hediyeler
                        </h4>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ($gifts_received as $gift): ?>
                                <div class="flex items-center gap-2 bg-white dark:bg-gray-700 p-2 pr-3 rounded-full shadow-sm border border-gray-200 dark:border-gray-600" title="<?php echo htmlspecialchars($gift['name']); ?>">
                                    <span class="text-2xl leading-none" aria-hidden="true">
                                        <?php echo $gift['icon_svg']; // SVG/Emoji ?>
                                    </span>
                                    <span class="text-sm font-bold text-emerald-500 dark:text-emerald-400">
                                        x <?php echo $gift['gift_count']; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- KARMA EKONOMİSİ (ADIM 5) KOD SONU -->

                </article>


                <!-- YAZARIN DİĞER İTİRAFLARI -->
                <?php if (!empty($other_confessions_by_author)): ?>
                <section class="mb-8">
                    <h2 class="text-xl font-bold text-slate-800 mb-4">Yazarın Diğer İtirafları</h2>
                    <div class="space-y-3">
                        <?php foreach($other_confessions_by_author as $other_conf): ?>
                            <a href="view_confession.php?id=<?php echo $other_conf['id']; ?>" class="block bg-white p-3 rounded-lg shadow-sm hover:shadow-md transition-shadow border border-gray-100">
                                <p class="text-slate-700 text-sm truncate">"<?php echo htmlspecialchars($other_conf['content_short']); ?>..."</p>
                                <p class="text-xs text-slate-400 mt-1"><?php echo function_exists('time_ago') ? time_ago($other_conf['created_at']) : $other_conf['created_at']; ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>


                <section id="comments-section" class="bg-white p-4 sm:p-6 rounded-2xl shadow-xl border border-gray-200 mt-8">
                    <h2 class="text-xl font-bold text-slate-800 mb-6">Yorumlar (<?php echo count($comments); ?>)</h2>
                    <div id="comment-list" class="space-y-4 mb-8">
                        <?php if (empty($comments)): ?>
                            <p id="no-comments" class="text-slate-500 text-center py-4">Henüz hiç yorum yapılmamış. İlk yorumu sen yap!</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <?php
                                $comment_username = ($comment['is_anonymous'] == 1 || empty($comment['username'])) ? 'Anonim' : $comment['username'];
                                $comment_avatar_style = getAvatarStyle($comment_username);
                                $is_current_user_comment = ($user_is_logged_in && $comment['user_id'] == $current_user_id);
                                $is_admin_comment = isset($comment['user_role']) && $comment['user_role'] === 'admin';
                                $is_op_comment = (!$confession['is_anonymous'] && $comment['user_id'] == $confession['user_id']); // İtiraf sahibi yorumu mu?

                                $comment_bg_class = 'bg-slate-50'; // Varsayılan
                                $comment_border_class = ''; // Varsayılan
                                if ($is_current_user_comment) {
                                    $comment_bg_class = 'bg-emerald-50'; // Kendi yorumun
                                    $comment_border_class = 'border-l-4 border-emerald-200 pl-3';
                                } elseif ($is_admin_comment && !$comment['is_anonymous']) {
                                    $comment_bg_class = 'bg-blue-50'; // Admin yorumu
                                    $comment_border_class = 'border-l-4 border-blue-200 pl-3';
                                } elseif ($is_op_comment && !$comment['is_anonymous']) {
                                    $comment_bg_class = 'bg-purple-50'; // İtiraf sahibi yorumu (admin değilse)
                                    $comment_border_class = 'border-l-4 border-purple-200 pl-3';
                                }
                                ?>
                                <div class="flex items-start space-x-3" id="comment-<?php echo $comment['id']; ?>">
                                    <img src="https://api.dicebear.com/8.x/<?php echo $comment_avatar_style; ?>/svg?seed=<?php echo urlencode($comment_username); ?>" alt="avatar" class="w-9 h-9 rounded-full bg-slate-200 flex-shrink-0 mt-1">
                                    <div class="flex-grow <?php echo $comment_bg_class; ?> p-3 rounded-lg <?php echo $comment_border_class; ?>">
                                        <div class="flex justify-between items-center mb-1">
                                            <p class="font-semibold text-sm text-slate-800 flex items-center">
                                                <?php echo htmlspecialchars($comment_username); ?>
                                                <?php if ($is_current_user_comment && !$comment['is_anonymous']): ?>
                                                    <span class="ml-2 text-xs font-medium px-1.5 py-0.5 rounded bg-emerald-200 text-emerald-800">Sen</span>
                                                <?php elseif ($is_admin_comment && !$comment['is_anonymous']): ?>
                                                    <span class="ml-2 text-xs font-bold uppercase px-1.5 py-0.5 rounded bg-blue-200 text-blue-800" title="Yönetici">Yönetici</span>
                                                <?php elseif ($is_op_comment && !$comment['is_anonymous']): ?>
                                                     <span class="ml-2 text-xs font-medium px-1.5 py-0.5 rounded bg-purple-200 text-purple-800" title="İtiraf Sahibi">OP</span>
                                                <?php endif; ?>
                                            </p>
                                            <p class="text-xs text-slate-400"><?php echo function_exists('time_ago') ? time_ago($comment['created_at']) : $comment['created_at']; ?></p>
                                        </div>
                                        <p class="text-slate-600 text-sm whitespace-pre-wrap"><?php echo htmlspecialchars($comment['content']); ?></p>
                                    </div>
                                    <?php if ($user_is_logged_in): ?>
                                    <div class="relative">
                                        <button class="options-btn p-2 text-slate-400 hover:text-slate-600 rounded-full transition-colors">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path></svg>
                                        </button>
                                        <div class="options-menu">
                                            <button class="report-btn block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" data-type="comment" data-id="<?php echo $comment['id']; ?>">Bildir</button>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($user_is_logged_in): ?>
                        <form id="comment-form" class="mt-6 border-t border-slate-100 pt-6">
                            <h3 class="text-base font-semibold text-slate-800 mb-3">Yorum Yap</h3>
                            <div class="flex items-start space-x-3">
                                <?php $current_avatar_style = getAvatarStyle($current_username); ?>
                                <img src="https://api.dicebear.com/8.x/<?php echo $current_avatar_style; ?>/svg?seed=<?php echo urlencode($current_username); ?>" alt="avatar" class="w-9 h-9 rounded-full bg-slate-200 flex-shrink-0">
                                <div class="flex-grow">
                                    <!-- JavaScript'in metni alabilmesi için id="comment-content" eklendi -->
                                    <textarea id="comment-content" class="w-full p-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-[#34D399] focus:border-[#34D399] transition text-sm" rows="3" placeholder="Sen ne düşünüyorsun?"></textarea>
                                    
                                    
                                    <div class="flex justify-between items-center mt-3">
                                         <div class="flex items-center">
                                            <input id="comment-anonymous" type="checkbox" class="h-4 w-4 text-[#34D399] border-gray-300 rounded focus:ring-[#34D399]">
                                            <label for="comment-anonymous" class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</label>
                                        </div>
                                        <button type="submit" class="bg-[#34D399] text-white font-semibold px-5 py-2 rounded-lg hover:bg-emerald-500 transition-colors text-sm">Yorum Yap</button>
                                    </div>
                                    <!-- YZ Fikir 4: Moderasyon Notu (Sunucu taraflı da uygulanabilir) -->
                                    <span class="text-xs text-slate-400 mt-2 block text-right">ℹ️ Yorumlar, topluluk kuralları için YZ ile denetlenir.</span>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="text-center text-slate-500 mt-6 border-t border-slate-100 pt-6">
                            Yorum yapabilmek için <a href="login.php" class="text-[#34D399] font-semibold hover:underline">giriş yapman</a> veya <a href="register.php" class="text-[#34D399] font-semibold hover:underline">kayıt olman</a> gerekiyor.
                        </p>
                    <?php endif; ?>
                </section>

            <?php elseif (!$confession_id): ?>
                <div class="text-center py-20">
                    <h1 class="text-2xl font-bold text-slate-700 mb-2">Geçersiz İstek</h1>
                    <p class="text-slate-500">Bakmak istediğiniz itiraf için geçerli bir ID belirtilmedi.</p>
                    <a href="index.php" class="mt-6 inline-block bg-emerald-500 text-white px-5 py-2 rounded-lg font-semibold hover:bg-emerald-600 transition-colors">Ana Sayfaya Dön</a>
                </div>
            <?php else: ?>
                <div class="text-center py-20">
                    <h1 class="text-2xl font-bold text-slate-700 mb-2">İtiraf Bulunamadı</h1>
                    <p class="text-slate-500">Aradığınız itiraf mevcut değil, onay bekliyor veya kaldırılmış olabilir.</p>
                    <a href="index.php" class="mt-6 inline-block bg-emerald-500 text-white px-5 py-2 rounded-lg font-semibold hover:bg-emerald-600 transition-colors">Ana Sayfaya Dön</a>
                </div>
            <?php endif; ?>
        </div>
        <aside class="hidden lg:block lg:col-span-1">
            <!-- Sticky container eklendi -->
            <div class="sticky top-8 space-y-6">
                <!-- YZ Fikir 3: Benzer İtiraflar (Platzhalter) -->
                <div class="bg-white p-5 rounded-2xl shadow-xl border border-gray-200">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                        YZ Benzer İtiraflar (Platzhalter)
                    </h3>
                    <ul id="ai-similar-confessions" class="space-y-3">
                        <!-- <li><a href="#" class="text-sm text-slate-600 hover:text-emerald-600">"Ev arkadaşım..."</a></li> -->
                    </ul>
                </div>
                
                <?php include 'templates/sidebar.php'; ?>
            </div>
        </aside>
    </div>
</main>


<!-- KARMA EKONOMİSİ (ADIM 4): HEDİYE MODALI HTML -->
<div id="giftModal">
    <div class="modal-content dark:bg-gray-800">
        <span id="closeGiftModalBtn" class="modal-close-btn">&times;</span>
        
        <h2 class="text-2xl font-bold mb-4 text-gray-900 dark:text-white">Bir Hediye Seç</h2>
        
        <!-- Hata Mesajı Alanı -->
        <div id="gift-error" class="text-red-500 dark:text-red-400 mb-4 hidden"></div>
        
        <!-- Yükleniyor... Alanı -->
        <div id="gift-loader">
            <p class="dark:text-gray-400">Envanterin yükleniyor...</p>
        </div>
        
        <!-- Hediye Listesi Alanı -->
        <div id="gift-list" class="hidden">
            <!-- Hediyeler buraya JavaScript ile yüklenecek -->
        </div>
        
        <!-- Gönder Butonu -->
        <button id="gift-send-btn" class="mt-6" disabled>
            Hediye Gönder
        </button>
    </div>
</div>
<!-- KARMA EKONOMİSİ (ADIM 4) HTML SONU -->


<!-- YZ JavaScript Kodu -->
<script>
/**
 * Bu gömülü script, view_confession.php sayfasındaki tüm YZ özelliklerini yönetir.
 * Kendisine (view_confession.php) POST isteği atar.
 */
document.addEventListener('DOMContentLoaded', () => {

    // --- GENEL ELEMANLAR ---
    const confessionContentElement = document.getElementById('confession-content');
    if (!confessionContentElement) {
        console.error('İtiraf içeriği (confession-content) bulunamadı.');
        return;
    }
    const confessionText = confessionContentElement.textContent.trim();
    const mainContentEl = document.getElementById('mainContent');
    const confessionId = mainContentEl ? mainContentEl.dataset.confessionId : 0;


    // --- YZ API HANDLER FONKSİYONU ---
    async function callAiHandler(action, text, id = null) {
        try {
            const payload = { action, text };
            if (id) {
                payload.id = id;
            }

            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`HTTP hatası! Durum: ${response.status}. Yanıt: ${errorText}`);
            }
            const result = await response.json();
            if (result.error) {
                throw new Error(result.error);
            }
            return result;
        } catch (error) {
            console.error(`YZ Hatası (${action}):`, error.message);
            return { error: error.message };
        }
    }


    // --- ASENKRON DUYGU ANALİZİ (Fikir 5) ---
    const emotionTagsDiv = document.getElementById('ai-emotion-tags');
    if (emotionTagsDiv && emotionTagsDiv.children.length === 0 && confessionId > 0) {
        (async () => {
            const result = await callAiHandler('get_emotions_and_save', confessionText, confessionId);
            if (result.emotions && Array.isArray(result.emotions)) {
                result.emotions.forEach(emotion => {
                    const span = document.createElement('span');
                    span.className = "text-xs font-medium bg-gray-100 text-gray-700 px-2 py-0.5 rounded-full flex items-center";
                    span.textContent = `${emotion.emoji} ${emotion.label}`;
                    emotionTagsDiv.appendChild(span);
                });
            }
        })();
    }

    // --- YZ SESLİ OKUMA (TTS) (Fikir 7) ---
    const ttsBtn = document.getElementById('ai-tts-btn');
    const ttsPlayer = document.getElementById('ai-tts-player');
    if (ttsBtn && ttsPlayer) {
        ttsBtn.addEventListener('click', async () => {
            if (ttsBtn.disabled) return;
            if (!ttsPlayer.paused) {
                ttsPlayer.pause();
                ttsPlayer.currentTime = 0;
                ttsBtn.classList.remove('text-emerald-600');
                return;
            }
            if (ttsPlayer.src && (ttsPlayer.src.startsWith('blob:') || ttsPlayer.src.startsWith('data:'))) {
                ttsPlayer.play();
                ttsBtn.classList.add('text-emerald-600');
                return;
            }
            ttsBtn.disabled = true;
            ttsBtn.classList.add('text-gray-400', 'animate-pulse');
            const result = await callAiHandler('tts', confessionText);
            ttsBtn.disabled = false;
            ttsBtn.classList.remove('text-gray-400', 'animate-pulse');
            if (result.audioData && result.mimeType) {
                try {
                    const sampleRateMatch = result.mimeType.match(/rate=(\d+)/);
                    const sampleRate = sampleRateMatch ? parseInt(sampleRateMatch[1], 10) : 24000;
                    const pcmData = base64ToArrayBuffer(result.audioData);
                    const pcm16 = new Int16Array(pcmData);
                    const wavBlob = pcmToWav(pcm16, sampleRate);
                    const audioUrl = URL.createObjectURL(wavBlob);
                    ttsPlayer.src = audioUrl;
                    ttsPlayer.play();
                    ttsBtn.classList.add('text-emerald-600');
                    ttsPlayer.onended = () => {
                        ttsBtn.classList.remove('text-emerald-600');
                    };
                } catch (e) {
                    console.error('Ses dönüştürme hatası:', e);
                }
            }
        });
    }

    // --- KARMA EKONOMİSİ (ADIM 4): HEDİYE GÖNDERME JAVASCRIPT ---
    const giftModal = document.getElementById('giftModal');
    const openBtn = document.getElementById('openGiftModalBtn');
    const closeBtn = document.getElementById('closeGiftModalBtn');
    const giftListEl = document.getElementById('gift-list');
    const giftLoaderEl = document.getElementById('gift-loader');
    const giftErrorEl = document.getElementById('gift-error');
    const giftSendBtn = document.getElementById('gift-send-btn');
    let selectedInventoryId = null;

    // --- Modal Açma ---
    // Sadece giriş yapmışsa buton vardır
    if(openBtn) {
        openBtn.addEventListener('click', async () => {
            if (!confessionId || confessionId === '0') {
                alert('İtiraf IDsi bulunamadı.');
                return;
            }
            giftModal.classList.add('show');
            giftListEl.innerHTML = '';
            giftListEl.classList.add('hidden');
            giftLoaderEl.style.display = 'block';
            giftErrorEl.classList.add('hidden');
            giftSendBtn.disabled = true;
            giftSendBtn.textContent = 'Hediye Gönder';
            selectedInventoryId = null;

            // API'den hediyeleri çek
            try {
                const response = await fetch('api/get_user_gifts.php');
                const result = await response.json();
                giftLoaderEl.style.display = 'none';

                if (result.success) {
                    if (result.gifts.length > 0) {
                        giftListEl.classList.remove('hidden');
                        
                        // HEDİYE GÖNDERME HATA DÜZELTMESİ (first_inventory_id)
                        result.gifts.forEach(gift => {
                            const button = document.createElement('button');
                            button.className = 'gift-item-btn dark:bg-gray-700';
                            
                            // DÜZELTME: 'gift.first_inventory_id' kullan
                            button.dataset.inventoryId = gift.first_inventory_id; 
                            
                            button.innerHTML = `
                                <span class="gift-item-icon">${gift.icon_svg || '🎁'}</span>
                                <span class="gift-item-name">${escapeHTML(gift.name)}</span>
                                <span class="gift-item-quantity">x ${gift.quantity}</span>
                            `;
                            button.addEventListener('click', () => {
                                // Seçimi yönet
                                document.querySelectorAll('.gift-item-btn').forEach(el => el.classList.remove('selected'));
                                button.classList.add('selected');
                                
                                // DÜZELTME: 'gift.first_inventory_id' kullan
                                selectedInventoryId = gift.first_inventory_id; 
                                
                                giftSendBtn.disabled = false;
                            });
                            giftListEl.appendChild(button);
                        });
                    } else {
                        giftErrorEl.textContent = 'Envanterinde hiç hediye bulunmuyor. Mağazadan alabilirsin!';
                        giftErrorEl.classList.remove('hidden');
                    }
                } else {
                    giftErrorEl.textContent = result.message;
                    giftErrorEl.classList.remove('hidden');
                }
            } catch (error) {
                giftLoaderEl.style.display = 'none';
                giftErrorEl.textContent = 'Hediyeler yüklenirken bir hata oluştu.';
                giftErrorEl.classList.remove('hidden');
                console.error('Hediye çekme hatası:', error);
            }
        });
    }

    // --- Modal Kapatma ---
    if(closeBtn) {
        closeBtn.addEventListener('click', () => giftModal.classList.remove('show'));
    }
    if(giftModal) {
        giftModal.addEventListener('click', (event) => {
            if (event.target === giftModal) giftModal.classList.remove('show');
        });
    }

    // --- Hediye Gönderme İşlemi ---
    if(giftSendBtn) {
        giftSendBtn.addEventListener('click', async () => {
            if (!selectedInventoryId || !confessionId) {
                showSendError('Hata: Hediye veya İtiraf IDsi seçilmedi.');
                return;
            }

            giftSendBtn.disabled = true;
            giftSendBtn.textContent = 'Gönderiliyor...';

            try {
                const response = await fetch('api/send_gift.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        inventory_id: selectedInventoryId,
                        confession_id: confessionId
                    })
                });
                const result = await response.json();

                if (result.success) {
                    giftModal.classList.remove('show');
                    alert(result.message); // Basit bir alert
                    // Sayfayı yenilemek en kolayıdır
                    window.location.reload(); 
                } else {
                    showSendError(result.message);
                    giftSendBtn.disabled = false;
                    giftSendBtn.textContent = 'Hediye Gönder';
                }
            } catch (error) {
                showSendError('Gönderim sırasında bir ağ hatası oluştu.');
                giftSendBtn.disabled = false;
                giftSendBtn.textContent = 'Hediye Gönder';
                console.error('Hediye gönderme hatası:', error);
            }
        });
    }

    // Hata gösterme
    function showSendError(message) {
        giftErrorEl.textContent = message;
        giftErrorEl.classList.remove('hidden');
        setTimeout(() => giftErrorEl.classList.add('hidden'), 3000);
    }
    
    // HTML'den kaçış (XSS önlemi)
    function escapeHTML(str) {
        if (!str) return '';
        return str.replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[m]));
    }
    
    // --- KARMA EKONOMİSİ JS KODU SONU ---

}); // DOMContentLoaded sonu


// --- TTS YARDIMCI FONKSİYONLARI ---
function base64ToArrayBuffer(base64) {
    const binaryString = window.atob(base64);
    const len = binaryString.length;
    const bytes = new Uint8Array(len);
    for (let i = 0; i < len; i++) {
        bytes[i] = binaryString.charCodeAt(i);
    }
    return bytes.buffer;
}
function pcmToWav(pcmData, sampleRate) {
    const numChannels = 1;
    const bitsPerSample = 16;
    const bytesPerSample = bitsPerSample / 8;
    const blockAlign = numChannels * bytesPerSample;
    const byteRate = sampleRate * blockAlign;
    const dataSize = pcmData.length * bytesPerSample;
    const buffer = new ArrayBuffer(44 + dataSize);
    const view = new DataView(buffer);
    function writeString(view, offset, string) {
        for (let i = 0; i < string.length; i++) {
            view.setUint8(offset + i, string.charCodeAt(i));
        }
    }
    writeString(view, 0, 'RIFF');
    view.setUint32(4, 36 + dataSize, true);
    writeString(view, 8, 'WAVE');
    writeString(view, 12, 'fmt ');
    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true);
    view.setUint16(22, numChannels, true);
    view.setUint32(24, sampleRate, true);
    view.setUint32(28, byteRate, true);
    view.setUint16(32, blockAlign, true);
    view.setUint16(34, bitsPerSample, true);
    writeString(view, 36, 'data');
    view.setUint32(40, dataSize, true);
    let offset = 44;
    for (let i = 0; i < pcmData.length; i++, offset += 2) {
        view.setInt16(offset, pcmData[i], true);
    }
    return new Blob([view], { type: 'audio/wav' });
}
</script>

<?php require_once 'templates/footer.php'; ?>