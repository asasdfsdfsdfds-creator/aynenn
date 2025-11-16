<?php
// templates/header.php - Sitenin üst kısmını, menüyü ve stil dosyalarını içerir.
// $page_name değişkeni artık init.php'den geliyor.
// GÜNCELLEME: Login/Register sayfası stilleri eklendi.
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- === SEO ETİKETLERİ BAŞLANGIÇ === -->
    <title><?php echo htmlspecialchars($page_title ?? $page_title_default); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description ?? $meta_description_default); ?>">
    <?php if (isset($meta_robots)): ?>
    <meta name="robots" content="<?php echo htmlspecialchars($meta_robots); ?>">
    <?php endif; ?>
    <?php if (isset($canonical_url)): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <?php endif; ?>
	
	<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-LPL507KRH4"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-LPL507KRH4');
</script>
	
    <!-- === SEO ETİKETLERİ BİTİŞ === -->

<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-LPL507KRH4"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-LPL507KRH4');
</script>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Playfair+Display:wght@800&display=swap" rel="stylesheet">
    <style>
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Poppins', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            background-color: #f1f5f9; /* Varsayılan arka plan rengi (slate-100 yerine) */
        }
        /* Login/Register için Gradient Arka Plan */
        body.auth-page {
            background: linear-gradient(135deg, #e0f2fe 0%, #e0fdf4 100%); /* Açık Mavi -> Açık Yeşil */
        }
        
        /* Mobil alt bar için body'ye boşluk ekle (sadece mobilde) */
        @media (max-width: 767px) {
            body {
                /* h-16 (64px) olan mobil bar yüksekliği kadar boşluk bırakır */
                padding-bottom: 64px !important; 
            }
        }
        
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #e2e8f0; }
        ::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #64748b; }

        .discover-card, .flow-card { break-inside: avoid; position: relative; }
        #animated-gradient-bg { /* Landing page için animasyonlu gradient */
            position: absolute; inset: 0;
            background: linear-gradient(45deg, #34d399, #38bdf8, #34d399);
            background-size: 400% 400%;
            animation: gradient-flow 15s ease infinite; z-index: 1;
        }
        @keyframes gradient-flow { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }

        header.scrolled { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1); }
        .like-btn.liked svg, .like-btn.liked span { color: #ec4899; fill: #ec4899; }
        .options-menu {
            position: absolute; display: none; right: 0; top: 100%; margin-top: 4px;
            background-color: white; border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05);
            z-index: 10; width: 120px; overflow: hidden; border: 1px solid #e5e7eb;
        }
        .options-menu.active { display: block; }

        .flow-card:hover, .discover-card:hover {
            box-shadow: 0 10px 15px -3px rgba(52, 211, 153, 0.2), 0 4px 6px -2px rgba(52, 211, 153, 0.1);
        }

        .skeleton-card { background-color: #ffffff; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.05); }
        .skeleton-card.pinterest-style { break-inside: avoid; }
        .skeleton-line { background-color: #e5e7eb; border-radius: 0.25rem; animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 50% { opacity: .5; } }

        #toast-container { position: fixed; top: 20px; right: 20px; z-index: 1000; display: flex; flex-direction: column; gap: 10px; }
        .toast { padding: 16px; border-radius: 8px; color: white; font-weight: 500; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 10px; animation: slideInRight 0.5s ease-out, fadeOut 0.5s ease-in 3.5s forwards; }
        .toast.success { background-color: #34D399; }
        .toast.error { background-color: #ef4444; }
        /* GÜNCELLEME: Yeni Karma Stili */
        .toast.karma { background-color: #f59e0b; } /* Tailwind 'yellow-600' */
        
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; transform: translateY(-20px); } }

        /* Ana içerikteki başlık stili (Opsiyonel: İstersen kaldırabilirsin) */
        /* main h1 { padding-bottom: 0.5rem; border-bottom: 2px solid #34D399; display: inline-block; } */
        .new-badge { background-color: #facc15; color: #713f12; font-size: 0.7rem; font-weight: 600; padding: 1px 6px; border-radius: 9999px; line-height: 1; }

        /* --- Login/Register İyileştirmeleri --- */
        .auth-card { /* Form kartı stili */
            position: relative; /* Üst çizgi için */
            overflow: hidden; /* Üst çizginin taşmasını engelle */
            transition: box-shadow 0.3s ease-in-out; /* Hover efekti için */
        }
        .auth-card::before { /* Form kartı üst vurgu çizgisi */
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px; /* Çizgi kalınlığı */
            background-color: #34D399; /* Ana tema rengi */
            transform: scaleX(0); /* Başlangıçta gizli */
            transform-origin: left;
            transition: transform 0.4s ease-out;
        }
        .auth-card:hover::before { /* Hover'da çizgiyi göster */
             transform: scaleX(1);
        }
         .auth-card:hover { /* Hover'da hafif gölge */
             box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
         }

        .auth-button { /* Butonlar için hover efekti */
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out;
        }
        .auth-button:hover:not(:disabled) {
            transform: translateY(-2px); /* Hafif yukarı kalkma */
            box-shadow: 0 4px 10px rgba(52, 211, 153, 0.4); /* Tema rengi gölge */
        }
         .password-toggle-icon { /* Şifre gösterme ikonu stili */
             cursor: pointer;
             position: absolute;
             right: 0;
             top: 0;
             bottom: 0;
             padding-right: 0.75rem; /* pr-3 */
             display: flex;
             align-items: center;
             color: #9ca3af; /* gray-400 */
             z-index: 11; /* Input'un z-index'inden (10) yüksek olmalı */
         }
         .password-toggle-icon:hover {
             color: #6b7280; /* gray-500 */
         }
        /* --- Login/Register İyileştirmeleri Sonu --- */

        /* Landing Page Stilleri (Eski kodlar buradaydı, korunuyor) */
        #landingPageContent { position: relative; z-index: 2; }
        .scrolling-column-wrapper { height: 600px; mask-image: linear-gradient(to bottom, transparent, black 20%, black 80%, transparent); -webkit-mask-image: linear-gradient(to bottom, transparent, black 20%, black 80%, transparent); }
        .scrolling-column { animation: scroll-up 40s linear infinite; }
        @keyframes scroll-up { 0% { transform: translateY(0); } 100% { transform: translateY(-50%); } }
        .mock-card { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); }
        #word-container { position: relative; height: 8rem; margin-bottom: 2rem; font-family: 'Playfair Display', serif; font-weight: 800; font-size: 3rem; }
        @media (min-width: 768px) { #word-container { font-size: 4.5rem; } }
        #word-container .word { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
        @media (min-width: 768px) { #word-container .word { justify-content: flex-start; } }
        #word-container .word { opacity: 0; animation: word-cycle-smooth 9s cubic-bezier(0.45, 0, 0.55, 1) infinite; }
        #word-container .word:nth-child(1) { animation-delay: 0s; }
        #word-container .word:nth-child(2) { animation-delay: 3s; }
        #word-container .word:nth-child(3) { animation-delay: 6s; }
        @keyframes word-cycle-smooth { 0%   { opacity: 0; transform: translateY(20px); } 8%   { opacity: 1; transform: translateY(0px); } 25%  { opacity: 1; transform: translateY(0px); } 33.3% { opacity: 0; transform: translateY(-20px); } 100% { opacity: 0; } }

        /* === YENİ: HAFTALIK TEMA BARI STİLİ === */
        #weekly-theme-banner {
            display: none; /* Başlangıçta gizli, JS ile gösterilecek */
            animation: fadeInDown 0.5s ease-out;
            /* body'ye .theme-banner-padding eklendiğinde üst boşluğu ayarla */
            transition: transform 0.5s ease-in-out; 
        }
        
        body.theme-banner-padding {
             /* Barın yüksekliği (40px) */
            padding-top: 40px; 
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes fadeOutUp {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-100%);
            }
        }
        #weekly-theme-banner.closing {
            animation: fadeOutUp 0.3s ease-in forwards;
        }
        
        /* Yükleniyor animasyonu */
        .spinner {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(16, 185, 129, 0.3);
            border-radius: 50%;
            border-top-color: #10B981;
            animation: spin 1s ease-in-out infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

    </style>
</head>
<body class="text-slate-800 <?php echo ($page_name == 'login.php' || $page_name == 'register.php' || $page_name == 'forgot_password.php' || $page_name == 'reset_password.php') ? 'auth-page' : ''; ?>">


</div>

<!-- === GÜNCELLEME: 'İlham Al' ve 'Platoniğim' Modallarının HTML kodları buradan KALDIRILDI === -->


<!-- === GEMINI API ve MODAL SCRIPT'LERİ === -->
<script>
// === YENİ: Haftanın Temasını `index.php`'nin okuyabilmesi için global yap ===
var currentWeeklyTheme = ""; 

// === GÜNCELLEME: 'Toast' (Bildirim) Fonksiyonu ===
function showCustomToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    let toastClass = 'success'; // Varsayılan
    
    // İkon
    let icon = '';
    if (type === 'success') {
        icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
        toastClass = 'success';
    } else if (type === 'error') {
        icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
        toastClass = 'error';
    } else if (type === 'karma') {
        // YENİ: Karma ikonu (Kupa)
        icon = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>';
        toastClass = 'karma'; // .toast.karma stilini kullan
    }
    
    toast.className = `toast ${toastClass}`;
    toast.innerHTML = `${icon} <span>${message}</span>`;
    
    container.appendChild(toast);
    
    // 4 saniye sonra tostu kaldır
    setTimeout(() => {
        toast.remove();
    }, 4000);
}


document.addEventListener('DOMContentLoaded', (event) => {

    // === HAFTANIN TEMASI BARI (JavaScript Logic) ===
    const themeBanner = document.getElementById('weekly-theme-banner');
    const themeText = document.getElementById('weekly-theme-text');
    const closeThemeBannerBtn = document.getElementById('close-theme-banner');

    if (themeBanner) {
        const cacheKey = 'weeklyTheme';
        const cacheTimestampKey = 'weeklyThemeTimestamp';
        const bannerClosedKey = 'weeklyThemeClosed';
        const sevenDaysInMs = 7 * 24 * 60 * 60 * 1000;

        const savedTheme = localStorage.getItem(cacheKey);
        const savedTimestamp = localStorage.getItem(cacheTimestampKey);
        
        const now = new Date().getTime();
        let themeExpired = true;

        if (savedTimestamp) {
            themeExpired = (now - parseInt(savedTimestamp, 10)) > sevenDaysInMs;
        }
        if (themeExpired) {
            localStorage.removeItem(bannerClosedKey);
        }
        const bannerClosed = localStorage.getItem(bannerClosedKey) === 'true';

        function closeBanner() {
            themeBanner.classList.add('closing');
            document.body.style.paddingTop = '0px'; 
            setTimeout(() => {
                themeBanner.style.display = 'none';
            }, 300);
            localStorage.setItem(bannerClosedKey, 'true');
        }

        if(closeThemeBannerBtn) {
            closeThemeBannerBtn.addEventListener('click', closeBanner);
        }

        function displayBanner(theme) {
            currentWeeklyTheme = theme; 
            localStorage.setItem(cacheKey, theme); 
            themeText.textContent = `"${theme}"`;
            
            if (!bannerClosed) { 
                themeBanner.style.display = 'block';
                const bannerHeight = themeBanner.offsetHeight;
                if (bannerHeight > 0) {
                     document.body.style.paddingTop = bannerHeight + 'px';
                } else {
                     document.body.style.paddingTop = '40px'; 
                }
            }
        }

        if (themeExpired || !savedTheme) {
            console.log("Haftalık tema için Gemini'ye bağlanılıyor...");
            const systemPrompt = "Sen bir anonim itiraf sitesi editörüsün. Görevin, kullanıcıları *hemen* itiraf yazmaya teşvik edecek, düşündürücü ve spesifik 'Haftanın Teması' başlıkları bulmak. Bu temalar, bir hikayenin başlangıcı gibi olmalı. Örnekler: 'Asla Unutamadığım Bir Hata', 'Eski Sevgilime İtirafım', 'Ailemin Bilmediği Gerçek', 'Kimsenin Görmediği İyi Bir Şey'. Sadece o kısa temayı yaz, tırnak işareti veya 'Haftanın Teması:' gibi ekler olmadan.";
            
            if (typeof callGeminiApi === 'function') {
                callGeminiApi('weekly_theme', systemPrompt).then(newTheme => {
                    if (newTheme && newTheme.text && !newTheme.error) {
                        displayBanner(newTheme.text);
                        localStorage.setItem(cacheTimestampKey, now.toString()); 
                    } else {
                        if (savedTheme) displayBanner(savedTheme); 
                    }
                });
            } else {
                 console.error('Haftalık tema için global callGeminiApi bulunamadı.');
                 if (savedTheme) displayBanner(savedTheme); 
            }
        } 
        else {
            console.log("Geçerli haftalık tema localStorage'dan yüklendi.");
            displayBanner(savedTheme);
        }
    }


    // === ANA GEMINI API ÇAĞRI FONKSİYONU (GLOBAL) ===
    const globalApiKey = "AIzaSyCoQT8eiFJNp8xjaIkGlcacJ62ekFUoEpY";

    window.callGeminiApi = async function(type, customPrompt = null) {
        let prompt, systemPrompt;

        const apiKey = globalApiKey; 
        const apiUrl = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=${apiKey}`;
        
        if (type === 'weekly_theme') {
            systemPrompt = customPrompt; 
            prompt = "Haftanın temasını belirle";
        } 
        else if (type === 'inspiration_new') {
            systemPrompt = "Anonim bir itiraf sitesi kullanıcısı için yaratıcı, kısa ve 'itiraf' formatına uygun (Örn: 'Ailemden sakladığım...', 'İlk maaşımla yaptığım...') bir Türkçe itiraf başlığı öner. Sadece başlığı yaz, giriş cümlesi olmadan.";
            prompt = "Bana yeni bir itiraf konusu öner.";
        }
        else if (type === 'rephrase' || type === 'perspective') {
            const confessionTextEl = document.getElementById('confession');
            if (!confessionTextEl) {
                console.error("'confession' ID'li textarea bulunamadı.");
                return { error: 'Metin alanı bulunamadı.' };
            }
            const confessionText = confessionTextEl.value;

            if (confessionText.trim().length < 10) {
                return { error: 'Lütfen en az 10 karakter girin.' };
            }
            prompt = confessionText;
            if (type === 'rephrase') {
                systemPrompt = "You are an expert Turkish editor. Rephrase the following confession to be clearer and more expressive, while preserving its original anonymous meaning and tone. Respond only with the rephased text, without any introductory phrases.";
            } else {
                systemPrompt = "Act as a very empathetic, supportive, and non-judgmental friend. The user is sharing an anonymous confession with you. Read it and provide a kind, single-paragraph response in Turkish that makes them feel heard and less alone. Do not give advice, just offer support. Do not use markdown or bullet points.";
            }
        }
        else {
            return; // Bilinmeyen tip
        }

        const payload = {
            contents: [{ parts: [{ text: prompt }] }],
            systemInstruction: { parts: [{ text: systemPrompt }] }
        };

        let responseText = null;
        let errorMessage = null;
        
        try {
            let response;
            let delay = 1000;
            for (let i = 0; i < 3; i++) { 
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
                    const errorResponse = await response.json();
                    if (errorResponse?.error?.message) {
                        throw new Error(errorResponse.error.message);
                    }
                    throw new Error(`HTTP hatası! Durum: ${response.status}`);
                }
            }
            if (!response || !response.ok) {
                throw new Error('API isteği yeniden denemelere rağmen başarısız oldu.');
            }

            const result = await response.json();
            const candidate = result.candidates?.[0];
            const text = candidate?.content?.parts?.[0]?.text;

            if (text) {
                responseText = text;
            } else {
                if (candidate && candidate.finishReason === 'SAFETY') {
                    throw new Error('Güvenlik filtresi tetiklendi.');
                }
                throw new Error('API yanıtında içerik bulunamadı.');
            }
        } catch (error) {
            console.error('Gemini API hatası:', error);
            errorMessage = `Bir hata oluştu. Lütfen tekrar deneyin. (Detay: ${error.message})`;
            responseText = errorMessage;
        }
        
        if (errorMessage) return { error: errorMessage };
        return { text: responseText };
    }
    
    // === YENİ: FOOTER'A LİNK EKLEME (DAHA AKILLI) ===
    function handleFooterLink() {
        try {
            const footer = document.querySelector('footer');
            if (!footer) {
                console.warn('Footer alanı bulunamadı. "Blog" linki eklenemedi.');
                return;
            }
            // Blog linki zaten var mı kontrol et
            if (footer.querySelector('a[href="blog.php"]')) {
                // Blog linki varsa, Özellikler linkini de ekle
                if (!footer.querySelector('a[href="ozellikler.php"]')) {
                    const blogLinkElement = footer.querySelector('a[href="blog.php"]');
                    const featuresLink = blogLinkElement.cloneNode(true);
                    featuresLink.href = 'ozellikler.php';
                    featuresLink.textContent = 'Özellikler';
                    blogLinkElement.after(featuresLink);
                }
                return;
            }
            
            let linkContainer = footer.querySelector('.flex.justify-center.flex-wrap'); 
            if (!linkContainer) {
                linkContainer = footer.querySelector('div');
                if (!linkContainer) linkContainer = footer; 
            }
            const existingLink = footer.querySelector('a');
            let linkClass = 'text-sm text-slate-500 hover:text-emerald-600'; 
            if (existingLink) {
                 linkClass = existingLink.className;
                 if (!linkClass) {
                     linkClass = 'text-sm text-slate-500 hover:text-emerald-600';
                 }
            }
            
            // Stilleri ayarla (margin/padding)
            let linkStyle = "";
            if (existingLink) {
                const styles = getComputedStyle(existingLink);
                linkStyle = `margin-left: ${styles.marginLeft}; margin-right: ${styles.marginRight}; padding-left: ${styles.paddingLeft}; padding-right: ${styles.paddingRight};`;
            } else {
                linkStyle = "margin: 0 8px;";
            }

            // Blog Linkini Oluştur
            const blogLink = document.createElement('a');
            blogLink.href = 'blog.php';
            blogLink.className = linkClass;
            blogLink.textContent = 'Blog (Haftanın Röportajı)';
            blogLink.style.cssText = linkStyle;
            
            // Özellikler Linkini Oluştur
            const featuresLink = document.createElement('a');
            featuresLink.href = 'ozellikler.php';
            featuresLink.className = linkClass;
            featuresLink.textContent = 'Özellikler';
            featuresLink.style.cssText = linkStyle;

            linkContainer.appendChild(blogLink);
            linkContainer.appendChild(featuresLink);

        } catch (e) {
            console.error('Footer linki eklenirken hata oluştu:', e);
        }
    }
    
    window.addEventListener('load', () => {
        handleFooterLink(); // Footer linkini ekle
    });


    // ==========================================================
    // YENİ: GLOBAL MODAL KONTROL KODU (GÜNCELLENDİ)
    // ==========================================================
    if (document.getElementById('confessionModal')) {
        
        // Modalın içindeki AI Butonları
        const inspireBtn = document.getElementById('geminiInspireBtn');
        const rephraseBtn = document.getElementById('geminiRephraseBtn');
        const perspectiveBtn = document.getElementById('geminiPerspectiveBtn');
        const confessionText = document.getElementById('confession');
        const responseArea = document.getElementById('geminiResponseArea');
        const loader = document.getElementById('geminiLoader');
        const responseContent = document.getElementById('geminiResponseContent');
        
        const toggleAiToolsBtn = document.getElementById('toggle-ai-tools');
        const aiButtonTray = document.getElementById('ai-button-tray');

        // GÜNCELLEME: Animasyon ekranı ve form
        const form = document.getElementById('confessionForm');
        const submitBtn = document.getElementById('submitBtn');
        const animationScreen = document.getElementById('submission-animation');

        // Özel Uyarı Modalı
        function showCustomAlert(message) {
            console.warn(message);
            responseArea.style.display = 'block';
            loader.style.display = 'none';
            responseContent.innerHTML = `<p class="text-red-600">${message}</p>`;
            setTimeout(() => {
                if (responseContent.innerHTML.includes(message)) {
                    responseArea.style.display = 'none';
                    responseContent.innerHTML = '';
                }
            }, 3000);
        }

        // Haftanın Temasını Modal Açıldığında Gösterme
        const modalElement = document.getElementById('confessionModal');
        const themeContainer = document.getElementById('theme-suggestion-container');
        const themeText = document.getElementById('theme-suggestion-text');
        
        const openModalButton = document.getElementById('openModalBtn');
        const openModalButtonMobile = document.getElementById('openModalBtnMobile'); 

        const loadTheme = () => {
            if (themeContainer && themeText) {
                const savedTheme = localStorage.getItem('weeklyTheme');
                if (savedTheme) {
                    themeText.textContent = ` "${savedTheme}"`;
                    themeContainer.classList.remove('hidden'); 
                } else {
                    themeContainer.classList.add('hidden');
                }
            }
            const modalTitle = document.getElementById('modalTitle');
            if(modalTitle) modalTitle.textContent = 'İçini Dök, Rahatla...';
            
            const submitBtn = document.getElementById('submitBtn');
            if(submitBtn) submitBtn.textContent = 'Paylaş';
        };

        if (openModalButton) {
             openModalButton.addEventListener('click', loadTheme);
        }
        if (openModalButtonMobile) {
            openModalButtonMobile.addEventListener('click', () => {
                if (openModalButton) {
                    openModalButton.click();
                } else {
                    // Fallback: 'openModalBtn' bulunamazsa (nadir durum),
                    // footer.php'deki 'openConfessionModal' fonksiyonunu çağırmayı dene
                    if(typeof openConfessionModal === 'function') {
                        openConfessionModal();
                        loadTheme(); // Temayı manuel yükle
                    } else {
                        console.error("'openModalBtn' veya 'openConfessionModal' bulunamadı.");
                    }
                }
            });
        }
        
        const closeModalButton = document.getElementById('closeModalBtn');
        if (closeModalButton) {
            closeModalButton.addEventListener('click', () => {
                if (themeContainer) themeContainer.classList.add('hidden');
                if (aiButtonTray) {
                    aiButtonTray.classList.add('hidden');
                    aiButtonTray.style.maxHeight = '0px';
                }
                if (responseArea) {
                    responseArea.style.display = 'none'; 
                    responseContent.innerHTML = '';
                }
                if (animationScreen) {
                    animationScreen.classList.add('hidden');
                    animationScreen.classList.remove('flex');
                }
            });
        }

        // AI Araç Tepsisini Açma/Kapatma
        if (toggleAiToolsBtn && aiButtonTray) {
            toggleAiToolsBtn.addEventListener('click', () => {
                const isHidden = aiButtonTray.classList.contains('hidden');
                if (isHidden) {
                    aiButtonTray.classList.remove('hidden');
                    // Gecikme ile yüksekliği ayarla (animasyon için)
                    setTimeout(() => {
                        aiButtonTray.style.maxHeight = aiButtonTray.scrollHeight + 'px'; 
                    }, 10);
                } else {
                    aiButtonTray.style.maxHeight = '0px';
                    setTimeout(() => {
                        aiButtonTray.classList.add('hidden');
                    }, 500); // transition-duration-500 ile eşleşmeli
                }
            });
        }


        // 'Konu Bul (İlham Al)' Butonu işlevi
        if (inspireBtn) {
            inspireBtn.addEventListener('click', async () => {
                loader.style.display = 'block'; 
                responseArea.style.display = 'block';
                responseContent.innerHTML = '';
                inspireBtn.disabled = true; 
                
                const result = await window.callGeminiApi('inspiration_new');
                
                loader.style.display = 'none';
                if (result.text) {
                    confessionText.value = result.text; 
                    responseArea.style.display = 'none'; 
                    confessionText.focus(); 
                } else {
                    showCustomAlert(result.error || 'İlham alınamadı. Lütfen tekrar deneyin.');
                }
                inspireBtn.disabled = false; 
            });
        }

        // 'Yazımı Geliştir' Butonu
        if (rephraseBtn) {
            rephraseBtn.addEventListener('click', async () => {
                loader.style.display = 'block'; 
                responseArea.style.display = 'block';
                responseContent.innerHTML = '';
                rephraseBtn.disabled = true; 

                const result = await window.callGeminiApi('rephrase');
                
                loader.style.display = 'none';
                if (result.text) {
                    confessionText.value = result.text; 
                    responseArea.style.display = 'none'; 
                } else {
                    showCustomAlert(result.error || 'Metin geliştirilemedi. Lütfen tekrar deneyin.');
                }
                rephraseBtn.disabled = false; 
            });
        }

        // 'Destek Al' Butonu
        if (perspectiveBtn) {
            perspectiveBtn.addEventListener('click', async () => {
                loader.style.display = 'block'; 
                responseArea.style.display = 'block';
                responseContent.innerHTML = '';
                perspectiveBtn.disabled = true; 

                const result = await window.callGeminiApi('perspective');
                
                loader.style.display = 'none';
                if (result.text) {
                    responseContent.innerHTML = result.text.replace(/\n/g, '<br>');
                } else {
                    showCustomAlert(result.error || 'Yanıt alınamadı. Lütfen tekrar deneyin.');
                }
                perspectiveBtn.disabled = false; 
            });
        }

        // ==========================================================
        // YENİ: ANİMASYONLU FORM GÖNDERİMİ
        // ==========================================================
        if (form && submitBtn && animationScreen) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault(); // Eski (varsa) submit olayını engelle
                
                // === YENİ DÜZELTME (Çift Bildirim Hatası) ===
                e.stopImmediatePropagation();
                // === DÜZELTME SONU ===
                
                if (confessionText.value.trim().length < 10) {
                    const errorMsg = document.getElementById('error-message');
                    errorMsg.textContent = 'İtiraf en az 10 karakter olmalıdır.';
                    errorMsg.classList.remove('hidden');
                    return;
                }

                // 1. Animasyonu Başlat
                animationScreen.classList.remove('hidden');
                animationScreen.classList.add('flex');
                submitBtn.disabled = true;
                submitBtn.textContent = 'İşleniyor...';

                // Adımları sıfırla (animasyon için)
                const steps = ['anim-step-1', 'anim-step-2', 'anim-step-3', 'anim-step-4'];
                steps.forEach(id => {
                    const el = document.getElementById(id);
                    if(el) {
                        el.classList.add('opacity-40');
                        el.classList.remove('opacity-100', 'font-semibold', 'text-emerald-600');
                    }
                });

                // 2. Adımları canlandır (sahte gecikme)
                try {
                    for (let i = 0; i < steps.length; i++) {
                        await new Promise(resolve => setTimeout(resolve, 600)); // 0.6s bekle
                        const el = document.getElementById(steps[i]);
                        if(el) {
                            el.classList.remove('opacity-40');
                            el.classList.add('opacity-100', 'font-semibold', 'text-emerald-600');
                        }
                    }
                    await new Promise(resolve => setTimeout(resolve, 300)); // Son bir bekleme
                } catch (animError) {
                    console.error("Animasyon hatası:", animError);
                }


                // 3. Gerçek API isteğini 'api/add_confession.php' dosyasına gönder
                try {
                    const response = await fetch('api/add_confession.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            confession: confessionText.value,
                            is_anonymous: document.getElementById('confession-anonymous').checked
                        })
                    });
                    
                    if (!response.ok) {
                        throw new Error(`Ağ hatası: ${response.statusText}`);
                    }
                    
                    const data = await response.json();

                    // 4. Animasyonu bitir ve sonucu işle
                    animationScreen.classList.add('hidden');
                    animationScreen.classList.remove('flex');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Paylaş';
                    
                    if (data.success) {
                        // Başarılı: Modalı kapat ve "toast" bildirimi göster
                        if (closeModalButton) closeModalButton.click();
                        
                        showCustomToast(data.message || 'İtirafın başarıyla gönderildi!', 'success');
                        
                        // YENİ: Kazanılan Karmayı kontrol et ve bildir
                        if (data.karma_earned && data.karma_earned > 0) {
                            // Başarı mesajından hemen sonra, 0.75 saniye gecikmeyle göster
                            setTimeout(() => {
                                showCustomToast(`+${data.karma_earned} Karma Puanı kazandınız!`, 'karma');
                            }, 750);
                        }

                        confessionText.value = ''; // Formu temizle
                        document.getElementById('confession-anonymous').checked = false;
                        if (responseArea) responseArea.style.display = 'none';
                        if (aiButtonTray) {
                            aiButtonTray.classList.add('hidden');
                            aiButtonTray.style.maxHeight = '0px';
                        }
                        
                    } else {
                        // Başarısız: Hata göster
                        showCustomAlert(data.message || 'Bilinmeyen bir hata oluştu.');
                    }

                } catch (error) {
                    // API fetch hatası
                    animationScreen.classList.add('hidden');
                    animationScreen.classList.remove('flex');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Paylaş';
                    showCustomAlert(`Ağ hatası: ${error.message}. Lütfen tekrar deneyin.`);
                }
            });
        }

    }
    // === GLOBAL MODAL KONTROL KODU SONU ===

});
</script>

</body>
</html>