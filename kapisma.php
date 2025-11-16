<?php
// kapisma.php - İtiraf Kapışması (Eski adıyla Duello)
// GÜNCELLEME: Tasarım "Arena" konseptine uygun olarak daha şık ve animasyonlu hale getirildi.
// GÜNCELLEME 2: "Kapışma Şampiyonları" (Liderlik Tablosu) eklendi.
// GÜNCELLEME 3: Kart ve metin boyutları (p, text-size) PC/Mobil için optimize edildi.
// GÜNCELLEME 4: Oy verdikten sonra "+1 Karma" toast bildirimi eklendi.
require_once 'includes/init.php';

// YENİ: Şampiyonlar Ligi Verisini Çek
try {
    // $pdo'nun init.php'den geldiğini varsayıyoruz
    $leaderboard_stmt = $pdo->query("
        SELECT id, content, username, is_anonymous, duel_wins
        FROM confessions
        WHERE status = 'approved' AND duel_wins > 0
        ORDER BY duel_wins DESC
        LIMIT 10
    ");
    $leaderboard_confessions = $leaderboard_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $leaderboard_confessions = []; // Hata olursa boş göster
    error_log("Kapışma Liderlik Tablosu hatası: " . $e->getMessage());
}

$page_title = "İtiraf Kapışması - Tarafını Seç! - Aynenn.com";
$meta_description = "İki itiraf karşı karşıya. Tarafını seç, kapışmayı kazananı belirle. Aynenn.com'un en heyecanlı arenası.";

include 'templates/header.php';
include 'templates/main_header.php';
?>

<style>
    /* === YENİ ARENA STİLLERİ === */
    
    /* Arka Plan: Koyu, animasyonlu ve şık bir arka plan */
    .arena-background {
        background: linear-gradient(220deg, #1e293b, #0f172a, #334155);
        background-size: 400% 400%;
        animation: gradient-flow 10s ease infinite;
    }
    @keyframes gradient-flow {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    /* Kart Giriş Animasyonları */
    @keyframes slideInLeft {
        from { opacity: 0; transform: translateX(-50px); }
        to { opacity: 1; transform: translateX(0); }
    }
    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(50px); }
        to { opacity: 1; transform: translateX(0); }
    }

    /* Animasyonları tetiklemek için sınıflar (JS ile eklenecek) */
    .animate-slideInLeft {
        animation: slideInLeft 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
    }
    .animate-slideInRight {
        animation: slideInRight 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
    }
    
    /* Gizliyken animasyonları sıfırla */
    #duel-arena.hidden .duel-card-wrapper {
        opacity: 0;
    }
    
    /* Kart Stilleri: Hover efekti güçlendirildi */
    .duel-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        /* Siyah arka planda daha iyi durması için kenarlık eklendi */
        border: 2px solid #374151; /* border-slate-700 */
        background-color: #1e293b; /* bg-slate-800 */
        position: relative;
        overflow: hidden;
    }
    .duel-card:hover {
        transform: translateY(-8px);
        border-color: #f59e0b; /* border-yellow-500 */
        box-shadow: 0 20px 25px -5px rgba(245, 158, 11, 0.1), 0 10px 10px -5px rgba(245, 158, 11, 0.05);
    }
    
    /* Kazanan/Kaybeden Efektleri: Daha belirgin */
    .duel-card.winner {
        border-color: #10b981; /* emerald-500 */
        transform: scale(1.03);
        z-index: 10;
        box-shadow: 0 0 30px rgba(16, 185, 129, 0.3);
    }
    .duel-card.winner::after {
        content: 'KAZANDI';
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%) rotate(-10deg);
        font-size: 2.5rem; /* Biraz küçültüldü */
        font-weight: 900;
        color: rgba(16, 185, 129, 0.2);
        pointer-events: none;
        border: 4px solid rgba(16, 185, 129, 0.2);
        padding: 0.5rem 2rem;
        border-radius: 1rem;
    }

    .duel-card.loser {
        opacity: 0.4;
        transform: scale(0.95);
        filter: grayscale(80%) blur(1px); /* Hafif bulanıklık eklendi */
    }
    
    /* VS Rozeti: Rengi kırmızıya çevrildi */
    .vs-badge {
        animation: pulse-vs 2s infinite;
    }
    @keyframes pulse-vs {
        0% { transform: translate(-50%, -50%) scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
        70% { transform: translate(-50%, -50%) scale(1.1); box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        100% { transform: translate(-50%, -50%) scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    /* "Sıradaki" butonu için zıplama animasyonu */
    .animate-button-pop-in {
        animation: popIn 0.5s ease-out forwards;
    }
    @keyframes popIn {
        from { opacity: 0; transform: scale(0.8); }
        to { opacity: 1; transform: scale(1); }
    }
    
    /* === YENİ: Liderlik Tablosu Stilleri === */
    .leaderboard-wrapper {
        /* Koyu arka planın üstünde, hafif şeffaf bir katman */
        background-color: rgba(15, 23, 42, 0.7); /* bg-slate-900/70 */
        backdrop-filter: blur(10px);
        border-top: 1px solid #374151; /* border-slate-700 */
        padding-top: 3rem; /* 48px */
        padding-bottom: 3rem; /* 48px */
    }
    .leaderboard-item {
        background-color: #1e293b; /* bg-slate-800 */
        border: 1px solid #374151; /* border-slate-700 */
        transition: all 0.3s ease;
    }
    .leaderboard-item:hover {
        background-color: #334155; /* bg-slate-700 */
        border-color: #f59e0b; /* border-yellow-500 */
        transform: scale(1.02);
    }
    .leaderboard-rank {
        font-weight: 900;
        font-size: 1.25rem; /* text-xl */
        color: #f59e0b; /* text-yellow-500 */
    }
    /* === Liderlik Tablosu Stilleri Sonu === */
</style>

<!-- YENİ: Koyu arka plan için ana sarmalayıcı -->
<div class="arena-background text-gray-200">
    <main class="container mx-auto px-4 py-8 max-w-5xl flex flex-col justify-center pt-16">
        
        <div class="text-center mb-10">
            <h1 class="text-4xl lg:text-5xl font-extrabold text-white mb-2">
                <span class="text-red-500">⚔️</span> İTİRAF KAPIŞMASI
            </h1>
            <!-- GÜNCELLEME: text-lg -> text-md -->
            <p class="text-md text-gray-300">
                Sence hangisi daha <span class="font-bold text-red-400 border-b-2 border-red-400/30" id="duel-question">ŞOK EDİCİ</span>?
            </p>
            <p class="text-sm text-gray-500 mt-2">Tarafını seçmek için karta tıkla!</p>
        </div>

        <!-- Yükleniyor Göstergesi -->
        <div id="duel-loader" class="flex justify-center items-center py-20">
            <div class="spinner w-12 h-12 border-4 border-emerald-200 border-t-emerald-500 rounded-full animate-spin"></div>
        </div>

        <!-- Kapışma Arenası (Başlangıçta gizli) -->
        <div id="duel-arena" class="relative hidden">
            
            <!-- VS Rozeti (Rengi Kırmızıya döndü) -->
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 z-20 pointer-events-none vs-badge lg:block hidden">
                <div class="bg-red-600 text-white font-black text-3xl w-20 h-20 rounded-full flex items-center justify-center border-4 border-slate-900 shadow-xl italic">
                    VS
                </div>
            </div>

            <!-- GÜNCELLEME: lg:gap-16 -> lg:gap-10 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-10 relative">
                
                <!-- SOL KART WRAPPER (Animasyon için) -->
                <div class="duel-card-wrapper" id="card-left-wrapper">
                    <!-- GÜNCELLEME: p-8 -> p-6, min-h-[320px] -> min-h-[280px] -->
                    <div id="card-left" class="duel-card p-6 rounded-3xl shadow-xl flex flex-col h-full min-h-[280px] justify-between group" onclick="voteConfession('left')">
                        <div>
                            <div class="flex justify-between items-start mb-6">
                                <span class="text-xs font-bold uppercase tracking-wide text-slate-400 bg-slate-700 px-3 py-1 rounded-full" id="cat-left">GENEL</span>
                                <span class="text-xs text-slate-500" id="time-left">...</span>
                            </div>
                            <!-- GÜNCELLEME: text-xl md:text-2xl -> text-lg md:text-xl -->
                            <p id="text-left" class="text-lg md:text-xl font-medium text-gray-100 leading-relaxed mb-6">
                                <!-- İçerik -->
                            </p>
                        </div>
                        <div class="flex items-center mt-auto border-t border-slate-700 pt-4">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-emerald-400 to-cyan-400 mr-3"></div>
                            <!-- Metin rengi güncellendi: text-gray-200 -->
                            <span id="user-left" class="text-sm font-bold text-gray-200">Anonim</span>
                        </div>
                    </div>
                </div>

                <!-- Mobil için VS ayırıcı (Stili güncellendi) -->
                <div class="lg:hidden text-center -my-2 z-10">
                    <span class="bg-red-600 text-white font-bold px-4 py-1 rounded-full text-sm shadow-md border-2 border-slate-900">VS</span>
                </div>

                <!-- SAĞ KART WRAPPER (Animasyon için) -->
                <div class="duel-card-wrapper" id="card-right-wrapper">
                    <!-- GÜNCELLEME: p-8 -> p-6, min-h-[320px] -> min-h-[280px] -->
                    <div id="card-right" class="duel-card p-6 rounded-3xl shadow-xl flex flex-col h-full min-h-[280px] justify-between group" onclick="voteConfession('right')">
                         <div>
                            <div class="flex justify-between items-start mb-6">
                                <span class="text-xs font-bold uppercase tracking-wide text-slate-400 bg-slate-700 px-3 py-1 rounded-full" id="cat-right">GENEL</span>
                                <span class="text-xs text-slate-500" id="time-right">...</span>
                            </div>
                            <!-- GÜNCELLEME: text-xl md:text-2xl -> text-lg md:text-xl -->
                            <p id="text-right" class="text-lg md:text-xl font-medium text-gray-100 leading-relaxed mb-6">
                                <!-- İçerik -->
                            </p>
                        </div>
                        <div class="flex items-center mt-auto border-t border-slate-700 pt-4">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-purple-400 to-pink-400 mr-3"></div>
                            <!-- Metin rengi güncellendi: text-gray-200 -->
                            <span id="user-right" class="text-sm font-bold text-gray-200">Anonim</span>
                        </div>
                    </div>
                </div>

            </div>
            
            <!-- Sonraki Tur Butonu (Gizli) -->
            <div id="next-round-container" class="text-center mt-12 hidden">
                <!-- GÜNCELLEME: py-4 px-10 text-lg -> py-3 px-8 text-base -->
                <button onclick="loadNewDuel()" class="bg-yellow-500 text-slate-900 font-bold py-3 px-8 rounded-full shadow-2xl hover:bg-yellow-400 transform hover:scale-105 transition-all flex items-center justify-center mx-auto text-base">
                    <span>Sıradaki Kapışma</span>
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                </button>
            </div>

        </div>
    </main>
    
    <!-- === YENİ: LİDERLİK TABLOSU (ŞAMPİYONLAR LİGİ) === -->
    <?php if (!empty($leaderboard_confessions)): ?>
    <div class="leaderboard-wrapper mt-16"> <!-- Arena ile ana bölüm arasına boşluk koyar -->
        <div class="container mx-auto px-4 max-w-3xl">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-white">
                    <span class="text-yellow-500">🏆</span> Kapışma Şampiyonları
                </h2>
                <p class="text-gray-400">En çok kazanan 10 itiraf.</p>
            </div>
            
            <div class="space-y-3">
                <?php foreach ($leaderboard_confessions as $index => $conf): ?>
                <a href="view_confession.php?id=<?php echo $conf['id']; ?>" class="leaderboard-item flex items-center p-4 rounded-xl shadow-lg">
                    <div class="leaderboard-rank w-10 text-center flex-shrink-0">
                        #<?php echo $index + 1; ?>
                    </div>
                    <div class="ml-4 flex-1 overflow-hidden">
                        <p class="text-gray-200 font-medium truncate">
                            "<?php echo htmlspecialchars(mb_substr($conf['content'], 0, 80)); ?>..."
                        </p>
                        <p class="text-xs text-gray-500">
                            Yazan: <?php echo $conf['is_anonymous'] ? 'Anonim' : htmlspecialchars($conf['username']); ?>
                        </p>
                    </div>
                    <div class="ml-4 text-right flex-shrink-0">
                        <span class="font-bold text-lg text-emerald-500"><?php echo $conf['duel_wins']; ?></span>
                        <span class="text-sm text-gray-400"> zafer</span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <!-- === LİDERLİK TABLOSU SONU === -->
    
</div> <!-- .arena-background sonu -->

<script>
// Global değişkenler
let currentLeftId = 0;
let currentRightId = 0;
let isVoting = false;

// Sayfa yüklendiğinde ilk kapışmayı getir
document.addEventListener('DOMContentLoaded', loadNewDuel);

async function loadNewDuel() {
    // Arayüzü sıfırla
    document.getElementById('duel-loader').classList.remove('hidden');
    document.getElementById('duel-arena').classList.add('hidden');
    document.getElementById('next-round-container').classList.add('hidden');
    document.getElementById('next-round-container').classList.remove('animate-button-pop-in');
    
    // Kart efektlerini ve animasyonlarını temizle
    const leftCard = document.getElementById('card-left');
    const rightCard = document.getElementById('card-right');
    const leftCardWrapper = document.getElementById('card-left-wrapper');
    const rightCardWrapper = document.getElementById('card-right-wrapper');

    leftCard.classList.remove('winner', 'loser');
    rightCard.classList.remove('winner', 'loser');
    leftCardWrapper.classList.remove('animate-slideInLeft');
    rightCardWrapper.classList.remove('animate-slideInRight');
    
    // Tıklanabilir yap
    leftCard.onclick = () => voteConfession('left');
    rightCard.onclick = () => voteConfession('right');
    leftCard.style.cursor = 'pointer';
    rightCard.style.cursor = 'pointer';

    isVoting = false;

    try {
        // API ismini 'get_kapisma_pair' olarak güncelledik
        const response = await fetch('api/get_kapisma_pair.php');
        const data = await response.json();

        if (data.success && data.pair.length === 2) {
            const left = data.pair[0];
            const right = data.pair[1];

            currentLeftId = left.id;
            currentRightId = right.id;

            // Sol Kart Verileri
            document.getElementById('text-left').textContent = left.content;
            document.getElementById('user-left').textContent = left.is_anonymous == 1 ? 'Anonim' : (left.username || 'Anonim');
            document.getElementById('cat-left').textContent = left.ai_category || 'Genel';
            document.getElementById('time-left').textContent = left.time_ago;

            // Sağ Kart Verileri
            document.getElementById('text-right').textContent = right.content;
            document.getElementById('user-right').textContent = right.is_anonymous == 1 ? 'Anonim' : (right.username || 'Anonim');
            document.getElementById('cat-right').textContent = right.ai_category || 'Genel';
            document.getElementById('time-right').textContent = right.time_ago;

            // Göster
            document.getElementById('duel-loader').classList.add('hidden');
            document.getElementById('duel-arena').classList.remove('hidden');

            // YENİ: Animasyonları tetikle
            leftCardWrapper.classList.add('animate-slideInLeft');
            rightCardWrapper.classList.add('animate-slideInRight');
            
            // Rastgele soru
            const questions = ["ŞOK EDİCİ", "UTANDIRICI", "KOMİK", "ÜZÜCİ", "TUHAF", "KORKUTUCU"];
            document.getElementById('duel-question').textContent = questions[Math.floor(Math.random() * questions.length)];

        } else {
            document.getElementById('duel-loader').innerHTML = '<p class="text-red-500">Kapışacak yeterli itiraf yok!</p>';
        }
    } catch (error) {
        console.error("Kapışma yüklenirken hata:", error);
    }
}

async function voteConfession(side) {
    if (isVoting) return;
    isVoting = true;

    const winnerId = (side === 'left') ? currentLeftId : currentRightId;
    const winnerCard = document.getElementById(side === 'left' ? 'card-left' : 'card-right');
    const loserCard = document.getElementById(side === 'left' ? 'card-right' : 'card-left');

    // 1. Görsel Efekt (kaybetme efektine blur eklendi)
    winnerCard.classList.add('winner');
    loserCard.classList.add('loser');
    
    // Tıklamayı engelle
    winnerCard.onclick = null;
    loserCard.onclick = null;
    winnerCard.style.cursor = 'default';
    loserCard.style.cursor = 'default';

    // 2. Oyu Sunucuya Gönder (API ismi güncellendi)
    try {
        // === YENİ: API Yanıtını yakala ===
        const response = await fetch('api/vote_kapisma.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ winner_id: winnerId })
        });
        
        const data = await response.json();

        // === YENİ: Toast bildirimini göster ===
        if (data.success && data.karma_earned > 0) {
            // 'showCustomToast' fonksiyonu 'header.php' dosyasından global olarak geliyor
            if (typeof showCustomToast === 'function') {
                showCustomToast(`+${data.karma_earned} Karma Puanı Kazandın!`, 'karma');
            }
        }
        // === YENİ KOD SONU ===
        
        // 3. Butonu göster (pop-in animasyonu ile)
        setTimeout(() => {
            const nextBtnContainer = document.getElementById('next-round-container');
            nextBtnContainer.classList.remove('hidden');
            nextBtnContainer.classList.add('animate-button-pop-in');
        }, 500);

    } catch (error) {
        console.error("Oy gönderme hatası:", error);
    }
}
</script>

<?php include 'templates/footer.php'; ?>