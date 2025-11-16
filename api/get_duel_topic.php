<?php
// api/get_duel_topic.php
// Haftalık düello konusunu merkezi olarak yönetir.
// 7 günde bir, .json dosyasını günceller ve herkese aynı konuyu sunar.

header('Content-Type: application/json');
require_once '../includes/init.php'; // init.php'nin doğru yolunu varsayar

// Güvenlik: API anahtarını doğrudan buraya yazmak yerine init.php'den alın
// (Şimdilik, duello.php'deki anahtarı varsayarak devam ediyoruz, ancak idealde $api_key init'te tanımlı olmalı)
$apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY";

$cacheFile = __DIR__ . '/weekly_duel_topic.json';
$cacheTime = 7 * 24 * 60 * 60; // 7 gün (saniye cinsinden)

$topic = null;
$message = '';

try {
    // 1. Önbellek dosyasını kontrol et
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        // 7 günden yeniyse, dosyadan oku
        $json = file_get_contents($cacheFile);
        $data = json_decode($json, true);
        $topic = $data['topic'];
        $message = 'Konu önbellekten yüklendi.';
    } else {
        // 7 günden eskiyse VEYA dosya yoksa, Gemini'den yeni konu al
        $message = 'Yeni konu Gemini\'den alınıyor...';

        // GÜNCELLENDİ: Talimat (Prompt) artık bir "soru" değil, bir "iddia" (statement) istiyor.
        $systemPrompt = "Sen bir anonim düello platformu için 'haftanın konusu' belirleyicisisin. Görevin, 'Katılıyorum' veya 'Katılmıyorum' şeklinde net bir şekilde ikiye bölünebilecek, kışkırtıcı bir 'cümle' (statement) oluşturmak. Bir 'soru' (örn: 'Yapay zeka iyi midir?') YAZMA. Onun yerine, bir 'iddia' (örn: 'Yapay zeka insanlık için bir tehdittir.' veya 'Teknolojinin gelişmesi, insanları daha da yalnızlaştırdı.') yaz. Sadece o iddiayı (cümleyi) yaz, tırnak işareti olmadan.";
        
        $prompt = "Bana düello için yeni bir iddia cümlesi ver.";

        $newTopic = callGeminiApi_Internal($prompt, $systemPrompt, $apiKey);

        if ($newTopic && !strstr($newTopic, 'Hata:') && !strstr($newTopic, 'Güvenlik filtresi')) {
            $topic = $newTopic;
            // Yeni konuyu önbellek dosyasına kaydet
            file_put_contents($cacheFile, json_encode(['topic' => $topic, 'timestamp' => time()]));
            $message = 'Yeni konu Gemini\'den alındı ve önbelleğe yazıldı.';
        } else {
            // Hata olursa, eski konuyu (varsa) kullanmaya devam et
            if (file_exists($cacheFile)) {
                $json = file_get_contents($cacheFile);
                $data = json_decode($json, true);
                $topic = $data['topic'];
                $message = 'Gemini hatası, eski konu önbellekten yüklendi.';
            } else {
                throw new Exception($newTopic); // Hem Gemini hatası hem de dosya yok
            }
        }
    }

    if ($topic) {
        echo json_encode(['success' => true, 'topic' => $topic, 'debug_message' => $message]);
    } else {
        throw new Exception('Konu belirlenemedi.');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'topic' => null]);
}


/**
 * Gemini API'yi çağıran dahili fonksiyon.
 * (Bu fonksiyon duello.php'den kopyalandı ve sunucu taraflı çalışması için uyarlandı)
 */
function callGeminiApi_Internal($prompt, $systemInstruction, $apiKey) {
    $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key={$apiKey}";
    
    $payload = json_encode([
        'contents' => [['parts' => [['text' => $prompt]]]],
        'systemInstruction' => ['parts' => [['text' => $systemInstruction]]]
    ]);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    // Basit bir yeniden deneme mantığı (PHP'de 'fetch' backoff'u yoktur)
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($http_code === 429 || $http_code >= 500) {
        sleep(1); // 1 saniye bekle
        $response = curl_exec($ch); // Tekrar dene
    }

    if (curl_errno($ch)) {
        curl_close($ch);
        return 'Hata: ' . curl_error($ch);
    }
    
    curl_close($ch);

    $result = json_decode($response, true);
    
    $candidate = $result['candidates'][0] ?? null;
    $text = $candidate['content']['parts'][0]['text'] ?? null;

    if ($text) {
        return trim($text, " \t\n\r\0\x0B\"'"); // Tırnak işaretlerini temizle
    } else {
        if ($candidate && $candidate['finishReason'] === 'SAFETY') {
            return 'Güvenlik filtresi tetiklendi.';
        }
        return 'Hata: API yanıtında içerik bulunamadı.';
    }
}

?>

