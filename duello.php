<?php
// duello.php - "Anonim Düellolar" sayfası
require_once 'includes/init.php';
require_once 'includes/functions.php';

// SEO Ayarları
$page_title = "Anonim Düellolar - Haftanın Tartışması";
$meta_description = "Haftanın tartışma konusuna katılın, tarafınızı seçin ve anonim olarak düşüncelerinizi savunun. Topluluğun nabzını tutun.";
$canonical_url = ($base_url ?? '') . '/duello.php';

// Ana header'ı (main_header.php) ve ana stilleri (header.php) yükle
include 'templates/header.php'; 
include 'templates/main_header.php'; 
?>

<!-- Ana İçerik Alanı -->
<main class="container mx-auto px-4 py-8 max-w-5xl">

    <!-- Başlık ve Yükleniyor Alanı -->
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-slate-800 mb-2">Anonim Düellolar</h1>
        <p class="text-lg text-slate-600">Haftanın konusunu tartış, tarafını seç.</p>

        <!-- HAFTANIN TARTIŞMA KONUSU (AI tarafından yüklenecek) -->
        <div id="topic-container" class="mt-6 p-6 bg-white rounded-lg shadow-lg border-t-4 border-emerald-500 min-h-[100px] flex items-center justify-center">
            
            <!-- Yükleniyor Spinner'ı -->
            <div id="topic-loader">
                <div class="spinner w-10 h-10 mx-auto" style="border-top-color: #10B981; border-width: 4px;"></div>
                <p class="text-slate-500 mt-3 font-medium">Haftanın tartışma konusu yükleniyor...</p>
            </div>

            <!-- Hata Mesajı (Gizli) -->
            <div id="topic-error" class="hidden text-red-600 font-medium">
                <!-- Hata metni JS tarafından buraya eklenecek -->
            </div>

            <!-- Konu (Gizli) -->
            <h2 id="topic-title" class="hidden text-2xl font-bold text-slate-700 text-center">
                <!-- Konu başlığı JS tarafından buraya eklenecek -->
            </h2>
        </div>
    </div>

    <!-- Yorum Gönderme Formu -->
    <div class="bg-white rounded-lg shadow-md p-5 sm:p-8 mb-8">
        <form id="comment-form">
            <textarea id="comment-text" name="comment" rows="4" class="w-full p-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 transition" placeholder="Düşünceni buraya yaz..." required></textarea>
            
            <!-- GÜNCELLENDİ: Taraf Seçimi (Şık Anket Butonları) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 my-5">
                <!-- Katılıyorum Butonu -->
                <label class="relative flex p-4 border-2 border-slate-200 rounded-lg cursor-pointer transition-all hover:bg-slate-50">
                    <input type="radio" name="side" value="agree" class="sr-only peer" checked>
                    <div class="flex items-center justify-center w-full">
                        <span class="font-semibold text-emerald-600 flex items-center">
                            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Katılıyorum
                        </span>
                    </div>
                    <!-- Seçilince görünen çerçeve -->
                    <div class="absolute inset-0 rounded-lg border-2 border-transparent peer-checked:border-emerald-500 peer-checked:ring-2 peer-checked:ring-emerald-300 transition-all" aria-hidden="true"></div>
                </label>
                <!-- Katılmıyorum Butonu -->
                <label class="relative flex p-4 border-2 border-slate-200 rounded-lg cursor-pointer transition-all hover:bg-slate-50">
                    <input type="radio" name="side" value="disagree" class="sr-only peer">
                    <div class="flex items-center justify-center w-full">
                        <span class="font-semibold text-red-600 flex items-center">
                            <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Katılmıyorum
                        </span>
                    </div>
                    <!-- Seçilince görünen çerçeve -->
                    <div class="absolute inset-0 rounded-lg border-2 border-transparent peer-checked:border-red-500 peer-checked:ring-2 peer-checked:ring-red-300 transition-all" aria-hidden="true"></div>
                </label>
            </div>
            
            <div class="flex justify-center mt-4">
                <!-- Gönder Butonu -->
                <button type="submit" id="submit-comment-btn" class="bg-emerald-500 text-white font-bold py-3 px-8 rounded-lg hover:bg-emerald-600 transition duration-300 shadow-lg transform hover:scale-105 w-full sm:w-auto">
                    Gönder
                </button>
            </div>
            <p id="comment-error" class="text-red-500 text-sm mt-3 text-center hidden"></p>
        </form>
    </div>

    <!-- YENİ: Dinamik Skor Tahtası -->
    <div class="mb-6">
        <h3 class="text-xl font-bold text-slate-700 text-center mb-3">Düello Skoru</h3>
        <div class="flex w-full h-8 bg-slate-200 rounded-full overflow-hidden">
            <!-- Katılıyorum Barı -->
            <div id="agree-bar" class="bg-emerald-500 h-full flex items-center justify-center text-white font-bold text-sm transition-all duration-500" style="width: 50%;">
                <span id="agree-percent">50%</span>
            </div>
            <!-- Katılmıyorum Barı -->
            <div id="disagree-bar" class="bg-red-500 h-full flex items-center justify-center text-white font-bold text-sm transition-all duration-500" style="width: 50%;">
                <span id="disagree-percent">50%</span>
            </div>
        </div>
    </div>


    <!-- Yorum Akışı -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- Katılıyorum Sütunu -->
        <div>
            <h3 class="text-2xl font-bold text-emerald-600 mb-4 pb-2 border-b-2 border-emerald-300 flex items-center justify-between">
                <span>✅ Katılıyorum</span>
                <span id="agree-count" class="text-lg font-semibold text-slate-500">(0)</span>
            </h3>
            <div id="agree-comments" class="space-y-4 max-h-[800px] overflow-y-auto pr-2">
                <p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>
            </div>
        </div>

        <!-- Katılmıyorum Sütunu -->
        <div>
            <h3 class="text-2xl font-bold text-red-600 mb-4 pb-2 border-b-2 border-red-300 flex items-center justify-between">
                <span>❌ Katılmıyorum</span>
                <span id="disagree-count" class="text-lg font-semibold text-slate-500">(0)</span>
            </h3>
            <div id="disagree-comments" class="space-y-4 max-h-[800px] overflow-y-auto pr-2">
                <p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>
            </div>
        </div>
    </div>

</main>

<!-- JavaScript Alanı -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // === GEREKLİ ELEMENTLER ===
    const topicContainer = document.getElementById('topic-container');
    const topicLoader = document.getElementById('topic-loader');
    const topicError = document.getElementById('topic-error');
    const topicTitle = document.getElementById('topic-title');
    
    const commentForm = document.getElementById('comment-form');
    const commentText = document.getElementById('comment-text');
    const commentError = document.getElementById('comment-error');
    const submitBtn = document.getElementById('submit-comment-btn');
    
    const agreeComments = document.getElementById('agree-comments');
    const disagreeComments = document.getElementById('disagree-comments');

    // YENİ: Sayaç ve Skor Tahtası Elementleri
    const agreeCountEl = document.getElementById('agree-count');
    const disagreeCountEl = document.getElementById('disagree-count');
    const agreeBarEl = document.getElementById('agree-bar');
    const disagreeBarEl = document.getElementById('disagree-bar');
    const agreePercentEl = document.getElementById('agree-percent');
    const disagreePercentEl = document.getElementById('disagree-percent');


    // Global Değişkenler
    let currentTopicId = null; 
    let aiIsTyping = false; 

    // === 1. HAFTANIN TARTIŞMA KONUSUNU ÇEK (GÜNCELLENDİ) ===
    async function fetchWeeklyTopic() {
        
        // GÜNCELLENDİ: Artık localStorage veya JS Gemini çağrısı yok.
        // Doğrudan yeni "beyin" API dosyamıza bağlanıyoruz.
        try {
            console.log("Haftalık konu için sunucuya bağlanılıyor...");
            
            // Yeni API dosyamızı çağırıyoruz
            const response = await fetch('api/get_duel_topic.php');
            if (!response.ok) {
                throw new Error(`Ağ hatası: ${response.statusText}`);
            }
            const data = await response.json();

            if (data.success && data.topic) {
                console.log("Konu sunucudan yüklendi:", data.topic);
                displayTopic(data.topic);
                loadComments(data.topic); 
            } else {
                throw new Error(data.message || 'Sunucu konu üretemedi.');
            }
        } catch (error) {
            console.error(error);
            topicLoader.style.display = 'none';
            topicError.textContent = `Tartışma konusu yüklenirken bir hata oluştu. (Detay: ${error.message})`;
            topicError.style.display = 'block';
        }
    }

    // Konuyu ekranda gösteren fonksiyon
    function displayTopic(topic) {
        currentTopicId = topic.toLowerCase()
                              .replace(/[^a-z0-9\s-]/g, '') 
                              .trim()
                              .replace(/\s+/g, '-'); 

        topicLoader.style.display = 'none';
        topicTitle.textContent = topic;
        topicTitle.style.display = 'block';
    }

    // === 2. YORUMLARI YÜKLE (API/GET) ===
    async function loadComments(topic) {
        if (!topic) return;
        const topicId = topic.toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-');

        try {
            const response = await fetch(`api/duel_handler.php?topic_id=${encodeURIComponent(topicId)}`);
            if (!response.ok) {
                throw new Error(`API hatası: ${response.statusText}`);
            }
            const data = await response.json();

            if (data.success) {
                renderComments(data.comments);
                triggerAiModerator(data.comments);
            } else {
                console.error("Yorumlar yüklenemedi:", data.message);
            }
        } catch (error) {
            console.error("Yorum yükleme fetch hatası:", error);
        }
    }

    // === 3. YORUM GÖNDER (API/POST) ===
    commentForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const content = commentText.value.trim();
        const side = document.querySelector('input[name="side"]:checked').value;

        if (content.length < 5) {
            showCommentError("Yorumunuz en az 5 karakter olmalı.");
            return;
        }
        if (!currentTopicId) {
            showCommentError("Konu yüklenemediği için yorum gönderilemiyor.");
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Gönderiliyor...';

        try {
            const response = await fetch('api/duel_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    topic_id: currentTopicId,
                    content: content,
                    side: side,
                    username: '<?php echo $user_is_logged_in ? addslashes($current_username) : "Anonim"; ?>' 
                })
            });

            const data = await response.json();

            if (data.success) {
                commentText.value = ''; 
                showCommentError("", false); 
                renderComments(data.comments); 
                triggerAiModerator(data.comments); 
            } else {
                showCommentError(data.message || "Yorum gönderilemedi.");
            }

        } catch (error) {
            showCommentError("Bir ağ hatası oluştu. Lütfen tekrar deneyin.");
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Gönder';
        }
    });

    // Form hata mesajı gösterme
    function showCommentError(message, isError = true) {
        commentError.textContent = message;
        if (isError) {
            commentError.classList.remove('hidden');
        } else {
            commentError.classList.add('hidden');
        }
    }

    // === 4. YORUMLARI EKRANA ÇİZ ===
    function renderComments(comments) {
        agreeComments.innerHTML = '';
        disagreeComments.innerHTML = '';
        
        let agreeCount = 0;
        let disagreeCount = 0;

        if (comments.length === 0) {
            agreeComments.innerHTML = '<p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>';
            disagreeComments.innerHTML = '<p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>';
            // Skor tahtasını ve sayaçları sıfırla
            updateScoreboard(0, 0);
            return;
        }

        comments.forEach(comment => {
            const commentHtml = createCommentCard(comment);
            if (comment.side === 'agree') {
                agreeComments.innerHTML += commentHtml;
                agreeCount++;
            } else if (comment.side === 'disagree') {
                disagreeComments.innerHTML += commentHtml;
                disagreeCount++;
            }
            // AI_Moderator (neutral) yorumları her iki tarafa da eklenebilir veya ayrı bir yere
            // Şimdilik sadece agree/disagree'ye odaklanıyoruz, AI kartı her iki listeye de eklenebilir
        });

        if (agreeCount === 0) {
            agreeComments.innerHTML = '<p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>';
        }
        if (disagreeCount === 0) {
            disagreeComments.innerHTML = '<p class="text-slate-500 italic">Henüz bu tarafta bir yorum yok.</p>';
        }

        // YENİ: Skor tahtasını ve sayaçları güncelle
        updateScoreboard(agreeCount, disagreeCount);
    }
    
    // YENİ: Skor tahtasını güncelleyen fonksiyon
    function updateScoreboard(agreeCount, disagreeCount) {
        const totalVotes = agreeCount + disagreeCount;
        let agreePercentage = 50;
        let disagreePercentage = 50;

        if (totalVotes > 0) {
            agreePercentage = Math.round((agreeCount / totalVotes) * 100);
            disagreePercentage = 100 - agreePercentage;
        }

        // Sayaçları güncelle
        agreeCountEl.textContent = `(${agreeCount})`;
        disagreeCountEl.textContent = `(${disagreeCount})`;

        // Bar genişliklerini güncelle
        agreeBarEl.style.width = `${agreePercentage}%`;
        disagreeBarEl.style.width = `${disagreePercentage}%`;

        // Yüzde metinlerini güncelle
        agreePercentEl.textContent = `${agreePercentage}%`;
        disagreePercentEl.textContent = `${disagreePercentage}%`;
        
        // Eğer bir taraf 0 ise, yüzdeyi gösterme (daha temiz görünür)
        agreePercentEl.style.display = agreePercentage > 0 ? 'block' : 'none';
        disagreePercentEl.style.display = disagreePercentage > 0 ? 'block' : 'none';
    }


    // Tek bir yorum kartı oluşturan fonksiyon
    function createCommentCard(comment) {
        let usernameHtml;
        let cardStyles = "bg-white shadow rounded-lg p-4 border-l-4";
        
        if (comment.username === 'AI_Moderator') {
            usernameHtml = `
                <span class="font-bold text-indigo-600 flex items-center">
                    <svg class="w-5 h-5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                    AI Moderatör
                </span>
            `;
            cardStyles = "bg-indigo-50 shadow-lg rounded-lg p-4 border-l-4 border-indigo-500"; 
        } else {
            const username = comment.username === 'Anonim' ? 'Anonim' : `@${comment.username}`;
            const usernameColor = comment.username === 'Anonim' ? 'text-slate-500 italic' : 'text-slate-700 font-semibold';
            usernameHtml = `<span class="${usernameColor}">${username}</span>`;
            cardStyles += (comment.side === 'agree' ? ' border-emerald-500' : ' border-red-500');
        }

        const timeAgo = comment.time_ago || "az önce";

        return `
            <div class="${cardStyles}">
                <div class="flex justify-between items-center mb-2">
                    ${usernameHtml}
                    <span class="text-xs text-slate-400">${timeAgo}</span>
                </div>
                <!-- DÜZELTME: Uzun kelimelerin taşmasını önlemek için 'break-words' eklendi -->
                <p class="text-slate-600 break-words">${comment.content}</p>
            </div>
        `;
    }

    // === 5. AI MODERATÖR ===
    async function triggerAiModerator(comments) {
        if (aiIsTyping) return; 

        const totalComments = comments.length;
        if (totalComments === 0) return; // Yorum yoksa tetikleme
        const lastComment = comments[comments.length - 1];

        if (totalComments > 2 && lastComment.username !== 'AI_Moderator' && (totalComments % 5 === 0 || totalComments === 3)) {
            
            aiIsTyping = true;
            console.log("AI Moderatör tetiklendi...");

            const recentComments = comments.slice(-5).map(c => `${c.side === 'agree' ? '[Katılıyorum]' : '[Katılmıyorum]'} @${c.username}: ${c.content}`).join("\n");
            
            const topic = topicTitle.textContent;
            
            const systemPrompt = `Sen bir anonim tartışma platformunda (düello) tarafsız, yapıcı ve zeki bir 'AI Moderatör'sün. Görevin, tartışmayı özetlemek ve insanları daha derin düşünmeye itecek bir 'ara soru' sormak. ASLA bir tarafı tutma veya kendi fikrini belirtme. Sadece özetle ve soru sor. Yanıtın kısa ve tek paragraf olsun.`;
            const prompt = `
                Ana Tartışma Konusu: "${topic}"

                Son Yorumlar:
                ${recentComments}

                Şimdi, bu son yorumları temel alarak tartışmayı özetle ve tarafsız bir ara soru sor.
            `;

            try {
                // GÜNCELLENDİ: Artık global 'callGeminiApi' fonksiyonuna güvenmiyoruz.
                // Bu fonksiyon header.php'deydi, ama bu sayfa onsuz da çalışabilmeli.
                // Bu yüzden AI Moderatör için GEREKLİ olan bu fonksiyonu buraya kopyalıyoruz.
                const aiResponse = await callGeminiApi_Internal(prompt, systemPrompt);

                if (aiResponse && !aiResponse.includes("hata")) {
                    await saveAiComment(aiResponse);
                }
            } catch (error) {
                console.error("AI Moderatör hatası:", error);
            } finally {
                aiIsTyping = false; 
            }
        }
    }

    // AI'ın yorumunu veritabanına kaydet
    async function saveAiComment(content) {
        try {
            const response = await fetch('api/duel_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    topic_id: currentTopicId,
                    content: content,
                    side: 'neutral', // AI'ın tarafı yok
                    username: 'AI_Moderator'
                })
            });
            const data = await response.json();
            if (data.success) {
                renderComments(data.comments); 
            }
        } catch (error) {
            console.error("AI yorumu kaydedilemedi:", error);
        }
    }

    // === SAYFAYI BAŞLAT ===
    fetchWeeklyTopic();

    
    // === GÜNCELLENDİ: callGeminiApi fonksiyonu (Artık "Dahili" (Internal)) ===
    // Bu fonksiyon, header.php'den bağımsız olarak AI Moderatör'ün çalışmasını sağlar.
    async function callGeminiApi_Internal(prompt, systemInstruction) {
        const apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY"; // API Anahtarı
        const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`;
        
        const payload = {
            contents: [{ parts: [{ text: prompt }] }],
            systemInstruction: { parts: [{ text: systemInstruction }] }
        };

        try {
            let response;
            let delay = 1000;
            for (let i = 0; i < 5; i++) {
                response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                if (response.ok) break;
                if (response.status === 429 || response.status >= 500) {
                    await new Promise(resolve => setTimeout(resolve, delay));
                    delay *= 2;
                } else {
                    const errorResult = await response.json();
                    console.error('API Hatası (Yeniden Denenmeyecek):', errorResult);
                    throw new Error(`API error: ${response.statusText}`);
                }
            }

            if (!response || !response.ok) {
// ... existing "code" ...
                throw new Error('API isteği yeniden denemelere rağmen başarısız oldu.');
            }

            const result = await response.json();
            const candidate = result.candidates?.[0];
            const text = candidate?.content?.parts?.[0]?.text;

            if (text) {
                return text;
            } else {
                console.error('API yanıtı boş veya beklenmeyen format:', result);
                if (candidate && candidate.finishReason === 'SAFETY') {
                    return "Güvenlik filtresi tetiklendi.";
                }
                throw new Error('API yanıtında içerik bulunamadı.');
            }
        } catch (error) {
            console.error('Gemini API çağrısı başarısız:', error);
            return `Hata: ${error.message}`;
        }
    }
    
});
</script>

<?php 
// Sitenin Footer'ını (alt kısım) dahil et
include 'templates/footer.php'; 
?>

