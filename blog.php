<?php
// blog.php - Tüm AI Röportajlarını Listeleyen Ana Sayfa
require_once 'includes/init.php';
require_once 'includes/functions.php';

// === API ve Cache Ayarları ===
$apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY"; // API Anahtarınız
$cacheTime = 7 * 24 * 60 * 60; // 7 gün (saniye cinsinden)
$newPostNeeded = false;
$pageError = null;

try {
    // 1. Veritabanındaki en son röportajın tarihini kontrol et
    $stmt = $pdo->query("SELECT created_at FROM blog_posts ORDER BY created_at DESC LIMIT 1");
    $lastPost = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastPost) {
        $lastPostTime = strtotime($lastPost['created_at']);
        if ((time() - $lastPostTime) > $cacheTime) {
            $newPostNeeded = true;
        }
    } else {
        // Hiç post yoksa, mutlaka yeni post gerekir
        $newPostNeeded = true;
    }

    // 2. Yeni bir röportaj gerekiyorsa, Gemini'ye bağlan
    if ($newPostNeeded) {
        // Rastgele bir tema seç
        $topics = ['Pişmanlık', 'Umut', 'Yalnızlık', 'Geçmişten Gelen Bir Sır', 'Cesaret', 'Kaygı', 'Affetmek'];
        $topic = $topics[array_rand($topics)];

        $systemPrompt = "Sen 'aynenn.com' (anonim itiraf sitesi) için yazan bir editörsün. Görevin, soyut bir konseptle (bir duygu, bir fikir) kurgusal bir röportaj yapmak. Röportaj 'Aynenn.com' (soru soran) ve konseptin kendisi (cevap veren) arasında geçmeli. Röportajı Türkçe yaz. Cevabı SADECE JSON formatında ver: {\"title\": \"Haftanın Röportajı: [Konu] ile Konuştuk\", \"content_html\": \"<p><strong>Aynenn.com:</strong> ...</p><p><strong>[Konu]:</strong> ...</p>...\"}";
        
        $prompt = "Bana '{$topic}' konseptiyle kurgusal bir röportaj yaz.";

        $geminiResponse = callGeminiApi_Internal_Blog($prompt, $systemPrompt, $apiKey, true); // JSON bekleniyor
        
        if ($geminiResponse && !strstr($geminiResponse, 'Hata:')) {
            $data = json_decode($geminiResponse, true);
            if ($data && isset($data['title']) && isset($data['content_html'])) {
                // Yeni röportajı veritabanına EKLE
                $insertStmt = $pdo->prepare("INSERT INTO blog_posts (topic, title, content_html) VALUES (?, ?, ?)");
                $insertStmt->execute([$topic, $data['title'], $data['content_html']]);
            } else {
                throw new Exception("Gemini'den geçersiz JSON formatı alındı.");
            }
        } else {
            throw new Exception($geminiResponse ?: 'Gemini yanıtı boş.');
        }
    }

} catch (Exception $e) {
    $pageError = 'Yeni röportaj oluşturulurken bir hata oluştu: ' . $e->getMessage();
    // Yeni post oluşturulamasa bile, mevcut postları göstermeye devam et
}

// === API Fonksiyonu (Bu sayfanın çalışması için gerekli) ===
function callGeminiApi_Internal_Blog($prompt, $systemInstruction, $apiKey, $expectJson = false) {
    $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key={$apiKey}";
    
    $payloadData = [
        'contents' => [['parts' => [['text' => $prompt]]]],
        'systemInstruction' => ['parts' => [['text' => $systemInstruction]]]
    ];
    
    if ($expectJson) {
        $payloadData['generationConfig'] = [
            'responseMimeType' => 'application/json' // JSON istiyoruz
        ];
    }
    
    $payload = json_encode($payloadData);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($http_code === 429 || $http_code >= 500) {
        sleep(1); $response = curl_exec($ch);
    }
    if (curl_errno($ch)) {
        curl_close($ch); return 'Hata: cURL Error - ' . curl_error($ch);
    }
    curl_close($ch);

    $result = json_decode($response, true);
    $candidate = $result['candidates'][0] ?? null;
    $text = $candidate['content']['parts'][0]['text'] ?? null;

    if ($text) {
        return $text;
    } else {
        if ($candidate && $candidate['finishReason'] === 'SAFETY') { return 'Hata: Güvenlik filtresi tetiklendi.'; }
        $error_message = $result['error']['message'] ?? json_encode($result);
        return 'Hata: API yanıtında içerik bulunamadı. Yanıt: ' . $error_message;
    }
}
// === API Fonksiyonu Sonu ===

// --- Sayfa Yüklemesi ---
$page_title = "Blog: AI Röportajları - Aynenn.com";
$meta_description = "Her hafta yapay zeka tarafından oluşturulan, duygular ve konseptler üzerine kurgusal röportajlar arşivi. Topluluğun nabzını tutun.";
$canonical_url = ($base_url ?? '') . '/blog.php';

include 'templates/header.php';
include 'templates/main_header.php';

// 3. Tüm röportajları (en yenisi dahil) veritabanından çek
$all_posts = $pdo->query("SELECT id, title, created_at FROM blog_posts ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- === ANA İÇERİK BAŞLANGICI === -->
<main class="container mx-auto px-4 py-8 max-w-4xl">
    
    <div class="bg-white rounded-lg shadow-xl border border-slate-200 p-6 sm:p-10">

        <h1 class="text-3xl font-bold text-slate-800 mb-4">Blog: Haftalık AI Röportajları</h1>
        <p class="text-lg text-slate-600 mb-8">Her hafta, yapay zeka ile soyut bir konsept (bir duygu, bir fikir) üzerine yaptığımız kurgusal röportajlar burada arşivlenir.</p>

        <?php if ($pageError): ?>
            <!-- Hata varsa göster -->
            <div class="mb-4 p-4 bg-red-50 text-red-700 border border-red-200 rounded-lg">
                <strong>Teknik Uyarı:</strong> <?php echo htmlspecialchars($pageError); ?>
            </div>
        <?php endif; ?>

        <!-- Tüm Röportajların Listesi -->
        <div class="space-y-6">
            <?php if (empty($all_posts)): ?>
                <p class="text-slate-500">Henüz hiç röportaj oluşturulmamış. Lütfen sayfayı yenileyin.</p>
            <?php else: ?>
                <?php foreach ($all_posts as $post): ?>
                    <article class="p-4 border-b border-slate-200 last:border-b-0">
                        <h2 class="text-2xl font-semibold">
                            <a href="blog_post.php?id=<?php echo $post['id']; ?>" class="text-slate-800 hover:text-emerald-600 transition-colors">
                                <?php echo htmlspecialchars($post['title']); ?>
                            </a>
                        </h2>
                        <p class="text-sm text-slate-400 mt-1">
                            Yayınlanma Tarihi: <?php echo date('d F Y', strtotime($post['created_at'])); ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
    </div>
</main>
<!-- === ANA İÇERİK BİTİŞİ === -->

<?php 
include 'templates/footer.php'; // Sitenin footer'ı
?>