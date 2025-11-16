<?php
// templates/sidebar.php
// GÜNCELLEME: "Top Karma Kullanıcıları" modülü, "Top Karma Kullanıcıları" ile değiştirildi.
// GÜNCELLEME 2: Top Karma sorgusundan 'status = active' filtresi kaldırıldı.
// GÜNCELLEME 3: Çevrimiçi Kullanıcı Sayacı eklendi.
// GÜNCELLEME 4: 503 API Hatası için 'Yeniden Deneme' mekanizması eklendi.
// GÜNCELLEME 5: AI Topluluk Özeti (Gemini API) kaldırıldı.
// GÜNCELLEME 6: "Topluluk İstatistikleri" modülü daha şık bir liste tasarımına güncellendi.
// GÜNCELLEME 7: Diğer sidebar modülleri renklendirildi ve daha şık hale getirildi.
// GÜNCELLEME 8: "Çevrimiçi Üye" sayacının rengi turuncu olarak değiştirildi.
// GÜNCELLEME 9: "Çevrimiçi Üye" süresi 15 dakikadan 5 dakikaya düşürüldü.

$avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];
if (!function_exists('getAvatarStyle')) {
    function getAvatarStyle($username) {
        global $avatarStyles;
        if (!$username || strtolower($username) === 'anonim') return 'pixel-art';
        $hash = 0;
        for ($i = 0; $i < strlen($username); $i++) {
            $char = ord($username[$i]);
            $hash = (($hash << 5) - $hash) + $char;
            $hash = $hash & $hash;
        }
        $index = abs($hash % (count($avatarStyles) - 1)) + 1;
        return $avatarStyles[$index];
    }
}

// === YENİ: TOP KARMA KULLANICILARINI ÇEK ===
try {
    // Bu sorgu, $pdo'nun (init.php'den) var olduğunu varsayar
    // GÜNCELLEME: 'AND status = 'active'' filtresi kaldırıldı.
    $karmaUserStmt = $pdo->query("
        SELECT id, username, karma 
        FROM users 
        WHERE karma > 0 
        ORDER BY karma DESC 
        LIMIT 5
    ");
    $top_karma_users = $karmaUserStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $top_karma_users = []; // Hata olursa boş dizi
}
// ==========================================

// === YENİ: ÇEVRİMİÇİ KULLANICILARI SAY ===
// (Bu kod, Adım 1 ve 2'nin (plana bakın) yapıldığını varsayar)
try {
    // GÜNCELLEME: Çevrimiçi kullanıcıları say (son 5 dakika)
    // (NOW() - INTERVAL 5 MINUTE) -> Son 5 dakika içinde 'last_seen' güncellenmiş olanlar
    $onlineQuery = $pdo->query("SELECT COUNT(id) as online_count FROM users WHERE last_seen > (NOW() - INTERVAL 5 MINUTE)");
    $online_stats = $onlineQuery->fetch(PDO::FETCH_ASSOC);
    $online_user_count = $online_stats['online_count'] ?? 0;
} catch (PDOException $e) {
    $online_user_count = 0; // Hata olursa (örn: last_seen sütunu henüz eklenmediyse)
}
// ==========================================

?>

<!-- Kenar çubuğu içeriği -->
<aside class="space-y-6">

    <!-- 1. Topluluk İstatistikleri Modülü (YENİ TASARIM) -->
    <div class="bg-gradient-to-br from-emerald-50 to-green-50 p-5 rounded-xl border border-emerald-200 shadow-sm">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-emerald-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0h6m6 0v-6a2 2 0 00-2-2h-2a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2z"></path></svg>
            <h3 class="text-md font-bold text-emerald-800">Topluluk İstatistikleri</h3>
        </div>
        
        <!-- YENİ: 2x2 Grid yerine 1 sütunlu liste tasarımı -->
        <div class="space-y-2">
            
            <!-- Toplam Üye -->
            <div class="flex items-center justify-between p-2.5 rounded-lg transition-colors hover:bg-emerald-100/50">
                <div class="flex items-center">
                    <svg class="w-5 h-5 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0118 15v3h-2zM4.75 12.094A5.973 5.973 0 004 15v3H2v-3a3.005 3.005 0 012.25-2.906z" /></svg>
                    <p class="text-sm font-medium text-slate-700 ml-2.5">Toplam Üye</p>
                </div>
                <p class="text-lg font-bold text-[#34D399]"><?php echo number_format($stats['total_users']); ?></p>
            </div>

            <!-- Toplam İtiraf -->
            <div class="flex items-center justify-between p-2.5 rounded-lg transition-colors hover:bg-emerald-100/50">
                <div class="flex items-center">
                    <svg class="w-5 h-5 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2H3zm3 4a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm0 4a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1z" clip-rule="evenodd" /></svg>
                    <p class="text-sm font-medium text-slate-700 ml-2.5">Toplam İtiraf</p>
                </div>
                <p class="text-lg font-bold text-[#34D399]"><?php echo number_format($stats['total_confessions']); ?></p>
            </div>
            
            <!-- Yeni İtiraf (24s) -->
            <div class="flex items-center justify-between p-2.5 rounded-lg transition-colors hover:bg-emerald-100/50">
                <div class="flex items-center">
                     <svg class="w-5 h-5 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" /></svg>
                    <p class="text-sm font-medium text-slate-700 ml-2.5">Yeni İtiraf (24s)</p>
                </div>
                <p class="text-lg font-bold text-emerald-500"><?php echo number_format($stats['new_confessions']); ?></p>
            </div>

            <!-- Çevrimiçi Üye (YENİ RENK) -->
            <div class="flex items-center justify-between p-2.5 rounded-lg transition-colors hover:bg-emerald-100/50">
                <div class="flex items-center">
                     <svg class="w-5 h-5 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-5.5-2.5a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0zM10 12a5.99 5.99 0 00-4.793 2.39A6.483 6.483 0 0010 16.5a6.483 6.483 0 004.793-2.11A5.99 5.99 0 0010 12z" clip-rule="evenodd" /></svg>
                    <p class="text-sm font-medium text-slate-700 ml-2.5">Çevrimiçi Üye</p>
                </div>
                <div class="flex items-center space-x-1.5">
                    <span class="relative flex h-2.5 w-2.5">
                      <!-- Değişti: bg-orange-400 -->
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-orange-400 opacity-75"></span>
                      <!-- Değişti: bg-orange-500 -->
                      <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-orange-500"></span>
                    </span>
                    <!-- Değişti: text-orange-500 -->
                    <p class="text-lg font-bold text-orange-500"><?php echo number_format($online_user_count); ?></p>
                </div>
            </div>

        </div>
        <!-- YENİ TASARIM SONU -->
    </div>

    <!-- AI KATEGORİLERİ MODÜLÜ (Şık Tasarım) -->
    <?php
    try {
        $categoryStmt = $pdo->query("
            SELECT DISTINCT ai_category, COUNT(id) as count 
            FROM confessions 
            WHERE status = 'approved' AND ai_category IS NOT NULL AND ai_category != '' 
            GROUP BY ai_category 
            ORDER BY count DESC 
            LIMIT 10
        ");
        $ai_categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $ai_categories = []; 
    }
    ?>
    <?php if (!empty($ai_categories)): ?>
    <div class="bg-gradient-to-r from-purple-500 to-indigo-600 p-5 rounded-xl shadow-lg">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-white mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
            <h3 class="text-md font-bold text-white">Popüler Konular (AI)</h3>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <?php foreach ($ai_categories as $category): ?>
                <a href="kategori.php?ad=<?php echo urlencode($category['ai_category']); ?>" 
                   class="text-xs font-semibold bg-white text-purple-700 px-3 py-1.5 rounded-full 
                          border border-purple-200 shadow-sm 
                          hover:bg-purple-600 hover:text-white hover:border-purple-600 
                          transition-all duration-300 ease-in-out transform hover:scale-105 hover:shadow-md
                          group">
                    <?php echo htmlspecialchars($category['ai_category']); ?>
                    <span class="ml-1.5 bg-purple-100 text-purple-700 rounded-full px-2 py-0.5 
                                 group-hover:bg-white group-hover:text-purple-700 
                                 transition-colors duration-300">
                        <?php echo $category['count']; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <!-- AI Kategorileri Modülü Sonu -->


    <!-- 2. Aramıza Yeni Katılanlar Modülü (YENİ TASARIM) -->
    <?php if (!empty($newest_users)): ?>
    <div class="bg-gradient-to-br from-blue-50 to-sky-50 p-5 rounded-xl shadow-sm border border-blue-200">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <h3 class="text-md font-bold text-blue-800">Aramıza Yeni Katılanlar</h3>
        </div>
        <div id="newest-users-list" class="space-y-3">
            <?php foreach ($newest_users as $user): ?>
                <?php
                    $new_avatar_style = function_exists('getAvatarStyle') ? getAvatarStyle($user['username']) : 'adventurer';
                ?>
                <div class="flex items-center space-x-3 p-2 -m-2 rounded-lg transition-colors hover:bg-blue-100/60">
                    <img src="https://api.dicebear.com/8.x/<?php echo $new_avatar_style; ?>/svg?seed=<?php echo urlencode($user['username']); ?>" alt="avatar" class="w-10 h-10 rounded-full bg-blue-100 flex-shrink-0">
                    <div class="flex-1 overflow-hidden">
                        <p class="font-semibold text-slate-800 truncate"><?php echo htmlspecialchars($user['username']); ?></p>
                        <p class="text-xs text-slate-500">Katıldı: <?php echo function_exists('time_ago') ? time_ago($user['created_at']) : date('d.m.Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- 3. Top Karma Kullanıcıları Modülü (YENİ TASARIM) -->
    <?php if (!empty($top_karma_users)): ?>
    <div class="bg-gradient-to-br from-yellow-50 to-amber-50 p-5 rounded-xl shadow-sm border border-yellow-200">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-yellow-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
            <h3 class="text-md font-bold text-yellow-800">🏆 Top Karma Kullanıcıları</h3>
        </div>
        <div id="karma-users-list" class="space-y-3">
            <?php foreach ($top_karma_users as $user): ?>
                <?php
                    $pop_avatar_style = function_exists('getAvatarStyle') ? getAvatarStyle($user['username']) : 'adventurer';
                ?>
                <a href="#" class="flex items-center space-x-3 group p-2 -m-2 rounded-lg transition-colors hover:bg-yellow-100/60">
                    <img src="https://api.dicebear.com/8.x/<?php echo $pop_avatar_style; ?>/svg?seed=<?php echo urlencode($user['username']); ?>" alt="avatar" class="w-10 h-10 rounded-full bg-yellow-100 flex-shrink-0">
                    <div class="flex-1 overflow-hidden">
                        <p class="font-semibold text-slate-800 group-hover:text-yellow-700 truncate"><?php echo htmlspecialchars($user['username']); ?></p>
                        <p class="text-xs text-slate-500 font-bold"><?php echo htmlspecialchars($user['karma']); ?> Karma Puanı</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <!-- === GÜNCELLEME SONU === -->

    <!-- 4. En Çok Beğenilenler Modülü (YENİ TASARIM) -->
    <?php if (!empty($popular_confessions)): ?>
    <div class="bg-gradient-to-br from-pink-50 to-fuchsia-50 p-5 rounded-xl shadow-sm border border-pink-200">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-pink-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
            <h3 class="text-md font-bold text-pink-800">En Çok Beğenilenler (7 Gün)</h3>
        </div>
        <ul class="space-y-3">
            <?php foreach ($popular_confessions as $index => $conf): ?>
                <li class="border-b border-pink-100 pb-3 last:border-b-0 last:pb-0">
                    <a href="view_confession.php?id=<?php echo htmlspecialchars($conf['id']); ?>" class="group">
                        <p class="data-ai-summary-source text-sm text-slate-600 group-hover:text-pink-600 transition-colors truncate">
                            "<?php echo htmlspecialchars($conf['content_short']); ?>..."
                        </p>
                        <p class="text-xs text-slate-400 font-medium">
                            <?php echo htmlspecialchars($conf['likes_count']); ?> beğeni
                        </p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- 5. Aktif Tartışmalar Modülü (YENİ TASARIM) -->
    <?php if (!empty($active_confessions)): ?>
    <div class="bg-gradient-to-br from-sky-50 to-cyan-50 p-5 rounded-xl shadow-sm border border-sky-200">
        <div class="flex items-center mb-4">
            <svg class="w-5 h-5 text-sky-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>
            <h3 class="text-md font-bold text-sky-800">Aktif Tartışmalar</h3>
        </div>
        <ul class="space-y-3">
            <?php foreach ($active_confessions as $index => $conf): ?>
                 <li class="border-b border-sky-100 pb-3 last:border-b-0 last:pb-0">
                    <a href="view_confession.php?id=<?php echo htmlspecialchars($conf['id']); ?>#comments-section" class="group">
                        <p class="data-ai-summary-source text-sm text-slate-600 group-hover:text-sky-600 transition-colors truncate">
                            "<?php echo htmlspecialchars($conf['content_short']); ?>..."
                        </p>
                        <p class="text-xs text-slate-400 font-medium">
                           <?php echo function_exists('time_ago') ? time_ago($conf['last_comment_time']) : date('d.m.Y H:i', strtotime($conf['last_comment_time'])); ?>
                        </p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

</aside>

<!-- 
==================================================================
KALDIRILDI: AI Topluluk Özeti için JavaScript
==================================================================
-->
<!-- <script> ... </script> -->