<?php
// ana-dizin/search.php - Kullanıcının gördüğü, tasarıma sahip arama sonuçları sayfası.

// init.php'yi çağır (veritabanı bağlantısı için değil, sayfa ayarları için)
require_once 'includes/init.php';

// Arama sorgusunu URL'den al (Güvenlik için temizle)
$query = isset($_GET['q']) ? htmlspecialchars(trim($_GET['q'])) : '';

// Sayfa başlığını ayarla
$page_title = "Arama Sonuçları: " . $query;

// Sitenin Header'ını (menü, stiller) dahil et
require_once 'templates/header.php'; 
?>

<!-- === ANA İÇERİK BAŞLANGICI === -->
<main class="container mx-auto px-4 py-8 max-w-4xl">

    <div class="mb-6">
        <h1 class="text-3xl font-bold text-slate-800">
            Arama Sonuçları
        </h1>
        <?php if (!empty($query)): ?>
            <p class="text-lg text-slate-600 mt-1">"<?php echo $query; ?>" için bulunanlar:</p>
        <?php else: ?>
            <p class="text-lg text-slate-600 mt-1">Lütfen bir arama terimi girin.</p>
        <?php endif; ?>
    </div>

    <!-- 
    ============================================================
    SONUÇLARIN GÖSTERİLECEĞİ ALAN
    JavaScript bu alana API'den gelen veriyi HTML olarak ekleyecek
    ============================================================
    -->
    <div id="search-results-container" class="grid grid-cols-1 gap-6">
        
        <!-- Yükleniyor... (JavaScript bunu kaldıracak) -->
        <div id="loading-spinner" class="text-center py-10 col-span-1">
            <div class="spinner w-12 h-12 mx-auto" style="border-top-color: #10B981; border-width: 4px;"></div>
            <p class="text-slate-500 mt-3 font-medium">Sonuçlar yükleniyor...</p>
        </div>

        <!-- Sonuç Bulunamadı (Gizli, JavaScript bunu gösterecek) -->
        <div id="no-results-message" class="text-center py-10 col-span-1 hidden">
            <svg class="w-16 h-16 text-slate-400 mx-auto" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"></path>
            </svg>
            <h3 class="mt-4 text-xl font-bold text-slate-700">Sonuç Bulunamadı</h3>
            <p class="text-slate-500 mt-1">Aramanızla eşleşen bir itiraf bulunamadı. Lütfen farklı bir kelime deneyin.</p>
        </div>

    </div>
    <!-- /#search-results-container -->

</main>
<!-- === ANA İÇERİK BİTİŞİ === -->


<!-- 
============================================================
JAVASCRIPT BÖLÜMÜ
Burası API'yi (Mutfak) çağıran "Garson" kodudur.
============================================================
-->
<script>
    // Sayfa yüklendiğinde bu fonksiyonu çalıştır
    document.addEventListener('DOMContentLoaded', function() {
        
        // URL'den arama sorgusunu al
        const urlParams = new URLSearchParams(window.location.search);
        const searchQuery = urlParams.get('q');

        // Gerekli HTML elementlerini seç
        const resultsContainer = document.getElementById('search-results-container');
        const loadingSpinner = document.getElementById('loading-spinner');
        const noResultsMessage = document.getElementById('no-results-message');

        // Arama sorgusu boşsa, arama yapma
        if (!searchQuery) {
            loadingSpinner.style.display = 'none'; // Yükleniyor'u gizle
            noResultsMessage.classList.remove('hidden'); // "Terim girin" mesajını göster (mesajı güncelleyebiliriz)
            noResultsMessage.querySelector('h3').textContent = 'Arama Yapmadınız';
            noResultsMessage.querySelector('p').textContent = 'Lütfen arama kutusuna bir terim yazıp tekrar deneyin.';
            return;
        }

        // --- API'Yİ (MUTFAK) ÇAĞIR ---
        // fetch, /api/search.php dosyasına bağlanır
        fetch(`/api/search.php?q=${encodeURIComponent(searchQuery)}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network hatası oluştu.');
                }
                return response.json(); // Gelen JSON verisini işle
            })
            .then(data => {
                // Yükleniyor animasyonunu gizle
                loadingSpinner.style.display = 'none';

                if (data.success && data.confessions.length > 0) {
                    // BAŞARILI: İtiraflar bulundu
                    displayResults(data.confessions);
                } else {
                    // BAŞARILI: İtiraf bulunamadı
                    noResultsMessage.classList.remove('hidden');
                }
            })
            .catch(error => {
                // HATA: API'ye bağlanılamadı
                console.error('API Hatası:', error);
                loadingSpinner.style.display = 'none';
                noResultsMessage.classList.remove('hidden');
                noResultsMessage.querySelector('h3').textContent = 'Bir Hata Oluştu';
                noResultsMessage.querySelector('p').textContent = 'Sonuçlar yüklenirken bir sorun oluştu. Lütfen daha sonra tekrar deneyin.';
            });

    });

    // Gelen itiraf verisini HTML'e dönüştüren fonksiyon
    function displayResults(confessions) {
        const resultsContainer = document.getElementById('search-results-container');
        
        // Önceki içeriği (yükleniyor vs) temizle
        resultsContainer.innerHTML = ''; 

        let htmlContent = '';

        // Her bir itiraf için bir HTML kartı oluştur
        confessions.forEach(confession => {
            // (Güvenlik için veriler PHP'de htmlspecialchars'dan geçti, burada tekrar gerek yok)
            
            // Kullanıcı adını belirle (Anonim mi?)
            const username = confession.is_anonymous == '1' ? 'Anonim' : `@${confession.username}`;
            const usernameClass = confession.is_anonymous == '1' ? 'italic text-slate-500' : 'font-bold text-emerald-600';

            // Beğeni (is_liked) durumuna göre ikon rengi
            const likeIconClass = confession.is_liked == '1' ? 'liked' : '';

            // Kart HTML'ini oluştur (header.php'deki stillere benzer)
            htmlContent += `
                <div class="flow-card bg-white rounded-lg shadow-md overflow-hidden transition-shadow duration-300">
                    <div class="p-5">
                        <div class="flex justify-between items-center mb-3">
                            <span class="${usernameClass}">${username}</span>
                            <span class="text-sm text-slate-400">${confession.time_ago}</span>
                        </div>
                        <p class="text-slate-700 leading-relaxed">
                            ${confession.content}
                        </p>
                    </div>
                    <div class="bg-slate-50 border-t border-slate-100 px-5 py-3 flex justify-between items-center">
                        <div class="flex space-x-4 text-slate-500">
                            <!-- Beğeni Butonu (Bu bir demo, like.php'ye bağlanması gerekir) -->
                            <button class="like-btn flex items-center space-x-1 group ${likeIconClass}" data-id="${confession.id}">
                                <svg class="w-5 h-5 group-hover:text-pink-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 010-6.364A4.5 4.5 0 017.5 0a4.5 4.5 0 013.182 1.318L12 2.682l1.318-1.364A4.5 4.5 0 0116.5 0a4.5 4.5 0 013.182 1.318A4.5 4.5 0 0119.682 6.318L12 14.l-7.682-7.682z"></path></svg>
                                <span class="group-hover:text-pink-500 transition-colors">${confession.likes}</span>
                            </button>
                            <!-- Yorumlar (Bu bir demo, single.php'ye bağlanması gerekir) -->
                            <a href="single.php?id=${confession.id}" class="flex items-center space-x-1 group">
                                <svg class="w-5 h-5 text-slate-400 group-hover:text-blue-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>
                                <span class="group-hover:text-blue-500 transition-colors">${confession.comments}</span>
                            </a>
                        </div>
                    </div>
                </div>
            `;
        });

        // Oluşturulan tüm HTML'i konteynere yerleştir
        resultsContainer.innerHTML = htmlContent;
    }

</script>


<?php 
// Sitenin Footer'ını (alt kısım) dahil et
require_once 'templates/footer.php'; 
?>

