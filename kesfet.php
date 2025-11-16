<?php
// kesfet.php - Sitenin en çok beğenilen (keşfedilecek) itiraflarını gösteren sayfa.
require_once 'includes/init.php';
require_once 'includes/functions.php';

if (!$user_is_logged_in) {
    header('Location: login.php');
    exit;
}

$page_title = "Keşfet - Popüler İtiraflar - aynenn.com";
$page_description = "Topluluğun en çok beğendiği ve tartıştığı popüler itirafları keşfet.";

include 'templates/header.php';
?>
    <div id="mainContent" data-page="discover">
        <?php include 'templates/main_header.php'; ?>
        <main class="container mx-auto px-4 lg:px-6 py-4 sm:py-8">
            
            <!-- 
            ==================================================================
            DEĞİŞİKLİK: Başlık ve Fal Butonu Yan Yana
            ==================================================================
            -->
            <div class="flex flex-col sm:flex-row justify-between items-center mb-8">
                <!-- Sol Taraf: Başlık -->
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-700 mb-4 sm:mb-0">Keşfet</h1>
                
                <!-- Sağ Taraf: Fal Butonu (daha küçük) -->
                <button id="openFortuneModalBtn" class="flex items-center justify-center gap-2 bg-white text-[#34D399] font-bold py-2 px-4 rounded-lg border-2 border-emerald-300 hover:bg-emerald-50 transition duration-300 shadow-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2">
                    <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104a9 9 0 1 1-9.492 10.372C.267 13.065 0 12.56 0 12c0-.56.267-1.065.758-1.476A9 9 0 0 1 9.75 3.104ZM12 9v2.25m0 4.5v.75m6.75-5.25a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25ZM12 12a1.125 1.125 0 1 0 0 2.25 1.125 1.125 0 0 0 0-2.25ZM5.25 12a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25Z" />
                    </svg>
                    <span class="text-base">Günün İtiraf Falı</span>
                </button>
            </div>
            <!-- 
            ==================================================================
            ESKİ BUTON BÖLÜMÜ (KALDIRILDI)
            ==================================================================
            -->
            
            <div id="confession-grid" class="columns-1 md:columns-2 lg:columns-3 xl:columns-4 gap-4 sm:gap-6 space-y-4 sm:space-y-6">
                <!-- Keşfet kartları buraya yüklenecek -->
            </div>
            <div class="text-center mt-8 sm:mt-12">
                <button id="loadMoreBtn" class="bg-emerald-50 text-[#34D399] font-bold py-2 px-6 sm:py-3 sm:px-8 rounded-full hover:bg-emerald-100 transition duration-300 transform hover:scale-105">
                    Daha Fazla Yükle
                </button>
            </div>
        </main>
        <footer class="bg-white mt-8 sm:mt-12 py-6 border-t border-slate-200">
            <div class="container mx-auto text-center text-slate-500">
                <!-- GÜNCELLENDİ: Footer Linkleri Eklendi -->
                <div class="flex justify-center space-x-4 mb-4">
                    <a href="kullanim-kosullari.php" class="text-sm text-slate-500 hover:text-emerald-600">Kullanım Koşulları</a>
                    <a href="gizlilik-politikasi.php" class="text-sm text-slate-500 hover:text-emerald-600">Gizlilik Politikası</a>
                </div>
                &copy; <?php echo date("Y"); ?> aynenn.com - Tüm Hakları Saklıdır.
            </div>
        </footer>
    </div>
    <!-- İtiraf Gönderme Modalı -->
     <div id="confessionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-40">
        <div id="modalContent" class="bg-white rounded-lg shadow-2xl w-full max-w-lg p-6 sm:p-8 transform transition-all -translate-y-20 opacity-0">
            <div class="flex justify-between items-center mb-6">
                <h2 id="modalTitle" class="text-xl sm:text-2xl font-bold text-slate-800"></h2>
                <button id="closeModalBtn" class="text-slate-500 hover:text-slate-800"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
            </div>
            <form id="confessionForm" novalidate>
                <div id="confession-field" class="mb-4">
                    <label for="confession" class="block text-slate-700 text-sm font-bold mb-2">İtirafın:</label>
                    <textarea id="confession" name="confession" rows="6" required class="shadow-sm appearance-none border border-slate-300 rounded-lg w-full py-3 px-4 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-emerald-500 transition" placeholder="Aklındakileri, kalbindekileri buraya dök..."></textarea>
                    <p id="error-message" class="text-red-500 text-xs italic mt-2 hidden">Bu alan boş bırakılamaz.</p>
                </div>
                <div class="flex flex-col sm:flex-row justify-between items-center sm:space-y-0 space-y-4">
                    <div id="confession-anonymous-div" class="flex items-center">
                        <input id="confession-anonymous" type="checkbox" class="h-4 w-4 text-[#34D399] border-gray-300 rounded focus:ring-[#34D399]">
                        <label for="confession-anonymous" class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</label>
                    </div>
                    <button type="submit" id="submitBtn" class="bg-[#34D399] w-full sm:w-auto text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg transform hover:scale-105 flex items-center justify-center min-w-[120px]"></button>
                </div>
            </form>
        </div>
    </div>
    <!-- İtiraf Gönderme Modalı -->
     <div id="confessionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-40">
            </form>
        </div>
    </div>

    <!-- 
    ==================================================================
    YENİ: "İTİRAF FALI" MODALI
    ==================================================================
    -->
    <div id="fortuneModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-50">
        <div id="fortuneModalContent" class="bg-white rounded-lg shadow-2xl w-full max-w-lg p-6 sm:p-8 transform transition-all -translate-y-20 opacity-0">
            <!-- Modal İçeriği -->
            
            <!-- Başlık ve Kapatma Butonu -->
            <div class="flex justify-between items-center mb-4">
                <div class="flex items-center space-x-3">
                    <svg class="w-8 h-8 text-[#34D399]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                         <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104a9 9 0 1 1-9.492 10.372C.267 13.065 0 12.56 0 12c0-.56.267-1.065.758-1.476A9 9 0 0 1 9.75 3.104ZM12 9v2.25m0 4.5v.75m6.75-5.25a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25ZM12 12a1.125 1.125 0 1 0 0 2.25 1.125 1.125 0 0 0 0-2.25ZM5.25 12a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25Z" />
                    </svg>
                    <h2 class="text-2xl font-bold text-slate-800">Günün İtiraf Falı</h2>
                </div>
                <button id="closeFortuneModalBtn" class="text-slate-500 hover:text-slate-800"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
            </div>

            <p class="text-center text-slate-500 mb-4">Bugün sırlar senin için ne fısıldıyor? Falını görmek için tıkla!</p>
                        
            <!-- Eylem Butonu -->
            <button id="getFortuneBtn" class="w-full flex items-center justify-center gap-2 bg-[#34D399] text-white font-bold py-3 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg text-base focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2">
                <!-- SVG Yükleme İkonu (Gizli) -->
                <svg id="loadingSpinner" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span id="buttonText">Falımı Göster!</span>
            </button>
            
            <!-- Sonuç Alanı -->
            <div id="fortuneResult" class="mt-4 p-4 min-h-[70px] bg-slate-50 rounded-lg border border-slate-200 flex items-center justify-center transition-all duration-300">
                <p class="text-slate-400 italic">Falın burada görünecek...</p>
            </div>

            <!-- Modal İçeriği Bitişi -->
        </div>
    </div>


    <!-- 
    ==================================================================
    JAVASCRIPT BÖLÜMÜ
    ==================================================================
    -->
    <script>
        // API Anahtarınızı buraya ekleyin.
        // Canvas ortamında bu otomatik olarak sağlanacaktır.
        const apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY"; 

        // Gerekli HTML elementlerini seçiyoruz (Fal)
        const getFortuneBtn = document.getElementById('getFortuneBtn');
        const fortuneResult = document.getElementById('fortuneResult');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const buttonText = document.getElementById('buttonText');

        // YENİ: Modal elementleri
        const openFortuneModalBtn = document.getElementById('openFortuneModalBtn');
        const closeFortuneModalBtn = document.getElementById('closeFortuneModalBtn');
        const fortuneModal = document.getElementById('fortuneModal');
        const fortuneModalContent = document.getElementById('fortuneModalContent');

        // YENİ: Modalı aç
        if (openFortuneModalBtn) {
            openFortuneModalBtn.addEventListener('click', () => {
                fortuneModal.classList.remove('hidden');
                setTimeout(() => { // Animasyon için küçük gecikme
                    fortuneModalContent.classList.remove('-translate-y-20', 'opacity-0');
                }, 50);
            });
        }

        // YENİ: Modalı kapat (fonksiyon)
        function closeFortuneModal() {
            fortuneModalContent.classList.add('-translate-y-20', 'opacity-0');
            setTimeout(() => {
                fortuneModal.classList.add('hidden');
                // Modalı sıfırla
                fortuneResult.innerHTML = '<p class="text-slate-400 italic">Falın burada görünecek...</p>';
                buttonText.textContent = 'Falımı Göster!';
                getFortuneBtn.disabled = false;
                loadingSpinner.classList.add('hidden');
            }, 300); // Animasyonun bitmesini bekle
        }

        // YENİ: Kapatma butonuna tıkla
        if (closeFortuneModalBtn) {
            closeFortuneModalBtn.addEventListener('click', closeFortuneModal);
        }

        // YENİ: Arka plana tıkla
        if (fortuneModal) {
            fortuneModal.addEventListener('click', (e) => {
                if (e.target === fortuneModal) {
                    closeFortuneModal();
                }
            });
        }


        // Butona tıklama olayını dinliyoruz
        if (getFortuneBtn) {
            getFortuneBtn.addEventListener('click', getFortune);
        }

        async function getFortune() {
            // 1. Yükleme durumunu başlat
            getFortuneBtn.disabled = true; // Butonu kilitle
            loadingSpinner.classList.remove('hidden'); // Yükleme ikonunu göster
            buttonText.textContent = 'Falın hazırlanıyor...'; // Buton yazısını değiştir
            fortuneResult.innerHTML = '<p class="text-slate-400 italic">Yıldızlar hizalanıyor...</p>';

            // 2. Gemini API için Prompt'u (komutu) hazırlıyoruz
            const prompt = "Bir itiraf sitesi kullanıcısı için eğlenceli, astroloji falı gibi ama 'sırlar' ve 'itiraflar' temalı, tek cümlelik bir 'günün falı' yaz. Örn: 'Bugün uzun zamandır sakladığın bir şeyi paylaşmak için harika bir gün.' veya 'Geçmişten bir itiraf aklını kurcalayabilir, belki de artık bırakma vaktidir.'";

            // 3. API adresini hazırlıyoruz
            const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`;

            // 4. API'ye göndereceğimiz veri yapısı (payload)
            const payload = {
                contents: [
                    {
                        parts: [ { text: prompt } ]
                    }
                ],
                // Güvenlik ayarları: Hassas içerik üretimini engellemek için
                safetySettings: [
                    { category: "HARM_CATEGORY_HARASSMENT", threshold: "BLOCK_MEDIUM_AND_ABOVE" },
                    { category: "HARM_CATEGORY_HATE_SPEECH", threshold: "BLOCK_MEDIUM_AND_ABOVE" },
                    { category: "HARM_CATEGORY_SEXUALLY_EXPLICIT", threshold: "BLOCK_MEDIUM_AND_ABOVE" },
                    { category: "HARM_CATEGORY_DANGEROUS_CONTENT", threshold: "BLOCK_MEDIUM_AND_ABOVE" }
                ]
            };

            // 5. API isteğini yap (try-catch ile hata kontrolü)
            try {
                const response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                if (!response.ok) {
                    throw new Error(`API hatası: ${response.status} ${response.statusText}`);
                }

                const result = await response.json();
                
                // API'den gelen metni ayıkla
                if (result.candidates && result.candidates.length > 0 && result.candidates[0].content.parts[0].text) {
                    const fortuneText = result.candidates[0].content.parts[0].text;
                    
                    // 6. Sonucu ekrana yazdır
                    fortuneResult.innerHTML = `<p class="text-lg text-slate-800 font-medium text-center">${fortuneText}</p>`;
                } else {
                    // Cevap geldi ama metin yoksa (genellikle güvenlik filtresi)
                    throw new Error("Geçerli bir fal metni alınamadı. Lütfen tekrar deneyin.");
                }

            } catch (error) {
                console.error('İtiraf Falı Hatası:', error);
                // 7. Hata durumunda kullanıcıyı bilgilendir
                fortuneResult.innerHTML = `<p class="text-red-500 font-medium text-center">Bir hata oluştu. Lütfen tekrar deneyin.</p>`;
            } finally {
                // 8. Yükleme durumunu bitir
                getFortuneBtn.disabled = false; // Buton kilidini aç
                loadingSpinner.classList.add('hidden'); // Yükleme ikonunu gizle
                buttonText.textContent = 'Yeni Bir Fal İste'; // Buton yazısını güncelle
            }
        }
    </script>

<?php include 'templates/footer.php'; ?>





