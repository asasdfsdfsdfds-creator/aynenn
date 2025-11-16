<?php
// GÜNCELLEME: Avatar stilleri bu dosyada da gerekli
$avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];
// Kullanıcı adına göre tutarlı bir stil seç
if ($user_is_logged_in && isset($current_username)) {
    $style_index_header = abs(crc32($current_username) % count($avatarStyles));
    $avatar_style_header = $avatarStyles[$style_index_header];
} else {
    $avatar_style_header = 'pixel-art'; // Varsayılan stil (giriş yapmamışsa)
}

// === YENİ: KİŞİSEL PANO İÇİN VERİ ÇEKME ===
$user_stats = ['karma' => 0, 'confession_count' => 0];

// --- KARMA EKONOMİSİ: ÇERÇEVE DEĞİŞKENİNİ BAŞLAT ---
$header_active_frame_class = '';
// --- KARMA EKONOMİSİ KOD SONU ---

if ($user_is_logged_in && isset($current_user_id) && isset($pdo)) {
    try {
        // Kullanıcının karma puanını ve itiraf sayısını tek sorguda çek
        $stmt = $pdo->prepare("
            SELECT 
                u.karma, 
                (SELECT COUNT(c.id) FROM confessions c WHERE c.user_id = u.id) AS confession_count 
            FROM users u
            WHERE u.id = :id
        ");
        $stmt->execute(['id' => $current_user_id]);
        
        $user_header_stats = $stmt->fetch(PDO::FETCH_ASSOC); 
        
        if ($user_header_stats) {
            $user_stats['karma'] = $user_header_stats['karma'];
            $user_stats['confession_count'] = $user_header_stats['confession_count'];
        }
        
        // --- KARMA EKONOMİSİ: AKTİF ÇERÇEVEYİ ÇEK ---
        // Sadece 'feature' (özellik) tipi ve 'is_active' = 1 olanı çek
        $stmt_frame = $pdo->prepare("
            SELECT si.item_id
            FROM user_inventory ui
            JOIN shop_items si ON ui.item_id = si.id
            WHERE 
                ui.user_id = ? AND 
                ui.is_active = 1 AND 
                si.type = 'feature'
            LIMIT 1 
        ");
        $stmt_frame->execute([$current_user_id]);
        $active_frame = $stmt_frame->fetch(PDO::FETCH_ASSOC);
        
        if ($active_frame) {
            // CSS sınıfını oluştur: 'feature-item-2' vb.
            $header_active_frame_class = 'feature-item-' . (int)$active_frame['item_id'];
        }
        // --- KARMA EKONOMİSİ KOD SONU ---
		
        
    } catch (PDOException $e) {
        error_log("Kişisel Pano (main_header.php) verisi çekilemedi: " . $e->getMessage());
    }
}
// === KOD SONU ===

// === YENİ: RÜTBE SİSTEMİ FONKSİYONU ===
// Hata vermemesi için 'function_exists' kontrolü eklendi
if (!function_exists('get_user_rank')) {
    function get_user_rank($karma) {
        if ($karma <= 10) {
            // 0-10
            return [
                'name' => 'Fısıldayan', 
                'color' => 'bg-slate-200 text-slate-700',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM7 10a3 3 0 116 0 3 3 0 01-6 0z" clip-rule="evenodd"></path></svg>'
            ];
        } elseif ($karma <= 50) {
            // 11-50
            return [
                'name' => 'Dinleyici', 
                'color' => 'bg-blue-200 text-blue-800',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.39-3.47 3.385a.75.75 0 00.275 1.26l4.22.868 1.83 4.401c.321.772 1.415.772 1.736 0l1.83-4.401 4.22-.868a.75.75 0 00.275-1.26l-3.47-3.385-4.753-.39-1.83-4.401z" clip-rule="evenodd"></path></svg>'
            ];
        } elseif ($karma <= 150) {
            // 51-150
            return [
                'name' => 'Sırdaş', 
                'color' => 'bg-green-200 text-green-800',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.08 3.32a1 1 0 00.95.69h3.498c.969 0 1.371 1.24.588 1.81l-2.83 2.05a1 1 0 00-.364 1.118l1.08 3.32c.3.922-.755 1.688-1.54 1.118l-2.83-2.05a1 1 0 00-1.175 0l-2.83 2.05c-.784.57-1.838-.196-1.54-1.118l1.08-3.32a1 1 0 00-.364-1.118L2.29 8.75c-.783-.57-.38-1.81.588-1.81h3.498a1 1 0 00.95-.69l1.08-3.32z"></path></svg>'
            ];
        } elseif ($karma <= 350) {
            // 151-350
            return [
                'name' => 'Dert Ortağı', 
                'color' => 'bg-indigo-200 text-indigo-800',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"></path><path fill-rule="evenodd" d="M.667 10.5C3.06 5.8 7.28 3 10 3s6.94 2.8 9.333 7.5c-2.393 4.7-6.553 7.5-9.333 7.5S2.393 15.2.667 10.5zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"></path></svg>'
            ];
        } elseif ($karma <= 750) {
            // 351-750
            return [
                'name' => 'Vicdan Sesi', 
                'color' => 'bg-purple-200 text-purple-800',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M11.25 10a.75.75 0 000-1.5h-2.5a.75.75 0 000 1.5h2.5z"></path><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM3.883 13.843a.75.75 0 011.06-1.06l1.373 1.374a.75.75 0 01-1.06 1.06L3.883 13.843zm11.173-1.06a.75.75 0 01-1.06 1.06l-1.373-1.374a.75.75 0 011.06-1.06l1.373 1.374z" clip-rule="evenodd"></path></svg>'
            ];
        } elseif ($karma <= 1500) {
            // 751-1500
            return [
                'name' => 'Yankı', 
                'color' => 'bg-pink-200 text-pink-800',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 3c-4.31 0-8 3.033-8 7a.75.75 0 00.75.75h2.323a.75.75 0 00.67-1.045A5.5 5.5 0 0110 5.5c1.48 0 2.822.59 3.82 1.528a.75.75 0 001.032-1.094A6.99 6.99 0 0010 3zm0 4a2.5 2.5 0 00-2.21 1.252.75.75 0 001.32.748A1 1 0 0110 7.5c.348 0 .68.17 1.002.434a.75.75 0 10.896-1.172A2.5 2.5 0 0010 6zm-1.5 5.25a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3z" clip-rule="evenodd"></path><path d="M10 18c-5.11 0-9.25-3.76-9.25-8.25a.75.75 0 011.5 0C2.25 14.12 5.74 16.5 10 16.5s7.75-2.38 7.75-6.75a.75.75 0 011.5 0C19.25 14.24 15.11 18 10 18z"></path></svg>'
            ];
        } elseif ($karma <= 3000) {
            // 1501-3000
            return [
                'name' => 'Sırların Sesi', 
                'color' => 'bg-amber-300 text-amber-900',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2c-1.716 0-3.408.106-5.07.31C3.806 2.42 3 3.36 3 4.512V10a2 2 0 002 2h3.5a.5.5 0 01.5.5v1.5a.5.5 0 00.5.5h2a.5.5 0 00.5-.5V12a.5.5 0 01.5-.5H15a2 2 0 002-2V4.512c0-1.152-.806-2.091-1.93-2.202C13.408 2.106 11.716 2 10 2zM5 6a1 1 0 100 2h1a1 1 0 100-2H5zm3 0a1 1 0 100 2h1a1 1 0 100-2H8zm6 0a1 1 0 100 2h1a1 1 0 100-2h-1z" clip-rule="evenodd"></path><path d="M3 13.5a.5.5 0 01.5-.5H11a.5.5 0 010 1H3.5a.5.5 0 01-.5-.5zM3.5 16a.5.5 0 000 1H11a.5.5 0 000-1H3.5z"></path></svg>'
            ];
        } else {
            // 3001+
            return [
                'name' => 'Aynenn\'in Ruhu', 
                'color' => 'bg-gradient-to-r from-red-500 to-yellow-500 text-white shadow-lg',
                'icon' => '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a.75.75 0 01.75.75V3h3.5a.75.75 0 010 1.5H12v1.5a.75.75 0 01-1.5 0V6H9v1.5a.75.75 0 01-1.5 0V6H6a.75.75 0 010-1.5h1.5V1.75A.75.75 0 0110 1zM9.049 6.32c.3-.921 1.603-.921 1.902 0l1.08 3.32a1 1 0 00.95.69h3.498c.969 0 1.371 1.24.588 1.81l-2.83 2.05a1 1 0 00-.364 1.118l1.08 3.32c.3.922-.755 1.688-1.54 1.118l-2.83-2.05a1 1 0 00-1.175 0l-2.83 2.05c-.784.57-1.838-.196-1.54-1.118l1.08-3.32a1 1 0 00-.364-1.118L2.29 12.14c-.783-.57-.38-1.81.588-1.81h3.498a1 1 0 00.95-.69l1.08-3.32z" clip-rule="evenodd"></path></svg>'
            ];
        }
    }
}
// === RÜTBE FONKSİYONU SONU ===

// === YENİ: Rütbeyi Hesapla (Kullanıcı giriş yapmışsa) ===
$current_rank = null;
if ($user_is_logged_in) {
    $current_rank = get_user_rank($user_stats['karma'] ?? 0);
}
// === YENİ KOD SONU ===
?>

<!-- YENİ: BİLDİRİM SİSTEMİ STİLLERİ -->
<style>
    /* Bildirim menüsü */
    #notification-dropdown {
        display: none;
        position: absolute;
        top: 100%;
        right: 0;
        margin-top: 12px;
        width: 360px;
        background-color: white;
        border-radius: 0.75rem; /* rounded-xl */
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb; /* border-gray-200 */
        z-index: 50;
        overflow: hidden;
        animation: fadeIn 0.2s ease-out;
    }
    #notification-dropdown.active {
        display: block;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    /* Bildirim balonu */
    #notification-badge {
        position: absolute;
        top: -5px;
        right: -8px;
        height: 20px;
        min-width: 20px;
        padding: 0 6px;
        border-radius: 9999px;
        background-color: #ef4444; /* bg-red-500 */
        color: white;
        font-size: 0.75rem; /* 12px */
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        transform: scale(0.9);
        transition: all 0.2s ease;
    }
    #notification-badge.hidden {
        display: none;
    }
    #notification-badge.pop {
        animation: popBadge 0.3s ease-out;
    }
    @keyframes popBadge {
        0% { transform: scale(0.9); }
        50% { transform: scale(1.2); }
        100% { transform: scale(0.9); }
    }
    /* Bildirim öğesi */
    .notification-item {
        transition: background-color 0.2s ease;
    }
    .notification-item:hover {
        background-color: #f9fafb; /* bg-gray-50 */
    }
    .notification-item.unread {
        background-color: #f0fdf4; /* green-50 */
    }
    
    /* --- KARMA EKONOMİSİ: ÇERÇEVE STİLLERİ EKLENDİ --- */
    /* (profile.php'den kopyalandı) */
    
    /* ÖRNEK: ALTIN PROFİL ÇERÇEVESİ (ID 2) */
    .profile-pic-wrapper.feature-item-2 {
        padding: 4px; /* Header'daki avatar daha küçük olduğu için 4px */
        background: linear-gradient(135deg, #FFD700, #F0A500, #B8860B, #FFD700);
        border-radius: 50%;
        box-shadow: 0 2px 8px rgba(255, 215, 0, 0.3);
        animation: gold-shine 3s infinite linear;
        background-size: 200% 200%; /* Animasyon için */
    }
    /* Header'daki avatarın 'w-8 h-8' olduğunu varsayıyoruz */
    .profile-pic-wrapper.feature-item-2 img {
        border-radius: 50%;
        border: 2px solid white; /* İç beyaz kenarlık */
        display: block;
        width: 100%; /* w-full */
        height: 100%; /* h-full */
    }

    @keyframes gold-shine {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }
    /* --- KARMA EKONOMİSİ STİLLERİ SONU --- */
    
</style>
<!-- BİLDİRİM SİSTEMİ STİLLERİ SONU -->


<header id="mainHeader" class="bg-white/80 backdrop-blur-sm sticky top-0 z-20 transition-all duration-300 border-b border-slate-200">
    <nav class="container mx-auto px-4 lg:px-6 py-3">
        <div class="flex justify-between items-center gap-4">
            
            <!-- Sol Bölüm: Logo + Linkler -->
            <div class="flex items-center gap-8">
                <a href="index.php" class="text-2xl font-bold text-[#34D399]">aynenn<span class="text-slate-700">.com</span></a>
                
                <!-- Masaüstü Menü Kapsayıcısı (Mobilde gizli) -->
                <div class="hidden md:flex items-center space-x-1 bg-gray-100 p-1.5 rounded-full shadow-inner border border-gray-200">
                    
                    <!-- Akış -->
                    <a href="index.php" class="flex items-center space-x-2 font-semibold text-sm transition-all duration-300 px-4 py-2 rounded-full <?php echo ($page_name == 'index.php') ? 'bg-white text-emerald-600 shadow' : 'hover:bg-white hover:shadow-sm'; ?>">
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        <span class="<?php echo ($page_name == 'index.php') ? '' : 'text-gray-500 hover:text-gray-800'; ?>">Akış</span>
                    </a>
                    
                    <!-- Keşfet -->
                    <a href="kesfet.php" class="flex items-center space-x-2 font-semibold text-sm transition-all duration-300 px-4 py-2 rounded-full <?php echo ($page_name == 'kesfet.php') ? 'bg-white text-emerald-600 shadow' : 'hover:bg-white hover:shadow-sm'; ?>">
                        <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2 1M4 7l2-1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5"></path></svg>
                        <span class="<?php echo ($page_name == 'kesfet.php') ? '' : 'text-gray-500 hover:text-gray-800'; ?>">Keşfet</span>
                    </a>
                    
                    <!-- Düello -->
                    <a href="duello.php" class="flex items-center space-x-2 font-semibold text-sm transition-all duration-300 px-4 py-2 rounded-full <?php echo ($page_name == 'duello.php') ? 'bg-white text-emerald-600 shadow' : 'hover:bg-white hover:shadow-sm'; ?>">
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.657 7.343A8 8 0 0117.657 18.657z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 16.121A3 3 0 1014.12 11.88l-4.242 4.242z"></path></svg>
                        <span class="<?php echo ($page_name == 'duello.php') ? '' : 'text-gray-500 hover:text-gray-800'; ?>">Düello</span>
                    </a>
                    
                    <!-- Kapışma -->
                    <a href="kapisma.php" class="flex items-center space-x-2 font-semibold text-sm transition-all duration-300 px-4 py-2 rounded-full <?php echo ($page_name == 'kapisma.php') ? 'bg-white text-emerald-600 shadow' : 'hover:bg-white hover:shadow-sm'; ?>">
                        <svg class="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span class="<?php echo ($page_name == 'kapisma.php') ? '' : 'text-gray-500 hover:text-gray-800'; ?>">Kapışma</span>
                    </a>

                    <!-- Kategoriler -->
                    <a id="kategori-linki" href="kategoriler.php" class="flex items-center space-x-2 font-semibold text-sm transition-all duration-300 px-4 py-2 rounded-full <?php echo ($page_name == 'kategoriler.php' || $page_name == 'kategori.php') ? 'bg-white text-emerald-600 shadow' : 'hover:bg-white hover:shadow-sm'; ?>">
                        <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
                        <span class="<?php echo ($page_name == 'kategoriler.php' || $page_name == 'kategori.php') ? '' : 'text-gray-500 hover:text-gray-800'; ?>">Kategoriler</span>
                    </a>

                </div>
            </div>
            
            
            <!-- === GÜNCELLEME: KİŞİSEL PANO (RÜTBE EKLENDİ VE TASARIM DÜZELTİLDİ) === -->
            <div class="flex-1 justify-center hidden md:flex items-center space-x-3">
                <?php if ($user_is_logged_in): // Sadece giriş yapmışsa göster ?>
                    
                    <!-- Karma Puanı Kutusu -->
                    <a href="profile.php" title="Karma Puanın" 
                       class="flex items-center space-x-2 text-slate-500 hover:text-yellow-600 transition-all duration-300 bg-white hover:shadow-md shadow-sm border border-gray-200 rounded-full px-4 py-1.5">
                        
                        <svg class="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        
                        <span class="font-bold text-sm">
                            <span id="header-karma-count"><?php echo htmlspecialchars($user_stats['karma'] ?? 0); ?></span>
                            <span class="font-medium text-slate-500 hidden lg:inline"> Karma</span>
                        </span>
                    </a>
                    
                    <!-- YENİ: Rütbe Kutusu (DÜZELTİLDİ) -->
                    <?php if (isset($current_rank)): // $current_rank'in tanımlı olduğundan emin ol ?>
                    <a href="profile.php" title="Rütben: <?php echo htmlspecialchars($current_rank['name']); ?>" 
                       class="flex items-center space-x-1.5 transition-all duration-300 hover:shadow-md shadow-sm border border-transparent rounded-full px-4 py-1.5 <?php echo $current_rank['color']; // Renk sınıfı ?>">
                        
                        <?php echo $current_rank['icon']; // İkon ?>
                        
                         <span class="font-bold text-sm">
                            <span class="font-medium hidden lg:inline"><?php echo htmlspecialchars($current_rank['name']); ?></span>
                        </span>
                    </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <!-- === YENİ KOD SONU === -->

            <!-- Sağ Bölüm: Eylem Butonları -->
            <!-- GÜNCELLEME: Canlı Bildirim Merkezi Eklendi -->
            <div class="flex-shrink-0 flex items-center space-x-2 sm:space-x-4">
                
                <a href="search.php" class="p-2 text-slate-600 hover:text-emerald-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </a>

                <?php if ($user_is_logged_in): ?>
                    
                    <!-- YENİ: BİLDİRİM MERKEZİ -->
                    <div class="relative">
                        <button id="notification-bell-btn" title="Bildirimler" class="p-2 rounded-full text-slate-500 hover:text-emerald-600 hover:bg-emerald-100 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                            <!-- Kırmızı bildirim balonu (JS ile yönetilecek) -->
                            <span id="notification-badge" class="hidden">0</span>
                        </button>
                        
                        <!-- Açılır Bildirim Menüsü -->
                        <div id="notification-dropdown">
                            <div class="flex justify-between items-center p-4 border-b border-gray-200">
                                <h3 class="font-bold text-gray-800">Bildirimler</h3>
                                <!-- <a href="#" class="text-xs text-emerald-600 hover:underline">Tümünü Okundu İşaretle</a> -->
                            </div>
                            <div id="notification-list" class="max-h-96 overflow-y-auto">
                                <!-- Bildirimler JS ile buraya yüklenecek -->
                                <div id="notification-loader" class="p-8 text-center">
                                    <div class="spinner w-6 h-6 border-2 border-emerald-100 border-t-emerald-500 mx-auto"></div>
                                </div>
                            </div>
                            <a href="#" id="notification-mark-all-read" class="block text-center p-3 bg-gray-50 text-sm text-emerald-600 font-medium hover:bg-gray-100">
                                Tümünü Okundu İşaretle
                            </a>
                        </div>
                    </div>
                    <!-- BİLDİRİM MERKEZİ SONU -->

                    <?php if ($is_admin): ?>
                        <a href="reports.php" title="Raporlar" class="hidden sm:inline-block p-2 rounded-full hover:bg-red-100 transition-colors <?php echo ($page_name == 'reports.php') ? 'text-red-500' : 'text-slate-500'; ?>">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </a>
                    <?php endif; ?>
                    
                    <!-- KARMA EKONOMİSİ: AVATAR ÇERÇEVE SARMALAYICI EKLENDİ -->
                    <a href="profile.php" class="flex items-center space-x-2 text-slate-600 text-sm hover:text-emerald-600 transition-colors">
                        <!-- $header_active_frame_class PHP'nin en üstünde tanımlandı -->
                        <!-- Orijinal 'w-8 h-8 rounded-full' sınıfları bu <div>'e taşındı -->
                        <div class="profile-pic-wrapper <?php echo $header_active_frame_class; ?> w-8 h-8 rounded-full">
                            <img src="https://api.dicebear.com/8.x/<?php echo $avatar_style_header; ?>/svg?seed=<?php echo urlencode($current_username); ?>" alt="avatar" class="w-full h-full rounded-full bg-emerald-100 flex-shrink-0">
                        </div>
                    </a>
                    <!-- KARMA EKONOMİSİ KOD SONU -->
                    
                    <button id="openModalBtn" 
                            class="hidden md:inline-flex items-center justify-center space-x-2
                                   bg-gradient-to-r from-emerald-500 to-green-500 
                                   text-white font-bold py-2 px-5 rounded-full 
                                   transition-all duration-300 ease-in-out
                                   shadow-md hover:shadow-lg 
                                   transform hover:scale-105 hover:brightness-110 text-base">
                        
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>İtiraf Et</span>
                    </button>

                <?php else: ?>
                    <a href="login.php" class="text-sm sm:text-base font-medium text-slate-600 hover:text-[#34D399]">Giriş Yap</a>
                    <a href="register.php" class="bg-[#34D399] text-white font-bold py-2 px-3 sm:px-5 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg text-sm sm:text-base">
                        Kayıt Ol
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </nav>
</header>

<!-- 
============================================================
MOBİL ALT MENÜ BAR (Hizalama Düzeltildi)
============================================================
-->
<?php if ($user_is_logged_in): // Mobil barı sadece giriş yapmış kullanıcılar görsün ?>
<div id="mobile-bottom-nav" class="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-white border-t border-slate-200 shadow-[0_-2px_10px_rgba(0,0,0,0.05)] z-30">
    
    <div class="flex justify-between items-center h-full w-full px-1">
        <!-- Akış Linki -->
        <a href="index.php" class="flex flex-col items-center justify-center text-xs font-medium flex-1 <?php echo ($page_name == 'index.php') ? 'text-emerald-600' : 'hover:text-emerald-600'; ?>">
            <svg class="w-6 h-6 mb-0.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span class="<?php echo ($page_name == 'index.php') ? '' : 'text-slate-500'; ?>">Akış</span>
        </a>
        
        <!-- Keşfet Linki -->
        <a href="kesfet.php" class="flex flex-col items-center justify-center text-xs font-medium flex-1 <?php echo ($page_name == 'kesfet.php') ? 'text-emerald-600' : 'hover:text-emerald-600'; ?>">
            <svg class="w-6 h-6 mb-0.5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2 1M4 7l2-1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5"></path></svg>
            <span class="<?php echo ($page_name == 'kesfet.php') ? '' : 'text-slate-500'; ?>">Keşfet</span>
        </a>
        
        <!-- Düello Linki (Mevcut) -->
        <a href="duello.php" class="flex flex-col items-center justify-center text-xs font-medium flex-1 <?php echo ($page_name == 'duello.php') ? 'text-emerald-600' : 'hover:text-emerald-600'; ?>">
            <svg class="w-6 h-6 mb-0.5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.657 7.343A8 8 0 0117.657 18.657z"></path></svg>
            <span class="<?php echo ($page_name == 'duello.php') ? '' : 'text-slate-500'; ?>">Düello</span>
        </a>

        <!-- YENİ: Kapışma Linki -->
        <a href="kapisma.php" class="flex flex-col items-center justify-center text-xs font-medium flex-1 <?php echo ($page_name == 'kapisma.php') ? 'text-emerald-600' : 'hover:text-emerald-600'; ?>">
            <svg class="w-6 h-6 mb-0.5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            <span class="<?php echo ($page_name == 'kapisma.php') ? '' : 'text-slate-500'; ?>">Kapışma</span>
        </a>
        
        <!-- Kategoriler Linki -->
        <a href="kategoriler.php" class="flex flex-col items-center justify-center text-xs font-medium flex-1 <?php echo ($page_name == 'kategoriler.php' || $page_name == 'kategori.php') ? 'text-emerald-600' : 'hover:text-emerald-600'; ?>">
            <svg class="w-6 h-6 mb-0.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
            <span class="<?php echo ($page_name == 'kategoriler.php' || $page_name == 'kategori.php') ? '' : 'text-slate-500'; ?>">Kategoriler</span>
        </a>
    </div>

    <!-- İtiraf Et Butonu (Absolute, Tam Ortada) -->
    <button id="openModalBtnMobile" 
            class="absolute left-1/2 top-0 transform -translate-x-1/2 -translate-y-4 
                   flex flex-col items-center justify-center">
        <span class="flex items-center justify-center w-14 h-14 bg-gradient-to-r from-emerald-500 to-green-500 rounded-full shadow-lg text-white">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
        </span>
    </button>
</div>
<?php endif; ?>
<!-- === MOBİL ALT MENÜ SONU === -->


<!-- 
============================================================
GLOBAL İTİRAF MODALI
============================================================
-->
<div id="confessionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-40">
    
    <!-- GÜNCELLEME: Modalın kendisi relative yapıldı, animasyon ekranı için -->
    <div id="modalContent" class="relative bg-white rounded-lg shadow-2xl w-full max-w-lg p-4 sm:p-6 transform transition-all -translate-y-20 opacity-0 overflow-hidden">
        
        <div class="flex justify-between items-start mb-4"> <!-- GÜNCELLENDİ: items-center -> items-start -->
            <!-- GÜNCELLENDİ: İkon eklendi -->
            <div class="flex items-center space-x-2">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </span>
                <h2 id="modalTitle" class="text-xl sm:text-2xl font-bold text-slate-800">İçini Dök, Rahatla...</h2>
            </div>
            <button id="closeModalBtn" class="text-slate-500 hover:text-slate-800"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
        </div>
        
        <form id="confessionForm" novalidate>
            
            <div id="confession-field" class="mb-3">
                <label for="confession" class="block text-slate-700 text-sm font-bold mb-2">İtirafın:</label>
                <textarea id="confession" name="confession" rows="4" sm:rows="6" required class="shadow-sm appearance-none border border-slate-300 rounded-lg w-full py-3 px-4 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-emerald-500 transition" placeholder="Aklındakileri, kalbindekileri buraya dök..."></textarea>
                <p id="error-message" class="text-red-500 text-xs italic mt-2 hidden">Bu alan boş bırakılamaz.</p>
            </div>

            <!-- Haftanın Teması Önerisi -->
            <div id="theme-suggestion-container" class="hidden mb-3 p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-sm transition-all duration-300">
                <span class="font-bold text-emerald-700">Haftanın Teması Önerisi:</span>
                <span id="theme-suggestion-text" class="text-emerald-600"></span>
            </div>

            <!-- AI Kategori Bilgilendirmesi -->
            <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm flex items-start space-x-2">
                <svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <p class="text-blue-800 text-xs sm:text-sm"> 
                    <strong class="font-semibold">Bilgilendirme:</strong> Kategori seçmenize gerek yoktur. Yapay zeka, itirafınızı analiz ederek en uygun konuya otomatik olarak atayacaktır.
                </p>
            </div>

            <!-- AI Araç Kutusu -->
            <div class="my-3 space-y-2">
                <!-- GÜNCELLENDİ: Toggle Buton Stili -->
                <button type="button" id="toggle-ai-tools" 
                        class="w-full bg-white border-2 border-dashed border-slate-300 text-slate-500 font-semibold py-3 px-4 rounded-lg 
                               hover:border-emerald-500 hover:text-emerald-600 transition duration-300 text-sm 
                               flex items-center justify-center space-x-2 group">
                    <svg class="w-5 h-5 transition-transform duration-300 ease-in-out group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                    <span>✨ AI Araç Kutusunu Aç</span>
                    <svg id="ai-toggle-arrow" class="w-4 h-4 ml-auto transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                
                <!-- GÜNCELLENDİ: Tepsi Stili (padding, bg, border) -->
                <div id="ai-button-tray" class="hidden space-y-2 max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-slate-50 p-3 rounded-lg border border-slate-200">
                    <!-- İlham Al Butonu (Tam genişlik) -->
                    <button type="button" id="geminiInspireBtn" class="w-full bg-emerald-100 text-emerald-700 font-semibold py-2 px-4 rounded-lg hover:bg-emerald-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                        <span>Konu Bul (İlham Al)</span>
                    </button>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <!-- Yazımı Geliştir Butonu -->
                        <button type="button" id="geminiRephraseBtn" class="flex-1 bg-indigo-100 text-indigo-700 font-semibold py-2 px-3 rounded-lg hover:bg-indigo-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Yazımı Geliştir</span>
                        </button>
                        <!-- Destek Al Butonu -->
                        <button type="button" id="geminiPerspectiveBtn" class="flex-1 bg-green-100 text-green-700 font-semibold py-2 px-3 rounded-lg hover:bg-green-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path></svg>
                            <span>Destek Al</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Gemini Yanıt Alanı -->
            <div id="geminiResponseArea" class="hidden my-3 p-3 bg-slate-50 rounded-lg border border-slate-200">
                <div id="geminiLoader" class="hidden text-center">
                    <svg class="animate-spin h-5 w-5 text-slate-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="text-slate-600 text-sm mt-2">✨ Yanıt hazırlanıyor...</p>
                </div>
                <div id="geminiResponseContent" class="text-slate-700 text-sm prose prose-sm"></div>
            </div>

            <!-- Form Eylemleri -->
            <div class="flex flex-col sm:flex-row justify-between items-center sm:space-y-0 space-y-4">
                
                <!-- GÜNCELLEME: Şık Checkbox Tasarımı -->
                <label for="confession-anonymous" class="flex items-center cursor-pointer group">
                    <input id="confession-anonymous" type="checkbox" class="peer sr-only">
                    <!-- Özel Checkbox Kutusu -->
                    <div class="w-5 h-5 bg-white border-2 border-slate-300 rounded 
                                transition-all duration-300 
                                group-hover:border-slate-400
                                peer-checked:bg-emerald-500 peer-checked:border-emerald-500
                                flex items-center justify-center shrink-0">
                        <!-- Checkmark (Gizli) -->
                        <svg class="w-3 h-3 text-white hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</span>
                </label>
                <!-- === Şık Checkbox Sonu === -->

                <button type="submit" id="submitBtn" class="bg-[#34D399] w-full sm:w-auto text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg transform hover:scale-105 flex items-center justify-center min-w-[120px]">
                    Paylaş
                </button>
            </div>
        </form>

        <!-- 
        ============================================================
        YENİ: GÖNDERİM ANİMASYONU EKRANI
        ============================================================
        -->
        <div id="submission-animation" 
             class="absolute inset-0 bg-white/95 backdrop-blur-sm flex-col items-center justify-center p-6 
                    rounded-lg hidden z-20 transition-opacity duration-300">
            
            <div class="spinner w-12 h-12 text-emerald-500" style="border-width: 4px;"></div>
            <h3 class="text-xl font-bold text-slate-700 mt-4">İtirafın Gönderiliyor...</h3>
            
            <ul class="mt-4 space-y-2 w-full max-w-xs">
                <!-- Adım 1: Kontrol Ediliyor -->
                <li id="anim-step-1" class="flex items-center text-slate-500 opacity-40 transition-all duration-500">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Metin kontrol ediliyor...</span>
                </li>
                <!-- Adım 2: AI Kategori -->
                <li id="anim-step-2" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 100ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span>AI kategori belirleniyor...</span>
                </li>
                <!-- Adım 3: Anonimleştirme -->
                <li id="anim-step-3" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 200ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span>Güvenlik kontrolü yapılıyor...</span>
                </li>
                <!-- Adım 4: Moderasyon -->
                <li id="anim-step-4" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 300ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Moderatöre yönlendiriliyor...</span>
                </li>
            </ul>
        </div>
        <!-- === ANİMASYON EKRANI SONU === -->

    </div>
</div>
<!-- === GLOBAL MODAL SONU === -->

<!-- YENİ: BİLDİRİM SİSTEMİ JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    
    const bellBtn = document.getElementById('notification-bell-btn');
    const dropdown = document.getElementById('notification-dropdown');
    const badge = document.getElementById('notification-badge');
    const list = document.getElementById('notification-list');
    const loader = document.getElementById('notification-loader');
    const markAllReadBtn = document.getElementById('notification-mark-all-read');
    let isDropdownOpen = false;

    // Sadece giriş yapmış kullanıcılar için çalış
    if (!bellBtn) {
        return;
    }

    // İkon türüne göre HTML eşleştir
    function getIconForType(type) {
        switch(type) {
            case 'comment':
                return '<svg class="w-6 h-6 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>';
            case 'like':
                return '<svg class="w-6 h-6 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>';
            case 'rank_up':
                return '<svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>';
            default:
                return '<svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>';
        }
    }

    // API'den bildirimleri çeker
    async function fetchNotifications() {
        try {
            const response = await fetch('api/get_notifications.php');
            const data = await response.json();

            if (!data.success) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Bildirimler yüklenemedi.</p>';
                return;
            }

            // Okunmamış sayısını balona yaz
            updateBadge(data.unread_count || 0);

            // Listeyi doldur
            if (data.notifications.length === 0) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Yeni bildirim yok.</p>';
            } else {
                list.innerHTML = ''; // Temizle
                data.notifications.forEach(notif => {
                    const item = document.createElement('a');
                    item.href = notif.link || '#';
                    item.className = 'notification-item flex items-start gap-3 p-4 border-b border-gray-100 ' + (notif.is_read == 0 ? 'unread' : '');
                    
                    const iconHTML = `<div class="w-6 h-6 shrink-0 mt-0.5">${getIconForType(notif.type)}</div>`;
                    const messageHTML = `
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">${notif.message}</p>
                            <p class="text-xs text-gray-400 mt-1">${notif.time_ago}</p>
                        </div>
                    `;
                    // Okunmamış işareti
                    const unreadDot = notif.is_read == 0 ? '<div class="w-2 h-2 bg-emerald-500 rounded-full shrink-0 mt-2"></div>' : '<div class="w-2 h-2"></div>';

                    item.innerHTML = iconHTML + messageHTML + unreadDot;
                    list.appendChild(item);
                });
            }
            
        } catch (error) {
            console.error('Bildirimler alınamadı:', error);
            list.innerHTML = '<p class="p-4 text-sm text-center text-red-500">Bir hata oluştu.</p>';
        } finally {
            loader.style.display = 'none'; // Yükleyiciyi gizle
        }
    }

    // Kırmızı balonu günceller
    function updateBadge(count) {
        if (count > 0) {
            // Sadece sayı değiştiyse animasyonu tetikle
            if (badge.textContent != count) {
                badge.classList.add('pop');
                setTimeout(() => badge.classList.remove('pop'), 300);
            }
            badge.textContent = count;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '0';
            badge.classList.add('hidden');
        }
    }

    // Zile tıklandığında menüyü aç/kapat
    bellBtn.addEventListener('click', () => {
        if (isDropdownOpen) {
            dropdown.classList.remove('active');
        } else {
            dropdown.classList.add('active');
            // Menü açıldığında bildirimleri yenile
            list.innerHTML = '';
            loader.style.display = 'block';
            fetchNotifications();
            // Açtıktan sonra okunmamışları API'ye bildir
            markAsRead();
        }
        isDropdownOpen = !isDropdownOpen;
    });

    // Tümünü okundu işaretle butonuna tıklandığında
    markAllReadBtn.addEventListener('click', (e) => {
        e.preventDefault();
        markAsRead(true); // 'true' parametresi, listeyi anında güncellemek için
    });

    // Bildirimleri okundu olarak işaretler
    async function markAsRead(forceRefresh = false) {
        // Kırmızı balonu hemen sıfırla (anlık tepki için)
        if (badge.textContent != '0') {
            updateBadge(0);
        }
        
        if (forceRefresh) {
            list.innerHTML = '';
            loader.style.display = 'block';
        }

        try {
            await fetch('api/mark_notifications_read.php', { method: 'POST' });
            if (forceRefresh) {
                fetchNotifications(); // Listeyi yeniden yükle
            }
        } catch (error) {
            console.error('Okundu işaretlenemedi:', error);
        }
    }

    // Dışarıya tıklandığında menüyü kapat
    document.addEventListener('click', (e) => {
        if (isDropdownOpen && !bellBtn.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
            isDropdownOpen = false;
        }
    });

    // Sayfa yüklendiğinde ilk veriyi çek (sadece sayı için)
    fetchNotifications();
    
    // Her 30 saniyede bir yeni bildirim var mı diye kontrol et (sadece sayı için)
    setInterval(async () => {
        if (!isDropdownOpen) { // Menü kapalıyken arka planda kontrol et
            try {
                const response = await fetch('api/get_notifications.php');
                const data = await response.json();
                if (data.success) {
                    updateBadge(data.unread_count || 0);
                }
            } catch (e) {}
        }
    }, 30000); // 30 saniye
});
</script>
<!-- BİLDİRİM SİSTEMİ JAVASCRIPT SONU -->


<!-- 
============================================================
GLOBAL İTİRAF MODALI
============================================================
-->
<div id="confessionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-40">
    
    <!-- GÜNCELLEME: Modalın kendisi relative yapıldı, animasyon ekranı için -->
    <div id="modalContent" class="relative bg-white rounded-lg shadow-2xl w-full max-w-lg p-4 sm:p-6 transform transition-all -translate-y-20 opacity-0 overflow-hidden">
        
        <div class="flex justify-between items-start mb-4"> <!-- GÜNCELLENDİ: items-center -> items-start -->
            <!-- GÜNCELLENDİ: İkon eklendi -->
            <div class="flex items-center space-x-2">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </span>
                <h2 id="modalTitle" class="text-xl sm:text-2xl font-bold text-slate-800">İçini Dök, Rahatla...</h2>
            </div>
            <button id="closeModalBtn" class="text-slate-500 hover:text-slate-800"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
        </div>
        
        <form id="confessionForm" novalidate>
            
            <div id="confession-field" class="mb-3">
                <label for="confession" class="block text-slate-700 text-sm font-bold mb-2">İtirafın:</label>
                <textarea id="confession" name="confession" rows="4" sm:rows="6" required class="shadow-sm appearance-none border border-slate-300 rounded-lg w-full py-3 px-4 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-emerald-500 transition" placeholder="Aklındakileri, kalbindekileri buraya dök..."></textarea>
                <p id="error-message" class="text-red-500 text-xs italic mt-2 hidden">Bu alan boş bırakılamaz.</p>
            </div>

            <!-- Haftanın Teması Önerisi -->
            <div id="theme-suggestion-container" class="hidden mb-3 p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-sm transition-all duration-300">
                <span class="font-bold text-emerald-700">Haftanın Teması Önerisi:</span>
                <span id="theme-suggestion-text" class="text-emerald-600"></span>
            </div>

            <!-- AI Kategori Bilgilendirmesi -->
            <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm flex items-start space-x-2">
                <svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <p class="text-blue-800 text-xs sm:text-sm"> 
                    <strong class="font-semibold">Bilgilendirme:</strong> Kategori seçmenize gerek yoktur. Yapay zeka, itirafınızı analiz ederek en uygun konuya otomatik olarak atayacaktır.
                </p>
            </div>

            <!-- AI Araç Kutusu -->
            <div class="my-3 space-y-2">
                <!-- GÜNCELLENDİ: Toggle Buton Stili -->
                <button type="button" id="toggle-ai-tools" 
                        class="w-full bg-white border-2 border-dashed border-slate-300 text-slate-500 font-semibold py-3 px-4 rounded-lg 
                               hover:border-emerald-500 hover:text-emerald-600 transition duration-300 text-sm 
                               flex items-center justify-center space-x-2 group">
                    <svg class="w-5 h-5 transition-transform duration-300 ease-in-out group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                    <span>✨ AI Araç Kutusunu Aç</span>
                    <svg id="ai-toggle-arrow" class="w-4 h-4 ml-auto transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                
                <!-- GÜNCELLENDİ: Tepsi Stili (padding, bg, border) -->
                <div id="ai-button-tray" class="hidden space-y-2 max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-slate-50 p-3 rounded-lg border border-slate-200">
                    <!-- İlham Al Butonu (Tam genişlik) -->
                    <button type="button" id="geminiInspireBtn" class="w-full bg-emerald-100 text-emerald-700 font-semibold py-2 px-4 rounded-lg hover:bg-emerald-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                        <span>Konu Bul (İlham Al)</span>
                    </button>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <!-- Yazımı Geliştir Butonu -->
                        <button type="button" id="geminiRephraseBtn" class="flex-1 bg-indigo-100 text-indigo-700 font-semibold py-2 px-3 rounded-lg hover:bg-indigo-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Yazımı Geliştir</span>
                        </button>
                        <!-- Destek Al Butonu -->
                        <button type="button" id="geminiPerspectiveBtn" class="flex-1 bg-green-100 text-green-700 font-semibold py-2 px-3 rounded-lg hover:bg-green-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path></svg>
                            <span>Destek Al</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Gemini Yanıt Alanı -->
            <div id="geminiResponseArea" class="hidden my-3 p-3 bg-slate-50 rounded-lg border border-slate-200">
                <div id="geminiLoader" class="hidden text-center">
                    <svg class="animate-spin h-5 w-5 text-slate-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="text-slate-600 text-sm mt-2">✨ Yanıt hazırlanıyor...</p>
                </div>
                <div id="geminiResponseContent" class="text-slate-700 text-sm prose prose-sm"></div>
            </div>

            <!-- Form Eylemleri -->
            <div class="flex flex-col sm:flex-row justify-between items-center sm:space-y-0 space-y-4">
                
                <!-- GÜNCELLEME: Şık Checkbox Tasarımı -->
                <label for="confession-anonymous" class="flex items-center cursor-pointer group">
                    <input id="confession-anonymous" type="checkbox" class="peer sr-only">
                    <!-- Özel Checkbox Kutusu -->
                    <div class="w-5 h-5 bg-white border-2 border-slate-300 rounded 
                                transition-all duration-300 
                                group-hover:border-slate-400
                                peer-checked:bg-emerald-500 peer-checked:border-emerald-500
                                flex items-center justify-center shrink-0">
                        <!-- Checkmark (Gizli) -->
                        <svg class="w-3 h-3 text-white hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</span>
                </label>
                <!-- === Şık Checkbox Sonu === -->

                <button type="submit" id="submitBtn" class="bg-[#34D399] w-full sm:w-auto text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg transform hover:scale-105 flex items-center justify-center min-w-[120px]">
                    Paylaş
                </button>
            </div>
        </form>

        <!-- 
        ============================================================
        YENİ: GÖNDERİM ANİMASYONU EKRANI
        ============================================================
        -->
        <div id="submission-animation" 
             class="absolute inset-0 bg-white/95 backdrop-blur-sm flex-col items-center justify-center p-6 
                    rounded-lg hidden z-20 transition-opacity duration-300">
            
            <div class="spinner w-12 h-12 text-emerald-500" style="border-width: 4px;"></div>
            <h3 class="text-xl font-bold text-slate-700 mt-4">İtirafın Gönderiliyor...</h3>
            
            <ul class="mt-4 space-y-2 w-full max-w-xs">
                <!-- Adım 1: Kontrol Ediliyor -->
                <li id="anim-step-1" class="flex items-center text-slate-500 opacity-40 transition-all duration-500">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Metin kontrol ediliyor...</span>
                </li>
                <!-- Adım 2: AI Kategori -->
                <li id="anim-step-2" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 100ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span>AI kategori belirleniyor...</span>
                </li>
                <!-- Adım 3: Anonimleştirme -->
                <li id="anim-step-3" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 200ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span>Güvenlik kontrolü yapılıyor...</span>
                </li>
                <!-- Adım 4: Moderasyon -->
                <li id="anim-step-4" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 300ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Moderatöre yönlendiriliyor...</span>
                </li>
            </ul>
        </div>
        <!-- === ANİMASYON EKRANI SONU === -->

    </div>
</div>
<!-- === GLOBAL MODAL SONU === -->

<!-- YENİ: BİLDİRİM SİSTEMİ JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    
    const bellBtn = document.getElementById('notification-bell-btn');
    const dropdown = document.getElementById('notification-dropdown');
    const badge = document.getElementById('notification-badge');
    const list = document.getElementById('notification-list');
    const loader = document.getElementById('notification-loader');
    const markAllReadBtn = document.getElementById('notification-mark-all-read');
    let isDropdownOpen = false;

    // Sadece giriş yapmış kullanıcılar için çalış
    if (!bellBtn) {
        return;
    }

    // İkon türüne göre HTML eşleştir
    function getIconForType(type) {
        switch(type) {
            case 'comment':
                return '<svg class="w-6 h-6 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>';
            case 'like':
                return '<svg class="w-6 h-6 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>';
            case 'rank_up':
                return '<svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>';
            default:
                return '<svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>';
        }
    }

    // API'den bildirimleri çeker
    async function fetchNotifications() {
        try {
            const response = await fetch('api/get_notifications.php');
            const data = await response.json();

            if (!data.success) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Bildirimler yüklenemedi.</p>';
                return;
            }

            // Okunmamış sayısını balona yaz
            updateBadge(data.unread_count || 0);

            // Listeyi doldur
            if (data.notifications.length === 0) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Yeni bildirim yok.</p>';
            } else {
                list.innerHTML = ''; // Temizle
                data.notifications.forEach(notif => {
                    const item = document.createElement('a');
                    item.href = notif.link || '#';
                    item.className = 'notification-item flex items-start gap-3 p-4 border-b border-gray-100 ' + (notif.is_read == 0 ? 'unread' : '');
                    
                    const iconHTML = `<div class="w-6 h-6 shrink-0 mt-0.5">${getIconForType(notif.type)}</div>`;
                    const messageHTML = `
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">${notif.message}</p>
                            <p class="text-xs text-gray-400 mt-1">${notif.time_ago}</p>
                        </div>
                    `;
                    // Okunmamış işareti
                    const unreadDot = notif.is_read == 0 ? '<div class="w-2 h-2 bg-emerald-500 rounded-full shrink-0 mt-2"></div>' : '<div class="w-2 h-2"></div>';

                    item.innerHTML = iconHTML + messageHTML + unreadDot;
                    list.appendChild(item);
                });
            }
            
        } catch (error) {
            console.error('Bildirimler alınamadı:', error);
            list.innerHTML = '<p class="p-4 text-sm text-center text-red-500">Bir hata oluştu.</p>';
        } finally {
            loader.style.display = 'none'; // Yükleyiciyi gizle
        }
    }

    // Kırmızı balonu günceller
    function updateBadge(count) {
        if (count > 0) {
            // Sadece sayı değiştiyse animasyonu tetikle
            if (badge.textContent != count) {
                badge.classList.add('pop');
                setTimeout(() => badge.classList.remove('pop'), 300);
            }
            badge.textContent = count;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '0';
            badge.classList.add('hidden');
        }
    }

    // Zile tıklandığında menüyü aç/kapat
    bellBtn.addEventListener('click', () => {
        if (isDropdownOpen) {
            dropdown.classList.remove('active');
        } else {
            dropdown.classList.add('active');
            // Menü açıldığında bildirimleri yenile
            list.innerHTML = '';
            loader.style.display = 'block';
            fetchNotifications();
            // Açtıktan sonra okunmamışları API'ye bildir
            markAsRead();
        }
        isDropdownOpen = !isDropdownOpen;
    });

    // Tümünü okundu işaretle butonuna tıklandığında
    markAllReadBtn.addEventListener('click', (e) => {
        e.preventDefault();
        markAsRead(true); // 'true' parametresi, listeyi anında güncellemek için
    });

    // Bildirimleri okundu olarak işaretler
    async function markAsRead(forceRefresh = false) {
        // Kırmızı balonu hemen sıfırla (anlık tepki için)
        if (badge.textContent != '0') {
            updateBadge(0);
        }
        
        if (forceRefresh) {
            list.innerHTML = '';
            loader.style.display = 'block';
        }

        try {
            await fetch('api/mark_notifications_read.php', { method: 'POST' });
            if (forceRefresh) {
                fetchNotifications(); // Listeyi yeniden yükle
            }
        } catch (error) {
            console.error('Okundu işaretlenemedi:', error);
        }
    }

    // Dışarıya tıklandığında menüyü kapat
    document.addEventListener('click', (e) => {
        if (isDropdownOpen && !bellBtn.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
            isDropdownOpen = false;
        }
    });

    // Sayfa yüklendiğinde ilk veriyi çek (sadece sayı için)
    fetchNotifications();
    
    // Her 30 saniyede bir yeni bildirim var mı diye kontrol et (sadece sayı için)
    setInterval(async () => {
        if (!isDropdownOpen) { // Menü kapalıyken arka planda kontrol et
            try {
                const response = await fetch('api/get_notifications.php');
                const data = await response.json();
                if (data.success) {
                    updateBadge(data.unread_count || 0);
                }
            } catch (e) {}
        }
    }, 30000); // 30 saniye
});
</script>
<!-- BİLDİRİM SİSTEMİ JAVASCRIPT SONU -->


<!-- 
============================================================
GLOBAL İTİRAF MODALI
============================================================
-->
<div id="confessionModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-40">
    
    <!-- GÜNCELLEME: Modalın kendisi relative yapıldı, animasyon ekranı için -->
    <div id="modalContent" class="relative bg-white rounded-lg shadow-2xl w-full max-w-lg p-4 sm:p-6 transform transition-all -translate-y-20 opacity-0 overflow-hidden">
        
        <div class="flex justify-between items-start mb-4"> <!-- GÜNCELLENDİ: items-center -> items-start -->
            <!-- GÜNCELLENDİ: İkon eklendi -->
            <div class="flex items-center space-x-2">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </span>
                <h2 id="modalTitle" class="text-xl sm:text-2xl font-bold text-slate-800">İçini Dök, Rahatla...</h2>
            </div>
            <button id="closeModalBtn" class="text-slate-500 hover:text-slate-800"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
        </div>
        
        <form id="confessionForm" novalidate>
            
            <div id="confession-field" class="mb-3">
                <label for="confession" class="block text-slate-700 text-sm font-bold mb-2">İtirafın:</label>
                <textarea id="confession" name="confession" rows="4" sm:rows="6" required class="shadow-sm appearance-none border border-slate-300 rounded-lg w-full py-3 px-4 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-emerald-500 transition" placeholder="Aklındakileri, kalbindekileri buraya dök..."></textarea>
                <p id="error-message" class="text-red-500 text-xs italic mt-2 hidden">Bu alan boş bırakılamaz.</p>
            </div>

            <!-- Haftanın Teması Önerisi -->
            <div id="theme-suggestion-container" class="hidden mb-3 p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-sm transition-all duration-300">
                <span class="font-bold text-emerald-700">Haftanın Teması Önerisi:</span>
                <span id="theme-suggestion-text" class="text-emerald-600"></span>
            </div>

            <!-- AI Kategori Bilgilendirmesi -->
            <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm flex items-start space-x-2">
                <svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <p class="text-blue-800 text-xs sm:text-sm"> 
                    <strong class="font-semibold">Bilgilendirme:</strong> Kategori seçmenize gerek yoktur. Yapay zeka, itirafınızı analiz ederek en uygun konuya otomatik olarak atayacaktır.
                </p>
            </div>

            <!-- AI Araç Kutusu -->
            <div class="my-3 space-y-2">
                <!-- GÜNCELLENDİ: Toggle Buton Stili -->
                <button type="button" id="toggle-ai-tools" 
                        class="w-full bg-white border-2 border-dashed border-slate-300 text-slate-500 font-semibold py-3 px-4 rounded-lg 
                               hover:border-emerald-500 hover:text-emerald-600 transition duration-300 text-sm 
                               flex items-center justify-center space-x-2 group">
                    <svg class="w-5 h-5 transition-transform duration-300 ease-in-out group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                    <span>✨ AI Araç Kutusunu Aç</span>
                    <svg id="ai-toggle-arrow" class="w-4 h-4 ml-auto transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                
                <!-- GÜNCELLENDİ: Tepsi Stili (padding, bg, border) -->
                <div id="ai-button-tray" class="hidden space-y-2 max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-slate-50 p-3 rounded-lg border border-slate-200">
                    <!-- İlham Al Butonu (Tam genişlik) -->
                    <button type="button" id="geminiInspireBtn" class="w-full bg-emerald-100 text-emerald-700 font-semibold py-2 px-4 rounded-lg hover:bg-emerald-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 12L17.438 14.846a4.5 4.5 0 00-3.09 3.09L12 20.75l.813-2.846a4.5 4.5 0 003.09-3.09L18.75 12l-2.846-.813a4.5 4.5 0 00-3.09-3.09L12 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L18.75 12z"></path></svg>
                        <span>Konu Bul (İlham Al)</span>
                    </button>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <!-- Yazımı Geliştir Butonu -->
                        <button type="button" id="geminiRephraseBtn" class="flex-1 bg-indigo-100 text-indigo-700 font-semibold py-2 px-3 rounded-lg hover:bg-indigo-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            <span>Yazımı Geliştir</span>
                        </button>
                        <!-- Destek Al Butonu -->
                        <button type="button" id="geminiPerspectiveBtn" class="flex-1 bg-green-100 text-green-700 font-semibold py-2 px-3 rounded-lg hover:bg-green-200 transition duration-300 text-sm flex items-center justify-center space-x-1.5 transform hover:scale-105">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path></svg>
                            <span>Destek Al</span>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Gemini Yanıt Alanı -->
            <div id="geminiResponseArea" class="hidden my-3 p-3 bg-slate-50 rounded-lg border border-slate-200">
                <div id="geminiLoader" class="hidden text-center">
                    <svg class="animate-spin h-5 w-5 text-slate-500 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="text-slate-600 text-sm mt-2">✨ Yanıt hazırlanıyor...</p>
                </div>
                <div id="geminiResponseContent" class="text-slate-700 text-sm prose prose-sm"></div>
            </div>

            <!-- Form Eylemleri -->
            <div class="flex flex-col sm:flex-row justify-between items-center sm:space-y-0 space-y-4">
                
                <!-- GÜNCELLEME: Şık Checkbox Tasarımı -->
                <label for="confession-anonymous" class="flex items-center cursor-pointer group">
                    <input id="confession-anonymous" type="checkbox" class="peer sr-only">
                    <!-- Özel Checkbox Kutusu -->
                    <div class="w-5 h-5 bg-white border-2 border-slate-300 rounded 
                                transition-all duration-300 
                                group-hover:border-slate-400
                                peer-checked:bg-emerald-500 peer-checked:border-emerald-500
                                flex items-center justify-center shrink-0">
                        <!-- Checkmark (Gizli) -->
                        <svg class="w-3 h-3 text-white hidden peer-checked:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="ml-2 block text-sm text-gray-900">Anonim olarak gönder</span>
                </label>
                <!-- === Şık Checkbox Sonu === -->

                <button type="submit" id="submitBtn" class="bg-[#34D399] w-full sm:w-auto text-white font-bold py-2 px-6 rounded-lg hover:bg-emerald-500 transition duration-300 shadow-lg transform hover:scale-105 flex items-center justify-center min-w-[120px]">
                    Paylaş
                </button>
            </div>
        </form>

        <!-- 
        ============================================================
        YENİ: GÖNDERİM ANİMASYONU EKRANI
        ============================================================
        -->
        <div id="submission-animation" 
             class="absolute inset-0 bg-white/95 backdrop-blur-sm flex-col items-center justify-center p-6 
                    rounded-lg hidden z-20 transition-opacity duration-300">
            
            <div class="spinner w-12 h-12 text-emerald-500" style="border-width: 4px;"></div>
            <h3 class="text-xl font-bold text-slate-700 mt-4">İtirafın Gönderiliyor...</h3>
            
            <ul class="mt-4 space-y-2 w-full max-w-xs">
                <!-- Adım 1: Kontrol Ediliyor -->
                <li id="anim-step-1" class="flex items-center text-slate-500 opacity-40 transition-all duration-500">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Metin kontrol ediliyor...</span>
                </li>
                <!-- Adım 2: AI Kategori -->
                <li id="anim-step-2" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 100ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>
                    <span>AI kategori belirleniyor...</span>
                </li>
                <!-- Adım 3: Anonimleştirme -->
                <li id="anim-step-3" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 200ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span>Güvenlik kontrolü yapılıyor...</span>
                </li>
                <!-- Adım 4: Moderasyon -->
                <li id="anim-step-4" class="flex items-center text-slate-500 opacity-40 transition-all duration-500" style="transition-delay: 300ms;">
                    <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Moderatöre yönlendiriliyor...</span>
                </li>
            </ul>
        </div>
        <!-- === ANİMASYON EKRANI SONU === -->

    </div>
</div>
<!-- === GLOBAL MODAL SONU === -->

<!-- YENİ: BİLDİRİM SİSTEMİ JAVASCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    
    const bellBtn = document.getElementById('notification-bell-btn');
    const dropdown = document.getElementById('notification-dropdown');
    const badge = document.getElementById('notification-badge');
    const list = document.getElementById('notification-list');
    const loader = document.getElementById('notification-loader');
    const markAllReadBtn = document.getElementById('notification-mark-all-read');
    let isDropdownOpen = false;

    // Sadece giriş yapmış kullanıcılar için çalış
    if (!bellBtn) {
        return;
    }

    // İkon türüne göre HTML eşleştir
    function getIconForType(type) {
        switch(type) {
            case 'comment':
                return '<svg class="w-6 h-6 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 5.523-4.477 10-10 10S1 17.523 1 12 5.477 2 11 2s10 4.477 10 10z"></path></svg>';
            case 'like':
                return '<svg class="w-6 h-6 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>';
            case 'rank_up':
                return '<svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.98 9.11c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>';
            default:
                return '<svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>';
        }
    }

    // API'den bildirimleri çeker
    async function fetchNotifications() {
        try {
            const response = await fetch('api/get_notifications.php');
            const data = await response.json();

            if (!data.success) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Bildirimler yüklenemedi.</p>';
                return;
            }

            // Okunmamış sayısını balona yaz
            updateBadge(data.unread_count || 0);

            // Listeyi doldur
            if (data.notifications.length === 0) {
                list.innerHTML = '<p class="p-4 text-sm text-center text-gray-500">Yeni bildirim yok.</p>';
            } else {
                list.innerHTML = ''; // Temizle
                data.notifications.forEach(notif => {
                    const item = document.createElement('a');
                    item.href = notif.link || '#';
                    item.className = 'notification-item flex items-start gap-3 p-4 border-b border-gray-100 ' + (notif.is_read == 0 ? 'unread' : '');
                    
                    const iconHTML = `<div class="w-6 h-6 shrink-0 mt-0.5">${getIconForType(notif.type)}</div>`;
                    const messageHTML = `
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">${notif.message}</p>
                            <p class="text-xs text-gray-400 mt-1">${notif.time_ago}</p>
                        </div>
                    `;
                    // Okunmamış işareti
                    const unreadDot = notif.is_read == 0 ? '<div class="w-2 h-2 bg-emerald-500 rounded-full shrink-0 mt-2"></div>' : '<div class="w-2 h-2"></div>';

                    item.innerHTML = iconHTML + messageHTML + unreadDot;
                    list.appendChild(item);
                });
            }
            
        } catch (error) {
            console.error('Bildirimler alınamadı:', error);
            list.innerHTML = '<p class="p-4 text-sm text-center text-red-500">Bir hata oluştu.</p>';
        } finally {
            loader.style.display = 'none'; // Yükleyiciyi gizle
        }
    }

    // Kırmızı balonu günceller
    function updateBadge(count) {
        if (count > 0) {
            // Sadece sayı değiştiyse animasyonu tetikle
            if (badge.textContent != count) {
                badge.classList.add('pop');
                setTimeout(() => badge.classList.remove('pop'), 300);
            }
            badge.textContent = count;
            badge.classList.remove('hidden');
        } else {
            badge.textContent = '0';
            badge.classList.add('hidden');
        }
    }

    // Zile tıklandığında menüyü aç/kapat
    bellBtn.addEventListener('click', () => {
        if (isDropdownOpen) {
            dropdown.classList.remove('active');
        } else {
            dropdown.classList.add('active');
            // Menü açıldığında bildirimleri yenile
            list.innerHTML = '';
            loader.style.display = 'block';
            fetchNotifications();
            // Açtıktan sonra okunmamışları API'ye bildir
            markAsRead();
        }
        isDropdownOpen = !isDropdownOpen;
    });

    // Tümünü okundu işaretle butonuna tıklandığında
    markAllReadBtn.addEventListener('click', (e) => {
        e.preventDefault();
        markAsRead(true); // 'true' parametresi, listeyi anında güncellemek için
    });

    // Bildirimleri okundu olarak işaretler
    async function markAsRead(forceRefresh = false) {
        // Kırmızı balonu hemen sıfırla (anlık tepki için)
        if (badge.textContent != '0') {
            updateBadge(0);
        }
        
        if (forceRefresh) {
            list.innerHTML = '';
            loader.style.display = 'block';
        }

        try {
            await fetch('api/mark_notifications_read.php', { method: 'POST' });
            if (forceRefresh) {
                fetchNotifications(); // Listeyi yeniden yükle
            }
        } catch (error) {
            console.error('Okundu işaretlenemedi:', error);
        }
    }

    // Dışarıya tıklandığında menüyü kapat
    document.addEventListener('click', (e) => {
        if (isDropdownOpen && !bellBtn.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
            isDropdownOpen = false;
        }
    });

    // Sayfa yüklendiğinde ilk veriyi çek (sadece sayı için)
    fetchNotifications();
    
    // Her 30 saniyede bir yeni bildirim var mı diye kontrol et (sadece sayı için)
    setInterval(async () => {
        if (!isDropdownOpen) { // Menü kapalıyken arka planda kontrol et
            try {
                const response = await fetch('api/get_notifications.php');
                const data = await response.json();
                if (data.success) {
                    updateBadge(data.unread_count || 0);
                }
            } catch (e) {}
        }
    }, 30000); // 30 saniye
});
</script>
<!-- BİLDİRİM SİSTEMİ JAVASCRIPT SONU -->
