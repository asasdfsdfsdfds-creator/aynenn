<?php
// api/add_confession.php - Yeni bir itirafı veritabanına ekler.
// GÜNCELLEME: Gemini AI Kategorizasyon, kullanıcıyı bekletmemek için asenkron (arka planda) çalışacak şekilde ayarlandı.
// YENİ GÜNCELLEME: Onaylanan (approved) yeni itiraflar için 5 KARMA PUANI eklendi ve bu bilgi JSON yanıtına eklendi.

// 1. Adım: Çıktı tamponlamasını en başta başlat
ob_start();

header('Content-Type: application/json');
require_once '../includes/init.php'; // Oturum ve $pdo
require_once '../includes/functions.php'; // check_for_banned_words()

// init.php'den gelen $user_is_logged_in değişkenini kontrol et.
if (!$user_is_logged_in) {
    echo json_encode(['success' => false, 'message' => 'İtiraf göndermek için giriş yapmalısınız.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$content = isset($data['confession']) ? trim($data['confession']) : '';
$is_anonymous = isset($data['is_anonymous']) ? (bool)$data['is_anonymous'] : false;

if (empty($content)) {
    echo json_encode(['success' => false, 'message' => 'İtiraf içeriği boş olamaz.']);
    exit;
}

// Anonim seçilmişse "Anonim", değilse oturumdaki kullanıcının adını kullan.
$username_to_post = $is_anonymous ? 'Anonim' : $current_username;

// --- YENİ: MODERASYON KONTROLÜ ---
$is_banned = check_for_banned_words($content, $pdo);
$status = $is_banned ? 'pending' : 'approved';
// ----------------------------------

$json_response = null; // Kullanıcıya gönderilecek JSON yanıtı
$lastId = null; // Arka planda AI'a göndermek için ID
$karma_to_add = 0; // Başlangıçta kazanılan karma 0

try {
    // 2. Adım: İtirafı veritabanına kaydet (HIZLI)
    $stmt = $pdo->prepare(
        "INSERT INTO confessions (user_id, username, content, is_anonymous, status) VALUES (:user_id, :username, :content, :is_anonymous, :status)"
    );
    $stmt->execute([
        'user_id' => $current_user_id,
        'username' => $username_to_post,
        'content' => $content,
        'is_anonymous' => (int)$is_anonymous,
        'status' => $status
    ]);
    
    $lastId = $pdo->lastInsertId();
    
    // 3. Adım: Kullanıcıya gönderilecek başarı mesajını hazırla
    if ($status === 'pending') {
        $json_response = json_encode([
            'success' => true, 
            'id' => $lastId, 
            'status' => 'pending', 
            'message' => 'İtirafın alındı ve yönetici onayı için bekliyor.',
            'karma_earned' => 0 // Onaylanmadığı için 0 karma
        ]);
    } else {
        // --- YENİ: KARMA PUANI EKLEME ---
        // İtiraf direkt onaylandığı için karma puanı ver
        $karma_to_add = 5; // Yeni itiraf için 5 puan
        try {
            $karmaStmt = $pdo->prepare("UPDATE users SET karma = karma + :karma WHERE id = :user_id");
            $karmaStmt->execute([
                'karma' => $karma_to_add,
                'user_id' => $current_user_id
            ]);
        } catch (PDOException $e) {
            error_log("Karma eklenirken hata (add_confession.php): " . $e->getMessage());
            $karma_to_add = 0; // Hata olursa 0 gönder
        }
        // --- YENİ KOD SONU ---

        $json_response = json_encode([
            'success' => true, 
            'id' => $lastId, 
            'status' => 'approved',
            'message' => 'İtirafın başarıyla paylaşıldı!',
            'karma_earned' => $karma_to_add // YENİ: Kazanılan puanı JS'e bildir
        ]);
    }

} catch (PDOException $e) {
    $json_response = json_encode(['success' => false, 'message' => 'Veritabanına kayıt sırasında bir hata oluştu.']);
}

// 4. Adım: Kullanıcıya yanıtı HEMEN gönder
if ($json_response) {
    
    // YENİ EKLENDİ: Yanıtı tampona yaz (echo)
    echo $json_response;
    
    // Çıktının boyutunu bildir (artık 0 değil)
    header('Content-Length: ' . ob_get_length());
    // Bağlantıyı kapat (Tarayıcı yanıtı aldığını bilsin)
    header('Connection: close');
    
    // Tamponu boşalt ve çıktıyı gönder
    ob_end_flush();
    flush();
    
    // PHP-FPM kullanıyorsanız, bu fonksiyon bağlantıyı hemen kapatır
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    
    // Tarayıcı kapansa bile arka planda çalışmaya devam et
    ignore_user_abort(true);
    set_time_limit(60); // Arka plan işlemi için 60 saniye ver
}

// 5. Adım: Yavaş AI Kategorizasyon işini ARKA PLANDA yap
// (Bu kod, kullanıcı yanıtı aldıktan SONRA çalışır)
if ($lastId > 0 && !empty($content)) {
    try {
        $apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY"; // API Anahtarınız
        
        $systemPrompt = "Sen bir 'içerik analiz' yapay zekasısın. Görevin, aşağıdaki itiraf metnini okumak ve onu 'Aşk', 'Aile', 'İş Hayatı', 'Pişmanlık', 'Okul', 'Komik', 'Para', 'Sağlık', 'Diğer' kategorilerinden SADECE birine atamak. Cevabında SADECE kategori adını yaz (örn: 'Aşk').";
        $prompt = $content;

        // Gemini'yi çağırmak için gereken API fonksiyonu
        if (!function_exists('callGeminiApi_Internal_Blog')) {
            function callGeminiApi_Internal_Blog($prompt, $systemInstruction, $apiKey, $expectJson = false) {
                $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key={$apiKey}";
                $payloadData = [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]]
                ];
                if ($expectJson) {
                    $payloadData['generationConfig'] = ['responseMimeType' => 'application/json'];
                }
                $payload = json_encode($payloadData);
                $ch = curl_init($apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                $response = curl_exec($ch);
                if (curl_errno($ch)) { curl_close($ch); return 'Hata: cURL Error - ' . curl_error($ch); }
                curl_close($ch);
                $result = json_decode($response, true);
                $candidate = $result['candidates'][0] ?? null;
                $text = $candidate['content']['parts'][0]['text'] ?? null;
                if ($text) { return trim($text); }
                else { return null; }
            }
        }

        // Gemini'yi çağır ve kategoriyi al
        $category = callGeminiApi_Internal_Blog($prompt, $systemPrompt, $apiKey);

        if ($category && !strstr($category, 'Hata:')) {
            // $pdo bağlantısı hala aktif olmalı
            $updateStmt = $pdo->prepare("UPDATE confessions SET ai_category = ? WHERE id = ?");
            $updateStmt->execute([$category, $lastId]);
        }
        
    } catch (Exception $e) {
        // Hata oluşursa logla, kullanıcı zaten yanıtını aldı
        error_log("Arka plan AI Kategorizasyon Hatası (ID: $lastId): " . $e->getMessage());
    }
}
?>