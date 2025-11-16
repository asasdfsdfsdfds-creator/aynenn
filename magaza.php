<?php
// magaza.php - Karma Puanı Mağazası
require_once 'includes/init.php'; // $pdo, $user_is_logged_in, $current_user_id vb. burada tanımlanır

// --- 1. GEREKLİ VERİLERİ ÇEK ---

$user_karma = 0;
$items = [];
$db_error = null; // Hata mesajı için değişken

if ($user_is_logged_in) {
    try {
        // A. Kullanıcının mevcut Karma Puanını çek
        $stmt_karma = $pdo->prepare("SELECT karma FROM users WHERE id = ?");
        $stmt_karma->execute([$current_user_id]);
        $user_karma = (int) $stmt_karma->fetchColumn();
        
    } catch (PDOException $e) {
        error_log("Kullanıcı karması çekilemedi (magaza.php): " . $e->getMessage());
        $db_error = "Kullanıcı verileri yüklenirken bir hata oluştu.";
        // Sayfanın çökmesini engelle (die() kaldırıldı)
    }
}

// B. Mağaza Ürünlerini Çek
// (Giriş yapmamış kullanıcılar da mağazayı görebilir)
try {
    // 'badge' veya 'feature' tipi ürünleri, SADECE kullanıcıda zaten yoksa listele
    // 'gift' tipi ürünler her zaman listelenir (birden fazla alınabilir)
    
    $sql_items = "
        SELECT id, name, description, price, type, icon_svg
        FROM shop_items s
        WHERE 
            s.type = 'gift' 
            OR 
            (
                s.type IN ('badge', 'feature') AND 
                NOT EXISTS (
                    SELECT 1 
                    FROM user_inventory ui 
                    WHERE ui.item_id = s.id AND ui.user_id = ?
                )
            )
        ORDER BY 
            s.type, s.price ASC
    ";
    
    // SQL sorgusu, kullanıcının giriş yapıp yapmamasına göre değişir
    if ($user_is_logged_in) {
        $stmt_items = $pdo->prepare($sql_items);
        $stmt_items->execute([$current_user_id]);
    } else {
        // Giriş yapmamış kullanıcı için 'user_inventory' kontrolünü atla
        $sql_items_guest = "
            SELECT id, name, description, price, type, icon_svg
            FROM shop_items
            ORDER BY type, price ASC
        ";
        $stmt_items = $pdo->prepare($sql_items_guest);
        $stmt_items->execute();
    }
    
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Mağaza ürünleri çekilemedi (magaza.php): " . $e->getMessage());
    $db_error = "Mağaza yüklenirken bir veritabanı hatası oluştu. Lütfen daha sonra tekrar deneyin.";
    $items = []; // Hata durumunda boş dizi (die() kaldırıldı)
}


$page_title = "Karma Mağazası";
require_once 'templates/header.php';
require_once 'templates/main_header.php';
?>

<!-- Mağaza Stilleri -->
<style>
    .shop-item {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background-color: #ffffff;
        border-radius: 0.75rem; /* 12px */
        border: 1px solid #E5E7EB; /* gray-200 */
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        transition: all 0.2s ease-in-out;
    }
    .shop-item:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.07), 0 4px 6px -2px rgba(0, 0, 0, 0.04);
    }
    .dark .shop-item {
        background-color: #1F2937; /* gray-800 */
        border-color: #374151; /* gray-700 */
    }
    .item-icon {
        font-size: 4rem; /* 64px */
        line-height: 1;
        text-align: center;
        margin-bottom: 1rem;
    }
    .item-price {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.375rem; /* 6px */
        font-size: 1.25rem; /* 20px */
        font-weight: 700;
        color: #10B981; /* emerald-500 */
    }
    .item-price-icon {
        width: 1.25rem; /* 20px */
        height: 1.25rem; /* 20px */
        color: #F59E0B; /* amber-500 */
    }
    .buy-btn {
        width: 100%;
        padding: 0.75rem;
        font-size: 1rem; /* 16px */
        font-weight: 600;
        border: none;
        border-radius: 0.5rem; /* 8px */
        cursor: pointer;
        transition: all 0.2s ease;
        background-color: #10B981; /* emerald-500 */
        color: white;
    }
    .buy-btn:hover:not(:disabled) {
        background-color: #059669; /* emerald-600 */
    }
    .buy-btn:disabled {
        background-color: #9CA3AF; /* gray-400 */
        cursor: not-allowed;
    }
    /* Satın alma mesajı için */
    #shop-message {
        display: none;
        padding: 0.75rem 1rem;
        margin-bottom: 1.5rem;
        border-radius: 0.5rem;
        font-weight: 500;
        text-align: center;
    }
    #shop-message.success {
        display: block;
        background-color: #D1FAE5; /* green-100 */
        color: #065F46; /* green-800 */
    }
    #shop-message.error {
        display: block;
        background-color: #FEE2E2; /* red-100 */
        color: #991B1B; /* red-800 */
    }
</style>

<main class="bg-slate-100 dark:bg-gray-900 py-8 md:py-12">
    <div class="container mx-auto max-w-6xl px-4">
        
        <!-- Sayfa Başlığı ve Bakiye -->
        <div class="mb-8 p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Karma Mağazası</h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1">Karma puanlarını harcayarak profilini özelleştir veya hediyeler gönder.</p>
            </div>
            <?php if ($user_is_logged_in): ?>
                <div class="flex-shrink-0 text-center sm:text-right">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Mevcut Bakiyen</div>
                    <div class="flex items-center justify-center sm:justify-end gap-2 text-3xl font-bold text-emerald-500">
                        <svg class="w-6 h-6 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.08 3.32a1 1 0 00.95.69h3.498c.969 0 1.371 1.24.588 1.81l-2.83 2.05a1 1 0 00-.364 1.118l1.08 3.32c.3.922-.755 1.688-1.54 1.118l-2.83-2.05a1 1 0 00-1.175 0l-2.83 2.05c-.784.57-1.838-.196-1.54-1.118l1.08-3.32a1 1 0 00-.364-1.118L2.29 8.75c-.783-.57-.38-1.81.588-1.81h3.498a1 1 0 00.95-.69l1.08-3.32z"></path></svg>
                        <span id="user-karma-balance"><?php echo htmlspecialchars($user_karma); ?></span>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                    Alışveriş için Giriş Yap
                </a>
            <?php endif; ?>
        </div>

        <!-- Mesaj Alanı -->
        <div id="shop-message"></div>
        
        <!-- 500 Hata Kontrolü -->
        <?php if ($db_error): ?>
            <div class="text-center p-8 bg-white dark:bg-gray-800 rounded-lg shadow-md border border-red-200 dark:border-red-700">
                <h3 class="text-xl font-bold text-red-600 dark:text-red-400">Hata!</h3>
                <p class="text-gray-600 dark:text-gray-300 mt-2"><?php echo htmlspecialchars($db_error); ?></p>
            </div>
        <?php elseif (empty($items)): ?>
            <!-- Ürün Yok Mesajı -->
            <div class="text-center p-8 bg-white dark:bg-gray-800 rounded-lg shadow-md">
                <h3 class="text-xl font-bold text-gray-800 dark:text-white">Mağaza Henüz Boş</h3>
                <p class="text-gray-500 dark:text-gray-400 mt-2">Satın alınabilecek hiç ürün bulunmuyor veya tüm özellikleri zaten satın almışsın!</p>
            </div>
        <?php else: ?>
            <!-- Ürün Listesi -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                
                <?php foreach ($items as $item): ?>
                <div class="shop-item dark:bg-gray-800">
                    <!-- Üst Kısım (İkon, İsim, Açıklama) -->
                    <div class="p-6 flex-grow">
                        <div class="item-icon" aria-hidden="true"><?php echo $item['icon_svg']; ?></div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white text-center mb-2">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </h3>
                        <p class="text-gray-500 dark:text-gray-400 text-sm text-center">
                            <?php echo htmlspecialchars($item['description']); ?>
                        </p>
                    </div>
                    
                    <!-- Alt Kısım (Fiyat ve Buton) -->
                    <div class="p-6 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                        <div class="item-price mb-4">
                            <svg class="item-price-icon" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.08 3.32a1 1 0 00.95.69h3.498c.969 0 1.371 1.24.588 1.81l-2.83 2.05a1 1 0 00-.364 1.118l1.08 3.32c.3.922-.755 1.688-1.54 1.118l-2.83-2.05a1 1 0 00-1.175 0l-2.83 2.05c-.784.57-1.838-.196-1.54-1.118l1.08-3.32a1 1 0 00-.364-1.118L2.29 8.75c-.783-.57-.38-1.81.588-1.81h3.498a1 1 0 00.95-.69l1.08-3.32z"></path></svg>
                            <span><?php echo htmlspecialchars($item['price']); ?></span>
                        </div>
                        
                        <?php
                        $can_buy = ($user_is_logged_in && $user_karma >= $item['price']);
                        ?>
                        <button class="buy-btn" 
                                data-item-id="<?php echo $item['id']; ?>"
                                data-item-price="<?php echo $item['price']; ?>"
                                <?php if (!$user_is_logged_in) echo 'disabled'; ?>
                                <?php if ($user_is_logged_in && !$can_buy) echo 'disabled'; ?>>
                            <?php 
                            if (!$user_is_logged_in) {
                                echo 'Giriş Yapmalısın';
                            } elseif (!$can_buy) {
                                echo 'Yetersiz Karma';
                            } else {
                                echo 'Satın Al';
                            }
                            ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>

    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    
    const shopMessageEl = document.getElementById('shop-message');
    const userKarmaBalanceEl = document.getElementById('user-karma-balance');
    let currentUserKarma = <?php echo (int) $user_karma; ?>;
    let isRequestPending = false; // Çift tıklamayı engelle

    // Tüm "Satın Al" butonlarına tıklama dinleyicisi ekle
    document.querySelectorAll('.buy-btn').forEach(button => {
        button.addEventListener('click', async () => {
            
            if (isRequestPending) return; // Zaten bir istek bekliyorsa çık
            
            const itemId = button.dataset.itemId;
            const itemPrice = parseInt(button.dataset.itemPrice, 10);
            
            // Son bir JS kontrolü
            if (currentUserKarma < itemPrice) {
                showMessage('Yeterli Karma puanın yok!', false);
                button.disabled = true;
                return;
            }

            isRequestPending = true;
            button.disabled = true;
            button.textContent = 'İşleniyor...';

            try {
                const response = await fetch('api/buy_item.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ item_id: itemId })
                });

                const result = await response.json();

                if (result.success) {
                    showMessage(result.message, true);
                    
                    // Yeni bakiyeyi güncelle
                    currentUserKarma = result.new_karma;
                    userKarmaBalanceEl.textContent = currentUserKarma;
                    
                    // Satın alınan öğeyi sayfadan kaldır
                    button.closest('.shop-item').style.display = 'none';

                } else {
                    showMessage(result.message, false);
                    button.disabled = false; // Başarısız olursa butonu tekrar aktif et
                    button.textContent = 'Satın Al';
                }

            } catch (error) {
                console.error('Satın alma hatası:', error);
                showMessage('Bir ağ hatası oluştu. Lütfen tekrar deneyin.', false);
                button.disabled = false;
                button.textContent = 'Satın Al';
            }
            
            isRequestPending = false; // İsteği serbest bırak
        });
    });

    // Mesaj gösterme fonksiyonu
    function showMessage(message, isSuccess) {
        shopMessageEl.textContent = message;
        shopMessageEl.className = isSuccess ? 'success' : 'error';
        
        // 5 saniye sonra mesajı gizle
        setTimeout(() => {
            shopMessageEl.style.display = 'none';
        }, 5000);
    }
});
</script>

<?php require_once 'templates/footer.php'; ?>