<?php
// profile.php - Kullanıcının kendi gönderi ve yorumlarını yönettiği sayfa.
// GÜNCELLEME: Kapak fotoğrafı, modern sekmeler ve bütünleşik karma puanı.
// GÜNCELLEME 2: Karma puanının yanına (Nedir?) linki eklendi.
// GÜNCELLEME 3: Rütbe Sistemi eklendi.
// GÜNCELLEME 4: "Cannot redeclare function" hatasını çözmek için gereksiz 'get_user_rank' fonksiyonu kaldırıldı.
// GÜNCELLEME 5: KARMA EKONOMİSİ (ADIM 6) EKLENDİ (Envanter, Çerçeve, Rozetler)
require_once 'includes/init.php';
require_once 'includes/functions.php';

// Eğer kullanıcı giriş yapmamışsa, bu sayfayı göremez.
if (!$user_is_logged_in) {
    header('Location: login.php');
    exit;
}

// === KARMA EKONOMİSİ (ADIM 6): ENVANTER VERİLERİNİ ÇEKME ===
// $current_user_id değişkeni 'init.php'den geliyor.
$inventory = []; // Tüm envanter (yönetim için)
$active_features = []; // Aktif 'feature' (çerçeve vb.)
$active_badges = []; // Aktif 'badge' (rozetler)

try {
    // Hem 'user_inventory' hem 'shop_items' tablosunu birleştir
    $stmt_inv = $pdo->prepare("
        SELECT
            ui.id AS inventory_id,
            ui.item_id,
            ui.is_active,
            si.name,
            si.type,
            si.icon_svg
        FROM user_inventory ui
        JOIN shop_items si ON ui.item_id = si.id
        WHERE
            ui.user_id = ? AND
            (si.type = 'badge' OR si.type = 'feature')
        ORDER BY
            si.type, si.name
    ");
    $stmt_inv->execute([$current_user_id]);
    $inventory = $stmt_inv->fetchAll(PDO::FETCH_ASSOC);

    // Aktif olanları ayır (gösterim için)
    foreach ($inventory as $item) {
        if ($item['is_active']) {
            if ($item['type'] == 'feature') {
                $active_features[] = $item;
            } elseif ($item['type'] == 'badge') {
                $active_badges[] = $item;
            }
        }
    }

} catch (PDOException $e) {
    error_log("Envanter çekilemedi (Kullanıcı: $current_user_id): " . $e->getMessage());
    // Hata olsa bile sayfa devam etsin
}
// === KARMA EKONOMİSİ (ADIM 6) PHP SONU ===


// Avatar stilleri
$avatarStyles = ['pixel-art', 'adventurer', 'miniavs', 'notionists', 'fun-emoji', 'identicon'];
$style_index_profile = abs(crc32($current_username) % count($avatarStyles));
$avatar_style_profile = $avatarStyles[$style_index_profile];

// === YENİ: Kullanıcı Adına Göre Dinamik Gradient Oluşturma ===
function getProfileGradient($username) {
    $hash = crc32($username);
    $gradients = [
        'from-emerald-400 to-green-600',
        'from-purple-400 to-indigo-600',
        'from-red-400 to-pink-600',
        'from-blue-400 to-sky-600',
        'from-yellow-400 to-amber-600',
        'from-cyan-400 to-teal-600'
    ];
    return $gradients[abs($hash) % count($gradients)];
}
$profile_gradient = getProfileGradient($current_username);

// === HATA DÜZELTMESİ: Gereksiz 'get_user_rank' fonksiyonu buradan kaldırıldı ===
// (Bu fonksiyon zaten 'main_header.php' içinde tanımlı)
// === HATA DÜZELTMESİ SONU ===


include 'templates/header.php';
?>

<!-- KARMA EKONOMİSİ (ADIM 6): GEREKLİ STİLLER EKLENDİ -->
<style>
/* === karma_styles.css İÇERİĞİ BAŞLANGIÇ === */

/* ÖRNEK: ALTIN PROFİL ÇERÇEVESİ
  'shop_items' tablosundaki 'Altın Çerçeve' ürününün ID'si 2 ise,
  PHP kodunuz <div class="profile-pic-wrapper feature-item-2 ..."> ekleyecek.
*/
.profile-pic-wrapper.feature-item-2 {
    padding: 6px; /* Çerçeve kalınlığı */
    background: linear-gradient(135deg, #FFD700, #F0A500, #B8860B, #FFD700);
    border-radius: 50%; /* Dairesel çerçeve */
    box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
    animation: gold-shine 3s infinite linear;
}

/* Çerçeve içindeki resmin tekrar dairesel olmasını sağlar */
/* DİKKAT: Mevcut 'border-4 border-white' stilinizle çakışmaması için 'border' kaldırıldı */
.profile-pic-wrapper.feature-item-2 img {
    border-radius: 50%;
    /* border: 3px solid #1F2937; */ /* Bu satır kaldırıldı */
    display: block;
}

@keyframes gold-shine {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}
/* Arka planın hareket etmesi için gradientin boyutunu büyüt */
.profile-pic-wrapper.feature-item-2 {
    background-size: 200% 200%;
}


/* ÖRNEK: GÜMÜŞ PROFİL ÇERÇEVESİ
  ID'si X olan 'Gümüş Çerçeve' için (Kendi ID'nize göre güncelleyin)
*/
.profile-pic-wrapper.feature-item-X {
    padding: 6px;
    background: linear-gradient(135deg, #C0C0C0, #E8E8E8, #A9A9A9, #C0C0C0);
    border-radius: 50%;
    box-shadow: 0 2px 10px rgba(192, 192, 192, 0.3);
    background-size: 200% 200%;
    animation: gold-shine 4s infinite linear; /* Aynı animasyonu kullanabilir */
}
.profile-pic-wrapper.feature-item-X img {
    border-radius: 50%;
    /* border: 3px solid #1F2937; */ /* Bu satır kaldırıldı */
    display: block;
}

/* ÖRNEK: KURUCU ROZETİ
  'badge-item-4' (ID'si 4 olan rozet için)
*/
.badge-item-4 {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem; /* 8px */
    background-color: #4A5568; /* Koyu tema: bg-gray-600 */
    color: white;
    padding: 0.25rem 0.75rem; /* 4px 12px */
    border-radius: 9999px; /* full rounded */
    font-size: 0.875rem; /* 14px */
    font-weight: 600;
    border: 1px solid #718096; /* Koyu tema: border-gray-400 */
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.badge-item-4 .badge-icon {
    font-size: 1.25rem; /* 20px */
}
/* Koyu tema uyumluluğu (Eğer sitenizde dark mode varsa) */
.dark .badge-item-4 {
    background-color: #374151; /* dark:bg-gray-700 */
    border-color: #4B5563; /* dark:border-gray-600 */
}

/* === karma_styles.css İÇERİĞİ SONU === */


/* === profile_update_snippets.md İÇERİĞİ BAŞLANGIÇ === */
/* Envanter Yönetim Alanı */
.inventory-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 1rem;
}
.inventory-item {
    background-color: #ffffff; /* dark:bg-gray-700 */
    border: 1px solid #E5E7EB; /* dark:border-gray-600 */
    border-radius: 0.5rem;
    padding: 1rem;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.inventory-item .item-icon {
    font-size: 3rem;
    line-height: 1;
    margin-bottom: 0.75rem;
    color: #1F2937; /* dark:text-white */
}
.inventory-item .item-name {
    font-weight: 600;
    font-size: 1rem;
    margin-bottom: 1rem;
    color: #1F2937; /* dark:text-white */
}
.toggle-item-btn {
    width: 100%;
    padding: 0.5rem;
    border: none;
    border-radius: 0.375rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}
.toggle-item-btn[data-active='0'] {
    background-color: #2563EB; /* blue-600 */
    color: white;
}
.toggle-item-btn[data-active='0']:hover {
    background-color: #1D4ED8; /* blue-700 */
}
.toggle-item-btn[data-active='1'] {
    background-color: #D1D5DB; /* gray-300 */
    color: #1F2937; /* dark:text-gray-800 */
}
.toggle-item-btn[data-active='1']:hover {
    background-color: #9CA3AF; /* gray-400 */
}
.toggle-item-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Rozet Gösterim Alanı */
.badges-container {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    /* justify-content: center; // İsimle hizalı olması için sola dayalı daha iyi */
    margin-top: 0.75rem; /* 12px */
}
/* === profile_update_snippets.md İÇERİĞİ SONU === */
</style>
<!-- KARMA EKONOMİSİ STİLLERİ SONU -->


<div id="mainContent" data-page="profile">
    <?php
    include 'templates/main_header.php';

    // === YENİ: Rütbeyi Hesapla ===
    // $user_stats değişkeni 'main_header.php' içinde tanımlandığı için,
    // bu kodu main_header.php'den SONRA çağırıyoruz.
    // 'get_user_rank' fonksiyonu 'main_header.php'den geliyor.
    $current_rank = get_user_rank($user_stats['karma'] ?? 0);
    // === YENİ KOD SONU ===
    ?>

    <main class="bg-slate-100 py-4 sm:py-8">
        <div class="container mx-auto px-4 lg:px-6">
            <div class="max-w-4xl mx-auto">

                <!--
                ============================================================
                YENİ: PROFİL KAPAK FOTOĞRAFI VE BAŞLIĞI
                ============================================================
                -->
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-6">
                    <!-- Kapak Fotoğrafı (Dinamik Gradient) -->
                    <div class="h-32 sm:h-48 bg-gradient-to-r <?php echo $profile_gradient; ?> relative p-4 sm:p-8 flex items-end">

                        <!-- Avatar ve İsim -->
                        <div class="flex items-end space-x-4">

                            <!-- KARMA EKONOMİSİ (ADIM 6): AVATAR ÇERÇEVE SARMALAYICI EKLENDİ -->
                            <?php
                            // Aktif 'feature' (çerçeve) var mı diye kontrol et
                            $frame_class = '';
                            foreach ($active_features as $feature) {
                                // CSS'teki sınıfla eşleşmesi için: 'feature-item-2' vb.
                                $frame_class .= ' feature-item-' . htmlspecialchars($feature['item_id']);
                            }

                            // Mevcut pozisyonlandırma ve boyut sınıfları <img>'den buraya taşındı
                            ?>
                            <div class="profile-pic-wrapper <?php echo $frame_class; ?> w-20 h-20 sm:w-28 sm:h-28 rounded-full flex-shrink-0 relative -mb-10 sm:-mb-14">
                                <!--
                                 Orijinal <img> etiketinden 'w-20', 'h-20', 'sm:w-28', 'sm:h-28',
                                 'relative', '-mb-10', 'sm:-mb-14', 'flex-shrink-0' sınıfları
                                 yukarıdaki <div>'e taşındı. 'w-full' ve 'h-full' eklendi.
                                -->
                                <img src="https://api.dicebear.com/8.x/<?php echo $avatar_style_profile; ?>/svg?seed=<?php echo urlencode($current_username); ?>"
                                     alt="avatar"
                                     class="w-full h-full rounded-full bg-emerald-100
                                            border-4 border-white shadow-md">
                            </div>
                            <!-- KARMA EKONOMİSİ (ADIM 6) AVATAR SONU -->

                            <!-- İsim ve Karma Puanı -->
                            <div class="pb-10 sm:pb-14">

                                <!-- YENİ: İsim ve Rütbe Etiketi -->
                                <div class="flex flex-col sm:flex-row sm:items-end sm:space-x-3">
                                    <h1 class="text-xl sm:text-3xl font-bold text-white shadow-sm">
                                        <?php echo htmlspecialchars($current_username); ?>
                                    </h1>

                                    <!-- YENİ: Rütbe Etiketi (İkonlu) -->
                                    <span class="text-xs font-bold px-2.5 py-1 rounded-md <?php echo $current_rank['color']; ?> uppercase tracking-wider shadow-sm flex items-center space-x-1.5" style="align-self: flex-start; margin-top: 4px; sm:margin-top: 0;">
                                        <?php echo $current_rank['icon']; // İkonu buraya yazdır ?>
                                        <span><?php echo htmlspecialchars($current_rank['name']); ?></span>
                                    </span>
                                    <!-- YENİ KOD SONU -->
                                </div>

                                <!-- Bütünleşik Karma Puanı (mt-1 -> mt-2) -->
                                <div class="flex items-center space-x-1 mt-2">
                                    <svg class="w-5 h-5 text-yellow-300" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.08 3.32a1 1 0 00.95.69h3.498c.969 0 1.371 1.24.588 1.81l-2.83 2.05a1 1 0 00-.364 1.118l1.08 3.32c.3.922-.755 1.688-1.54 1.118l-2.83-2.05a1 1 0 00-1.175 0l-2.83 2.05c-.784.57-1.838-.196-1.54-1.118l1.08-3.32a1 1 0 00-.364-1.118L2.29 8.75c-.783-.57-.38-1.81.588-1.81h3.498a1 1 0 00.95-.69l1.08-3.32z"></path></svg>
                                    <span class="text-lg font-bold text-white">
                                        <?php echo htmlspecialchars($user_stats['karma'] ?? 0); ?>
                                    </span>
                                    <span class="text-sm font-medium text-slate-100 opacity-90">Karma</span>

                                    <a href="rehber.php#karma" title="Karma Puanı Nedir?"
                                       class="text-xs font-medium text-slate-200 opacity-70 hover:opacity-100 hover:underline ml-1.5 px-1">
                                        (Nedir?)
                                    </a>
                                </div>

                                <!-- KARMA EKONOMİSİ (ADIM 6): AKTİF ROZETLERİ GÖSTERME -->
                                <?php if (!empty($active_badges)): ?>
                                <div class="badges-container">
                                    <?php foreach ($active_badges as $badge): ?>
                                        <!-- Rozet ID'sine göre özel stil uygula (karma_styles.css'den) -->
                                        <div class="badge-item-<?php echo htmlspecialchars($badge['item_id']); ?>"
                                             title="<?php echo htmlspecialchars($badge['name']); ?>">
                                            <span class="badge-icon">
                                                <?php echo $badge['icon_svg']; // SVG/Emoji ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                <!-- KARMA EKONOMİSİ (ADIM 6) ROZET SONU -->
                            </div>
                        </div>
                    </div>

                    <!-- Modern Sekme Tasarımı -->
                    <div class="px-4 sm:px-8 pt-12 sm:pt-16 pb-4">
                        <nav class="flex space-x-2" aria-label="Tabs">
                            <button id="tab-confessions"
                                    class="tab-btn whitespace-nowrap py-2 px-5 rounded-full font-bold text-sm
                                           transition-all duration-300
                                           bg-emerald-600 text-white shadow-md">
                                İtiraflarım
                            </button>
                            <button id="tab-comments"
                                    class="tab-btn whitespace-nowrap py-2 px-5 rounded-full font-bold text-sm
                                           transition-all duration-300
                                           bg-white text-slate-600 hover:bg-slate-100 border border-slate-200">
                                Yorumlarım
                            </button>
                        </nav>
                    </div>
                </div>
                <!-- === YENİ BAŞLIK ALANI SONU === -->

                <!-- Sekme İçerikleri -->
                <div>
                    <!-- İtiraflarım Sekmesi -->
                    <div id="content-confessions">
                        <div id="my-confessions-list" class="space-y-4">
                            <p class="text-center text-slate-500 py-8">Yükleniyor...</p>
                        </div>
                    </div>

                    <!-- Yorumlarım Sekmesi (Başlangıçta gizli) -->
                    <div id="content-comments" class="hidden">
                         <div id="my-comments-list" class="space-y-4">
                            <p class="text-center text-slate-500 py-8">Yükleniyor...</p>
                        </div>
                    </div>
                </div>


                <!-- KARMA EKONOMİSİ (ADIM 6): ENVANTER YÖNETİM ALANI EKLENDİ -->
                <!-- Bu sayfa sadece giriş yapmış kullanıcıya ait olduğu için $is_own_profile kontrolüne gerek yok -->
                <div class="mt-12 pt-8 border-t border-slate-300">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-800">Envanterim</h2>
                            <p class="text-sm text-slate-600">
                                Satın aldığın çerçeveleri ve rozetleri buradan yönet.
                            </p>
                        </div>
                        <a href="magaza.php" class="inline-flex items-center space-x-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-lg hover:shadow-xl hover:scale-105 transition-all duration-200">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H4.72l-.38-1.522A1 1 0 003 1zM5 12a2 2 0 100 4 2 2 0 000-4zm10 0a2 2 0 100 4 2 2 0 000-4z"></path></svg>
                            <span>Mağaza</span>
                        </a>
                    </div>

                    <!-- Hata/Başarı Mesajı Alanı -->
                    <div id="inventory-message" class="mb-4 hidden p-3 rounded-lg text-white"></div>

                    <?php if (empty($inventory)): ?>
                        <div class="text-center bg-white p-8 rounded-lg shadow-sm border border-slate-200">
                            <p class="text-gray-500 italic">Envanterinde hiç rozet veya özellik bulunmuyor.</p>
                        </div>
                    <?php else: ?>
                        <div id="inventory-list" class="inventory-list">

                            <?php foreach ($inventory as $item): ?>
                            <div class="inventory-item">
                                <div>
                                    <div class="item-icon"><?php echo $item['icon_svg']; ?></div>
                                    <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                </div>

                                <button class="toggle-item-btn"
                                        data-inventory-id="<?php echo $item['inventory_id']; ?>"
                                        data-active="<?php echo $item['is_active']; ?>">
                                    <?php echo $item['is_active'] ? 'Devre Dışı Bırak' : 'Aktif Et'; ?>
                                </button>
                            </div>
                            <?php endforeach; ?>

                        </div>
                    <?php endif; ?>
                </div>
                <!-- KARMA EKONOMİSİ (ADIM 6) ENVANTER SONU -->


            </div>
        </div>
    </main>
    <footer class="bg-white mt-12 py-6 border-t border-slate-200">
        <div class="container mx-auto text-center text-slate-500">
            &copy; 2025 aynenn.com - Tüm Hakları Saklıdır.
        </div>
    </footer>
</div>

<!-- Onay Modalı -->
<div id="confirmation-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-sm p-6 text-center">
        <h3 class="text-lg font-medium leading-6 text-gray-900 mb-2">Emin misin?</h3>
        <p class="text-sm text-gray-500 mb-4">Bu içeriği kalıcı olarak silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.</p>
        <div class="flex justify-center space-x-4">
            <button id="confirm-delete-btn" class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">Evet, Sil</button>
            <button id="cancel-delete-btn" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-300">İptal</button>
        </div>
    </div>
</div>

<!-- KARMA EKONOMİSİ (ADIM 6): JAVASCRIPT EKLENDİ -->
<script>
document.addEventListener('DOMContentLoaded', () => {

    const inventoryList = document.getElementById('inventory-list');
    const messageEl = document.getElementById('inventory-message');

    // Envanter listesi varsa (yani boş değilse) dinleyiciyi ekle
    if (inventoryList) {
        inventoryList.addEventListener('click', async (e) => {
            // Sadece .toggle-item-btn sınıfına sahip butonlara tıklandığında çalış
            if (e.target.classList.contains('toggle-item-btn')) {

                const button = e.target;
                const inventoryId = button.dataset.inventoryId;

                // Çift tıklamayı önle
                button.disabled = true;
                button.textContent = 'İşleniyor...';

                try {
                    const response = await fetch('api/toggle_item.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ inventory_id: inventoryId })
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Başarılı
                        showMessage(result.message, true);

                        // Sayfayı yeniden yüklemek en kolayı,
                        // çünkü aktif çerçeve/rozetler değişmiş olabilir.

                        // Basit Yöntem: Sayfayı yenile
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000); // 1 saniye sonra yenile

                    } else {
                        // Başarısız
                        showMessage(result.message, false);
                        button.disabled = false;
                        // Butonun metnini eski haline getir
                        const currentStatus = button.dataset.active;
                        button.textContent = (currentStatus === '1') ? 'Devre Dışı Bırak' : 'Aktif Et';
                    }

                } catch (error) {
                    showMessage('Bir ağ hatası oluştu.', false);
                    button.disabled = false;
                    console.error('Toggle hatası:', error);
                    // Butonun metnini eski haline getir (hata durumunda)
                    const currentStatus = button.dataset.active;
                    button.textContent = (currentStatus === '1') ? 'Devre Dışı Bırak' : 'Aktif Et';
                }
            }
        });
    }

    // Mesaj gösterme fonksiyonu
    function showMessage(message, isSuccess) {
        if (!messageEl) return;

        messageEl.textContent = message;
        messageEl.classList.remove('hidden');
        if (isSuccess) {
            messageEl.classList.add('bg-green-600');
            messageEl.classList.remove('bg-red-600');
        } else {
            messageEl.classList.add('bg-red-600');
            messageEl.classList.remove('bg-green-600');
        }
    }
});
</script>
<!-- KARMA EKONOMİSİ (ADIM 6) JAVASCRIPT SONU -->


<?php
// Not: Bu sayfanın sekmeleri (tab-confessions, tab-comments)
// 'footer.php' dosyanızdaki JavaScript tarafından yönetilmektedir.
include 'templates/footer.php';
?>
