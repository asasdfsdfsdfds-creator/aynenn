<?php
// rehber.php - Site kullanım kılavuzu ve özellik tanıtımı.
// GÜNCELLEME: Karma bölümüne 'id="karma"' eklendi.
require_once 'includes/init.php';
require_once 'includes/functions.php';

$page_title = "Nasıl Çalışır? - Aynenn.com Rehberi";
$meta_description = "Aynenn.com nasıl kullanılır? Yapay zeka özellikleri, karma puanı, kapışma modu ve anonimlik hakkında her şey.";

include 'templates/header.php';
?>

<div id="mainContent" data-page="guide">
    <?php 
    if ($user_is_logged_in) {
        include 'templates/main_header.php'; 
    } else {
        // Giriş yapmamışsa basit bir header göster (veya ana header'ı login butonuyla göster)
        // Şimdilik tasarım bütünlüğü için boş bir div veya geri dön butonu
        echo '<div class="bg-white p-4 shadow-sm border-b border-slate-200 mb-8"><div class="container mx-auto"><a href="index.php" class="text-2xl font-bold text-[#34D399]">aynenn<span class="text-slate-700">.com</span></a></div></div>';
    }
    ?>

    <main class="container mx-auto px-4 lg:px-6 py-8 mb-12">
        
        <!-- Üst Başlık Alanı -->
        <div class="text-center max-w-3xl mx-auto mb-16">
            <span class="bg-emerald-100 text-emerald-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Rehber</span>
            <h1 class="text-4xl lg:text-5xl font-extrabold text-slate-800 mt-4 mb-6">
                Aynenn.com <span class="text-[#34D399]">Nasıl Çalışır?</span>
            </h1>
            <p class="text-lg text-slate-600 leading-relaxed">
                Burası sadece bir itiraf sitesi değil; yapay zeka destekli, anonim ve eğlenceli bir topluluk. İşte bilmen gereken her şey.
            </p>
        </div>

        <!-- 1. ADIM ADIM KULLANIM -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-20">
            <!-- Adım 1 -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center transform hover:-translate-y-2 transition duration-300">
                <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-6 text-2xl font-bold">
                    1
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-3">İçini Dök</h3>
                <p class="text-slate-500">
                    Hiçbir filtreye takılmadan, yargılanma korkusu olmadan itirafını yaz. İstersen tamamen <strong>anonim</strong> kalabilirsin.
                </p>
            </div>

            <!-- Adım 2 -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center transform hover:-translate-y-2 transition duration-300">
                <div class="w-16 h-16 bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center mx-auto mb-6 text-2xl font-bold">
                    2
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-3">AI Analiz Etsin</h3>
                <p class="text-slate-500">
                    <strong>Gemini AI</strong> teknolojimiz itirafını okur, otomatik olarak doğru kategoriyi (Aşk, Aile vb.) bulur ve istersen sana dert ortağı olur.
                </p>
            </div>

            <!-- Adım 3 -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center transform hover:-translate-y-2 transition duration-300">
                <div class="w-16 h-16 bg-yellow-100 text-yellow-600 rounded-2xl flex items-center justify-center mx-auto mb-6 text-2xl font-bold">
                    3
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-3">Karma Kazan</h3>
                <p class="text-slate-500">
                    Paylaştıkça ve etkileşime girdikçe <strong>Karma Puanı</strong> kazan. Topluluğun en güvenilir ve popüler üyelerinden biri ol.
                </p>
            </div>
        </div>

        <!-- 2. ÖZELLİKLER TANITIMI -->
        <div class="mb-20">
            <h2 class="text-3xl font-bold text-slate-800 text-center mb-12">Öne Çıkan Özellikler</h2>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Kapışma Modu -->
                <div class="flex bg-slate-50 p-6 rounded-2xl border border-slate-200">
                    <div class="shrink-0 mr-6">
                        <div class="w-14 h-14 bg-red-100 text-red-500 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.657 7.343A8 8 0 0117.657 18.657z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 16.121A3 3 0 1014.12 11.88l-4.242 4.242z"></path></svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800 mb-2">🔥 Kapışma (Düello)</h3>
                        <p class="text-slate-600">
                            İki rastgele itiraf karşı karşıya gelir. Sence hangisi daha şok edici, komik veya üzücü? Tarafını seç, oyunu kullan ve Karma kazan!
                        </p>
                        <a href="kapisma.php" class="inline-block mt-3 text-emerald-600 font-semibold hover:underline">Kapışmaya Git &rarr;</a>
                    </div>
                </div>

                <!-- Yapay Zeka Araçları -->
                <div class="flex bg-slate-50 p-6 rounded-2xl border border-slate-200">
                    <div class="shrink-0 mr-6">
                        <div class="w-14 h-14 bg-indigo-100 text-indigo-500 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800 mb-2">✨ AI Araç Kutusu</h3>
                        <p class="text-slate-600">
                            Ne yazacağını bilmiyor musun? <strong>"Konu Bul"</strong> ile ilham al. Yazdığını beğenmedin mi? <strong>"Yazımı Geliştir"</strong> ile profesyonelleştir. Dertli misin? <strong>"Destek Al"</strong> ile AI seni teselli etsin.
                        </p>
                    </div>
                </div>

                <!-- Karma Sistemi -->
                <!-- YENİ: ID ve scroll-mt eklendi -->
                <div id="karma" class="flex bg-slate-50 p-6 rounded-2xl border border-slate-200 scroll-mt-20">
                    <div class="shrink-0 mr-6">
                        <div class="w-14 h-14 bg-yellow-100 text-yellow-500 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800 mb-2">🏆 Karma Puanı</h3>
                        <p class="text-slate-600">
                            Sitedeki her pozitif hareketin bir ödülü var. İtiraf paylaşmak <strong>+5</strong>, Kapışma'da oy kullanmak <strong>+1</strong> puan kazandırır.
                        </p>
                        <a href="profile.php" class="inline-block mt-3 text-emerald-600 font-semibold hover:underline">Puanını Gör &rarr;</a>
                    </div>
                </div>

                <!-- İtiraf Falı -->
                <div class="flex bg-slate-50 p-6 rounded-2xl border border-slate-200">
                    <div class="shrink-0 mr-6">
                        <div class="w-14 h-14 bg-purple-100 text-purple-500 rounded-full flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 3.104a9 9 0 1 1-9.492 10.372C.267 13.065 0 12.56 0 12c0-.56.267-1.065.758-1.476A9 9 0 0 1 9.75 3.104ZM12 9v2.25m0 4.5v.75m6.75-5.25a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25ZM12 12a1.125 1.125 0 1 0 0 2.25 1.125 1.125 0 0 0 0-2.25ZM5.25 12a.75.75 0 0 0-1.5 0v2.25a.75.75 0 0 0 1.5 0v-2.25Z"></path></svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800 mb-2">🔮 Günün İtiraf Falı</h3>
                        <p class="text-slate-600">
                            Keşfet sayfasında seni bekleyen gizemli bir özellik. Yapay zeka, yıldızlara (ve veritabanına) bakarak sana günün sırrını fısıldar.
                        </p>
                        <a href="kesfet.php" class="inline-block mt-3 text-emerald-600 font-semibold hover:underline">Falına Bak &rarr;</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. SIKÇA SORULAN SORULAR -->
        <div class="max-w-3xl mx-auto">
            <h2 class="text-3xl font-bold text-slate-800 text-center mb-8">Sıkça Sorulan Sorular</h2>
            
            <div class="space-y-4">
                <details class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden group">
                    <summary class="flex justify-between items-center font-medium cursor-pointer list-none p-5 bg-slate-50 group-hover:bg-slate-100 transition">
                        <span>Gerçekten anonim miyim?</span>
                        <span class="transition group-open:rotate-180">
                            <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24" width="24"><path d="M6 9l6 6 6-6"></path></svg>
                        </span>
                    </summary>
                    <div class="text-slate-600 p-5 pt-0 border-t border-slate-100 mt-2 leading-relaxed">
                        Evet. "Anonim olarak gönder" kutusunu işaretlediğinde, kullanıcı adın veritabanından çekilmez ve kimse (adminler dışında teknik inceleme haricinde) o itirafın sana ait olduğunu göremez. Profilinde görünür ama başkaları senin adını göremez.
                    </div>
                </details>

                <details class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden group">
                    <summary class="flex justify-between items-center font-medium cursor-pointer list-none p-5 bg-slate-50 group-hover:bg-slate-100 transition">
                        <span>Yapay zeka itiraflarımı okuyor mu?</span>
                        <span class="transition group-open:rotate-180">
                            <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24" width="24"><path d="M6 9l6 6 6-6"></path></svg>
                        </span>
                    </summary>
                    <div class="text-slate-600 p-5 pt-0 border-t border-slate-100 mt-2 leading-relaxed">
                        Yapay zeka (Gemini), sadece itirafının kategorisini belirlemek (Aşk, İş vb.) ve sana destek olmak için metni anlık olarak işler. Bu veriler eğitim amaçlı kullanılmaz.
                    </div>
                </details>

                <details class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden group">
                    <summary class="flex justify-between items-center font-medium cursor-pointer list-none p-5 bg-slate-50 group-hover:bg-slate-100 transition">
                        <span>Uygunsuz içerik görürsem ne yapmalıyım?</span>
                        <span class="transition group-open:rotate-180">
                            <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24" width="24"><path d="M6 9l6 6 6-6"></path></svg>
                        </span>
                    </summary>
                    <div class="text-slate-600 p-5 pt-0 border-t border-slate-100 mt-2 leading-relaxed">
                        Her itirafın yanında bir "Bildir" (Bayrak ikonu) butonu bulunur. Buna tıklayarak moderasyon ekibimize haber verebilirsin.
                    </div>
                </details>
            </div>
        </div>

    </main>

    <?php include 'templates/footer.php'; ?>
</div>