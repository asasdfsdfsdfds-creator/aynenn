<?php
// index.php - Sitenin ana giriş noktası (Akış).
// GÜNCELLEME: Landing page, login/register ile aynı "split-screen" tasarıma güncellendi.
// YENİ GÜNCELLEME: SEO'yu iyileştirmek için "Nedir?" ve "Neler Konuşuluyor?" bölümleri eklendi.
require_once 'includes/init.php';
require_once 'includes/functions.php';

// Eğer kullanıcı giriş yapmamışsa, SADECE landing page'i göster ve işlemi bitir.
if (!$user_is_logged_in) {

    // --- SEO Ayarları (Giriş Yapılmamış Ana Sayfa) ---
    $page_title = "Aynenn.com - Anonim İtiraf Platformu, Yalnız Değilsin";
    $meta_description = "Türkiye'nin en samimi anonim itiraf platformu. Filtreler olmadan, yargılanmadan içini dök. Topluluğa katıl, yalnız değilsin.";
    $canonical_url = $base_url ?? 'https://aynenn.com'; // $base_url tanımlı değilse varsayılan
    // --- SEO Ayarları Sonu ---

    include 'templates/header.php'; // Sadece CSS ve <head> için
    ?>
    
    <!-- YENİ: Stil Geliştirmeleri (Tasarım Değişikliği) -->
    <style>
        /* Arka planın body'den gelmesi yerine burada tanımlayalım */
        body {
            background-color: #f3f4f6; /* bg-gray-100 */
        }

        /* Kart (sağ panel) için giriş animasyonu */
        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-card-in {
            animation: cardFadeIn 0.7s ease-out forwards;
        }

        /* Butonlara ekstra "pop" efekti */
        .auth-button {
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px -5px rgb(52 211 153 / 0.4);
            border-radius: 0.5rem; /* rounded-md */
        }
        
        .auth-button.bg-slate-800 {
             box-shadow: 0 4px 15px -5px rgb(0 0 0 / 0.2);
        }

        .auth-button:hover:not(:disabled) {
            transform: translateY(-2px) scale(1.01);
            box-shadow: 0 6px 20px -5px rgb(52 211 153 / 0.6);
        }

        .auth-button.bg-slate-800:hover:not(:disabled) {
            box-shadow: 0 6px 20px -5px rgb(0 0 0 / 0.3);
        }
        
        .auth-button:active:not(:disabled) {
            transform: translateY(0px) scale(1);
        }
        
        /* --- Slogan Animasyonu için CSS --- */
        #animated-slogan {
            transition: opacity 0.5s ease-in-out, transform 0.5s ease-in-out;
        }
        .slogan-out {
            opacity: 0;
            transform: translateY(10px);
        }
    </style>
    <!-- YENİ Stiller Son -->


    <!-- YENİ: İki Bölümlü Ana Konteyner -->
    <div class="min-h-screen flex">

        <!-- 1. SOL BÖLÜM (Görsel Alan - Marka) -->
        <div class="hidden lg:flex w-1/2 flex-col justify-center items-center bg-gradient-to-br from-[#34D399] to-emerald-600 p-12 text-white relative overflow-hidden">
            <!-- Dekoratif daireler -->
            <div class="absolute -top-20 -left-20 w-72 h-72 bg-white/10 rounded-full opacity-50"></div>
            <div class="absolute -bottom-20 -right-20 w-72 h-72 bg-white/10 rounded-full opacity-50"></div>
            
            <div class="z-10 text-center">
                <h1 class="text-6xl font-bold">aynenn<span class="font-light">.com</span></h1>
                <!-- Slogan animasyonu buraya taşındı -->
                <p id="animated-slogan" class="text-xl sm:text-2xl font-light text-emerald-100 mt-4 max-w-md mx-auto min-h-[56px] sm:min-h-[64px]">
                    Anonim itiraf platformuna hoş geldin.
                </p>
            </div>
        </div>

        <!-- 2. SAĞ BÖLÜM (Eylem Alanı - Mobil'de tam ekran) -->
        <div class="w-full lg:w-1/2 flex flex-col items-center justify-center bg-gray-100 p-4 py-12">
            
            <!-- Eylem Kartı -->
            <div class="max-w-md w-full bg-white p-8 sm:p-12 shadow-xl rounded-2xl animate-card-in m-4">
                
                <!-- Logo (Mobil ve tablet için burada) -->
                <div class="flex justify-center items-baseline auth-logo lg:hidden mb-6">
                    <h1 class="text-5xl font-bold text-[#34D399]">aynenn</h1>
                    <span class="text-3xl font-semibold text-slate-600 ml-1">.com</span>
                </div>
                
                <div class="space-y-6">
                    <!-- Giriş Yap Kutusu -->
                    <div>
                        <p class="text-slate-700 text-base mb-4 text-center">
                            Zaten bir hesabın var mı?
                        </p>
                        <!-- YENİ: Buton stili güncellendi (py-3, rounded-lg) -->
                        <a href="login.php" class="auth-button w-full bg-slate-800 text-white font-semibold py-3 px-6 rounded-lg transition duration-500 ease-in-out hover:bg-slate-900 text-center block text-base">
                            Giriş Yap
                        </a>
                    </div>
                    
                    <!-- YENİ: Ayırıcı Eklendi -->
                    <div class="flex items-center">
                        <span class="flex-grow bg-gray-200 h-px"></span>
                        <span class="mx-4 text-gray-500 text-sm">veya</span>
                        <span class="flex-grow bg-gray-200 h-px"></span>
                    </div>

                    <!-- Kayıt Ol Kutusu -->
                    <div>
                        <p class="text-slate-600 text-base mb-4 text-center">
                            Topluluğa katıl, yalnız olmadığını gör.
                        </p>
                        <!-- YENİ: Buton stili güncellendi (py-3, rounded-lg, text-white) -->
                        <a href="register.php" class="auth-button w-full bg-[#34D399] text-white font-bold py-3 px-6 rounded-lg transition duration-500 ease-in-out transform hover:bg-emerald-500 text-center block text-base">
                            Hemen Ücretsiz Katıl
                        </a>
                    </div>
                </div>

                <!-- ************************************ -->
                <!-- YENİ: SEO İÇERİK ALANI BAŞLANGICI -->
                <!-- ************************************ -->
                <div class="mt-8 pt-6 border-t border-gray-200">
            
                    <!-- "Aynenn.com Nedir?" Bölümü -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-2 text-center">Aynenn.com Nedir?</h3>
                    <p class="text-sm text-gray-600 text-center mb-6">
                        Aynenn.com, yargılanma korkusu olmadan içini dökebileceğin bir <strong>anonim itiraf platformudur</strong>. Topluluğa katıl, sırlarını paylaş ve yalnız olmadığını gör.
                    </p>

                    <!-- "Neler Konuşuluyor?" Bölümü -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 text-center">Neler Konuşuluyor?</h3>
                    <div class="flex flex-wrap justify-center gap-2">
                        <!-- Bu etiketler, Google'ın sitenizin ne hakkında olduğunu anlaması için kritik öneme sahiptir. -->
                        <span class="flex items-center bg-red-100 text-red-800 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"></path></svg>
                            Aşk & İlişkiler
                        </span>
                        <span class="flex items-center bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3.5a1 1 0 00.788 1.84L10 3.811l6.606 3.609a1 1 0 00.788-1.84l-7-3.5zM3 9.381l6.606 3.609a1 1 0 00.788 0L17 9.381V14a1 1 0 01-2 0v-3.714l-4.212 2.302a1 1 0 01-.788 0L3 9.597V14a1 1 0 01-2 0V9a1 1 0 011-1v.381z"></path></svg>
                            Okul Hayatı
                        </span>
                        <span class="flex items-center bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path></svg>
                            Aile Sırları
                        </span>
                        <span class="flex items-center bg-gray-100 text-gray-800 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.707-10.293a1 1 0 00-1.414-1.414l-3 3a1 1 0 001.414 1.414L10 9.414l.293.293a1 1 0 001.414-1.414l-1-1z" clip-rule="evenodd"></path></svg>
                            Pişmanlıklar
                        </span>
                        <span class="flex items-center bg-purple-100 text-purple-800 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3 mr-1.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 100-2zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"></path></svg>
                            Gelecek Kaygısı
                        </span>
                    </div>
                </div>
                <!-- ************************************ -->
                <!-- YENİ: SEO İÇERİK ALANI SONU -->
                <!-- ************************************ -->

            </div>
            
            <!-- Footer (Sağ panelin altına taşındı) -->
            <footer class="py-6">
                <div class="container mx-auto px-6 text-center text-slate-500 text-sm">
                     <div class="flex justify-center flex-wrap gap-x-4 gap-y-2 mb-2">
                        <a href="kullanim-kosullari.php" class="text-slate-500 hover:text-emerald-600 transition duration-500 ease-in-out">Kullanım Koşulları</a>
                        <a href="gizlilik-politikasi.php" class="text-slate-500 hover:text-emerald-600 transition duration-500 ease-in-out">Gizlilik Politikası</a>
                        <a href="kvkk-aydinlatma-metni.php" class="text-slate-500 hover:text-emerald-600 transition duration-500 ease-in-out">KVKK Metni</a>
                        <a href="cerez-politikasi.php" class="text-slate-500 hover:text-emerald-600 transition duration-500 ease-in-out">Çerez Politikası</a>
                        <a href="kunye.php" class="text-slate-500 hover:text-emerald-600 transition duration-500 ease-in-out">Künye</a>
                    </div>
                     &copy; <?php echo date("Y"); ?> aynenn.com - Tüm Hakları Saklıdır.
                </div>
            </footer>
        </div>
    </div>
    
    <?php
    // Gerekli JS değişkenlerini ayarla
    echo "<script> const pageId = 'landing'; const userIsLoggedIn = false; const currentUsername = null; const isAdmin = false; </script>";
    ?>

    <!-- Slogan Animasyonu ve ✨ AI Script'i (Artık sadece API fonksiyonunu içeriyor) -->
    <script>
    
    // ✨ YENİ: API Key (Giriş yapmış kullanıcılar için olan kısımdan alındı)
    // Not: API Key'in boş olması normaldir, ortam tarafından sağlanacaktır.
    const apiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY"; 

    // ✨ YENİ: Gemini API Çağrı Fonksiyonu (Landing Page için eklendi)
    // (Sitenin diğer bölümleri buna ihtiyaç duyduğu için SİLİNMEDİ)
    async function callGeminiApi(prompt, systemInstruction) {
        // Modeli ve API URL'yi tanımla
        const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`;
        
        const payload = {
            contents: [{ parts: [{ text: prompt }] }],
            systemInstruction: {
                parts: [{ text: systemInstruction }]
            }
        };

        try {
            // Exponential backoff (API hatalarına karşı yeniden deneme)
            let response;
            let delay = 1000;
            for (let i = 0; i < 5; i++) {
                response = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                if (response.ok) {
                    break; // Başarılı
                } else if (response.status === 429 || response.status >= 500) {
                    // API meşgul veya sunucu hatası, yeniden dene
                    await new Promise(resolve => setTimeout(resolve, delay));
                    delay *= 2;
                } else {
                    // Yeniden deneme gerektirmeyen hata (örn: 400 Bad Request)
                    // GÜNCELLEME: Daha detaylı hata fırlat
                    throw new Error(`API error: ${response.status} ${response.statusText}`);
                }
            }

            if (!response || !response.ok) {
                    // GÜNCELLEME: Daha detaylı hata fırlat
                    throw new Error(`API isteği yeniden denemelere rağmen başarısız oldu. Son durum: ${response?.status}`);
            }

            const result = await response.json();
            const text = result.candidates?.[0]?.content?.parts?.[0]?.text;

            if (text) {
                return text;
            } else {
                console.error('API yanıtı boş:', result);
                // GÜNCELLEME: Hata mesajını string olarak döndür
                return "API Hatası: Yanıtta içerik bulunamadı. (Detaylar konsolda)";
            }
        } catch (error) {
            console.error('Gemini API çağrısı başarısız:', error);
            // GÜNCELLEME: Hata mesajını string olarak döndür
            return `Bir hata oluştu: ${error.message}`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // --- Slogan Animasyonu (Mevcut kod) ---
        const slogans = [
            "Anonim itiraf platformuna hoş geldin.",
            "Filtreler olmadan, yargılanmadan, sadece sen.",
            "İtiraf et, yükünden kurtul. Yalnız değilsin.",
            "Türkiye'nin en samimi topluluğu.",
            "Binlerce itirafı oku, kendi sırrını paylaş."
        ];
        let sloganIndex = 0;
        const sloganElement = document.getElementById('animated-slogan');

        if (sloganElement) {
            // İlk sloganı hemen ayarla (kaymayı önle)
            sloganElement.textContent = slogans[0];

            setInterval(() => {
                sloganIndex = (sloganIndex + 1) % slogans.length; // Döngüyü sağla

                // 1. Dışarı fade et
                sloganElement.classList.add('slogan-out');

                // 2. Animasyon bittikten sonra metni değiştir
                setTimeout(() => {
                    sloganElement.textContent = slogans[sloganIndex];
                    // 3. İçeri fade et
                    sloganElement.classList.remove('slogan-out');
                }, 500); // CSS transition süresiyle eşleşmeli
            }, 4000); // Her 4 saniyede bir değiştir
        }
        
        // --- ✨ YENİ: Günün AI İtirafı Logic'i (KALDIRILDI) ---
        // (Bu bölümdeki AI çağırma kodları temizlendi)
        // --- ✨ YENİ: Logic Sonu ---
    });
    </script>

    <?php
    // Footer'ı dahil et
    include 'templates/footer.php';
    exit;
}

// ---- Kullanıcı GİRİŞ YAPMIŞSA (Orijinal Kodunuz) ----
// (Bu kısım değişmedi)
$page_title = "Akış - Aynenn.com";
$meta_description = "En son paylaşılan anonim itirafları gör, sohbete katıl ve içini dök. Topluluğun nabzını buradan tut.";
$canonical_url = $base_url ?? 'https://aynenn.com';
require_once 'includes/sidebar_data.php';
include 'templates/header.php';
?>

    <div id="mainContent" data-page="latest">
        <?php include 'templates/main_header.php'; ?>

        <main class="max-w-6xl mx-auto px-4 lg:px-6 py-4 sm:py-8">
            <div class="lg:grid lg:grid-cols-3 lg:gap-8">

                <!-- Sol Sütun (Akış) -->
                <div class="lg:col-span-2">

                    <!-- Mobil için Kenar Çubuğu (Akışın üstünde) -->
                    <div class="lg:hidden mb-6">
                        <?php include 'templates/sidebar.php'; ?>
                    </div>

                    <div class="mb-6 bg-white rounded-lg shadow-sm p-2 flex space-x-2 border border-slate-200">
                        <button id="tab-latest" data-tab="latest" class="tab-btn w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-[#34D399] text-[#34D399] flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Akış (En Yeniler)</span>
                        </button>
                        <button id="tab-popular" data-tab="popular" class="tab-btn w-full py-2 px-4 rounded-md font-bold text-sm transition-colors border-b-2 border-transparent text-slate-500 hover:text-slate-700 flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.657 7.343A8 8 0 0117.657 18.657z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 16.121A3 3 0 1014.12 11.88l-4.242 4.242z"></path></svg>
                            <span>Popüler (7 Gün)</span>
                        </button>
                    </div>

                    <div id="confession-grid" class="space-y-4 md:space-y-6">
                        <!-- Akış kartları buraya yüklenecek -->
                    </div>

                    <div class="text-center mt-8 sm:mt-12">
                        <button id="loadMoreBtn" class="bg-emerald-50 text-[#34D399] font-bold py-2 px-6 sm:py-3 sm:px-8 rounded-full hover:bg-emerald-100 transition duration-300 transform hover:scale-105">
                            Daha Fazla Yükle
                        </button>
                    </div>
                </div>

                <!-- Sağ Sütun (Kenar Çubuğu - Sadece Masaüstü) -->
                <div class="hidden lg:block lg:col-span-1">
                    <?php include 'templates/sidebar.php'; ?>
                </div>

            </div> <!-- Grid sonu -->
        </main>

        <footer class="bg-white mt-8 sm:mt-12 py-6 border-t border-slate-200">
            <div class="max-w-6xl mx-auto px-4 lg:px-6 text-center text-slate-500">
                <!-- GÜNCELLENDİ: Footer Linkleri Eklendi -->
                <div class="flex justify-center flex-wrap gap-x-4 gap-y-2 mb-4">
                    <a href="kullanim-kosullari.php" class="text-sm text-slate-500 hover:text-emerald-600">Kullanım Koşulları</a>
                    <a href="gizlilik-politikasi.php" class="text-sm text-slate-500 hover:text-emerald-600">Gizlilik Politikası</a>
                    <a href="kvkk-aydinlatma-metni.php" class="text-sm text-slate-500 hover:text-emerald-600">KVKK Metni</a>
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

                <!-- === YENİ: HAFTANIN TEMASI ÖNERİ KUTUSU === -->
                <div id="theme-suggestion-container" class="hidden mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-sm transition-all duration-300">
                    <span class="font-bold text-emerald-700">Haftanın Teması Önerisi:</span>
                    <span id="theme-suggestion-text" class="text-emerald-600"></span>
                </div>
                <!-- === BİTİŞ === -->

                <!-- === YENİ: AI KATEGORİ BİLGİLENDİRMESİ === -->
                <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm flex items-start space-x-2">
                    <svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-blue-800">
                        <strong class="font-semibold">Bilgilendirme:</strong> Kategori seçmenize gerek yoktur. Yapay zeka, itirafınızı analiz ederek en uygun konuya ('Aşk', 'Aile', 'Pişmanlık' vb.) otomatik olarak atayacaktır.
                    </p>
                </div>
                <!-- === BİTİŞ === -->

                <!-- ✨ Gemini API Özellikleri Başlangıcı -->
                <div class="my-4 space-y-2 sm:space-y-0 sm:space-x-2 flex flex-col sm:flex-row">
                    <button type="button" id="geminiRephraseBtn" class="flex-1 bg-indigo-100 text-indigo-700 font-semibold py-2 px-4 rounded-lg hover:bg-indigo-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        <span>✨ Yazımı Geliştir</span>
                    </button>
                    <button type="button" id="geminiPerspectiveBtn" class="flex-1 bg-emerald-100 text-emerald-700 font-semibold py-2 px-4 rounded-lg hover:bg-emerald-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path></svg>

                        <span>✨ Destek Al</span>
                    </button>
                </div>
                
				
				
                <!-- Gemini Yanıt Alanı -->
                <div id="geminiResponseArea" class="hidden my-4 p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <div id="geminiLoader" class="hidden text-center">
                        <svg class="animate-spin h-5 w-5 text-slate-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="text-slate-600 text-sm mt-2">✨ Yanıt hazırlanıyor...</p>
                    </div>
                    <div id="geminiResponseContent" class="text-slate-700 text-sm prose prose-sm"></div>
                </div>
                <!-- ✨ Gemini API Özellikleri Sonu -->

                <div class="flex flex-col sm:flex-row justify-between items-center sm:space-y-0 space-y-4">
                    <div id="confession-anonymous-div" class="flex items-center">
                        <input id="confession-anonymous" type="checkbox" class="h-4 w-4 text-[#34D399] border-gray-300 rounded focus:ring-[#34D399]">
                        <label for="confession-anonymous" class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</label>
                    </div>
                    <button type"submit" id="submitBtn" class="bg-[#34D399] w-full sm:w-auto text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg transform hover:scale-105 flex items-center justify-center min-w-[120px]"></button>
                </div>
            </form>
        </div>
    </div>

<!-- ✨ YENİ: Gemini API İşlevselliği için JavaScript -->
<!-- (NOT: API fonksiyonu yukarıya, landing page script'ine taşındı) -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Sadece giriş yapmış kullanıcılar için modal script'leri (modal varsa çalışır)
    if (document.getElementById('confessionModal')) {
        
        const rephraseBtn = document.getElementById('geminiRephraseBtn');
        const perspectiveBtn = document.getElementById('geminiPerspectiveBtn');
        const confessionText = document.getElementById('confession');
        const responseArea = document.getElementById('geminiResponseArea');
        const loader = document.getElementById('geminiLoader');
        const responseContent = document.getElementById('geminiResponseContent');

        // Not: API Key artık sayfanın başındaki global script'te tanımlı.

        // --- Özel Uyarı Modalı ---
        // alert() kullanmak yerine daha şık bir modal göster
        function showCustomAlert(message) {
            // Basit bir geçici çözüm: Konsola yazdır ve response alanını kullan
            console.warn(message);
            responseArea.style.display = 'block';
            loader.style.display = 'none';
            responseContent.innerHTML = `<p class="text-red-600">${message}</p>`;
            
            // 3 saniye sonra mesajı gizle
            setTimeout(() => {
                if (responseContent.innerHTML.includes(message)) {
                    responseArea.style.display = 'none';
                    responseContent.innerHTML = '';
                }
            }, 3000);
        }

        // Gemini API Çağrı Fonksiyonu (Artık globalde olduğu için bu bloğa gerek yok)
        // async function callGeminiApi(...) { ... }

        // --- YENİ: Haftanın Temasını Modal Açıldığında Gösterme (DÜZELTİLDİ) ---
        const modalElement = document.getElementById('confessionModal');
        const themeContainer = document.getElementById('theme-suggestion-container');
        const themeText = document.getElementById('theme-suggestion-text');

        // Modal'ın görünürlüğünü izle (açılıp kapandığını anlamak için)
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                // Sadece 'class' değişikliğiyle ilgilen
                if (mutation.attributeName === 'class') {
                    const isHidden = modalElement.classList.contains('hidden');
                    
                    // Modal AÇILDIĞINDA
                    if (!isHidden && themeContainer && themeText) {
                        // GÜNCELLEME: window değişkeni yerine localStorage'dan oku (Zamanlama hatasını çözer)
                        const savedTheme = localStorage.getItem('weeklyTheme');
                        
                        if (savedTheme) {
                            themeText.textContent = ` "${savedTheme}"`;
                            themeContainer.classList.remove('hidden'); // Öneri kutusunu görünür yap
                        }
                    } 
                    // Modal KAPANDIĞINDA
                    else if (isHidden && themeContainer) {
                        themeContainer.classList.add('hidden'); // Bir sonraki açılış için kutuyu tekrar gizle
                    }
                }
            }
        });

        // Gözlemciyi modalElement üzerinde başlat
        if (modalElement) {
            observer.observe(modalElement, { attributes: true }); // 'class' değişikliklerini dinle
        }
        // --- YENİ KOD BİTİŞİ ---


        // ✨ Yazımı Geliştir Butonu
        rephraseBtn.addEventListener('click', async () => {
            const originalText = confessionText.value;
            if (originalText.trim().length < 10) {
                showCustomAlert('Lütfen yeniden yazmak için en az 10 karakter girin.');
                return;
            }

            // Sistem Talimatı: Gemini'nin rolünü belirler
            const systemPrompt = "You are an expert Turkish editor. Rephrase the following confession to be clearer and more expressive, while preserving its original anonymous meaning and tone. Respond only with the rephased text, without any introductory phrases.";
            
            // Global API fonksiyonunu çağır
            loader.style.display = 'block'; // Yükleyiciyi manuel yönet
            responseArea.style.display = 'block';
            responseContent.innerHTML = '';
            
            const rephrasedText = await callGeminiApi(originalText, systemPrompt);
            
            loader.style.display = 'none';
            if (rephrasedText && !rephrasedText.includes("hata oluştu")) {
                confessionText.value = rephrasedText; // Metin alanını güncelle
                responseArea.style.display = 'none'; // İşlem bitti, yanıt alanını gizle
            } else {
                responseContent.innerHTML = 'Metin geliştirilemedi. Lütfen tekrar deneyin.';
            }
        });

        // ✨ Destek Al Butonu
        perspectiveBtn.addEventListener('click', async () => {
            const originalText = confessionText.value;
            if (originalText.trim().length < 10) {
                showCustomAlert('Lütfen destek almak için en az 10 karakter girin.');
                return;
            }

            // Sistem Talimatı: Gemini'nin rolünü belirler
            const systemPrompt = "Act as a very empathetic, supportive, and non-judgmental friend. The user is sharing an anonymous confession with you. Read it and provide a kind, single-paragraph response in Turkish that makes them feel heard and less alone. Do not give advice, just offer support. Do not use markdown or bullet points.";
            
            // Global API fonksiyonunu çağır
            loader.style.display = 'block'; // Yükleyiciyi manuel yönet
            responseArea.style.display = 'block';
            responseContent.innerHTML = '';

            const perspectiveText = await callGeminiApi(originalText, systemPrompt);
            
            loader.style.display = 'none';
            if (perspectiveText) {
                // Yanıtı \n (yeni satır) karakterlerini <br> ile değiştirerek göster
                responseContent.innerHTML = perspectiveText.replace(/\n/g, '<br>');
            } else {
                responseContent.innerHTML = 'Yanıt alınamadı. Lütfen tekrar deneyin.';
            }
        });
    }
});
</script>

<?php include 'templates/footer.php'; ?>