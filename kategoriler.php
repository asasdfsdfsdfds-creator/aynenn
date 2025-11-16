<?php
// kategoriler.php - Sitedeki tüm AI kategorilerini listeleyen ana sayfa.

require_once 'includes/init.php';
require_once 'includes/functions.php';

// --- Veritabanından Tüm Kategorileri Çek ---
try {
    // sidebar.php'deki sorgunun aynısı, ancak LIMIT olmadan
    $categoryStmt = $pdo->query("
        SELECT DISTINCT ai_category, COUNT(id) as count 
        FROM confessions 
        WHERE status = 'approved' AND ai_category IS NOT NULL AND ai_category != '' 
        GROUP BY ai_category 
        ORDER BY count DESC
    ");
    $ai_categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ai_categories = []; // Hata olursa boş dizi
}
// -----------------------------------------

// --- Sayfa Yüklemesi ---
$page_title = "Kategoriler - Aynenn.com";
$meta_description = "Aynenn.com'daki tüm itiraf kategorilerini keşfedin. Aşk, Pişmanlık, Aile, İş Hayatı ve daha fazlası... Konulara göre itirafları okuyun.";
$canonical_url = ($base_url ?? '') . '/kategoriler.php';

include 'templates/header.php';
include 'templates/main_header.php';

// Kategori ikon fonksiyonu (kategori.php'den kopyalandı)
function getKategoriIcon($kategori) {
    switch (strtolower($kategori)) {
        case 'aşk':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 010 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>';
        case 'aile':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>';
        case 'iş hayatı':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>';
        case 'pişmanlık':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0019 16V8a1 1 0 00-1.6-.8l-5.334 4zM4.066 11.2a1 1 0 000 1.6l5.334 4A1 1 0 0011 16V8a1 1 0 00-1.6-.8l-5.334 4z"></path></svg>';
        case 'okul':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>';
        case 'komik':
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
        default:
            return '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"></path></svg>';
    }
}
?>

<!-- === ANA İÇERİK BAŞLANGICI === -->
<main class="container mx-auto px-4 py-8 max-w-5xl">

    <!-- Sayfa Başlığı -->
    <div class="mb-8 p-6 sm:p-8 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-2xl shadow-xl">
        <h1 class="text-3xl sm:text-4xl font-bold">
            Tüm Kategoriler
        </h1>
        <p class="text-lg text-purple-100 mt-2">Merak ettiğin konuyu seç, o konudaki itirafları keşfet.</p>
    </div>
    
    <!-- Kategori Listesi -->
    <div class_ ="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
        
        <?php if (empty($ai_categories)): ?>
            <p class="text-slate-500 col-span-full text-center">Henüz AI tarafından kategorize edilmiş bir itiraf bulunamadı.</p>
        <?php else: ?>
            <?php foreach ($ai_categories as $category): ?>
                <?php $kategori_adi = htmlspecialchars($category['ai_category']); ?>
                <a href="kategori.php?ad=<?php echo urlencode($kategori_adi); ?>" 
                   class="block bg-white p-5 rounded-xl border border-slate-200 shadow-sm
                          hover:shadow-lg hover:border-purple-300
                          transition-all duration-300 transform hover:-translate-y-1">
                    
                    <div class="flex items-center space-x-3">
                        <span class="p-2 bg-purple-100 text-purple-600 rounded-full">
                            <?php echo getKategoriIcon($kategori_adi); ?>
                        </span>
                        <h2 class="text-xl font-bold text-slate-800">
                            <?php echo $kategori_adi; ?>
                        </h2>
                    </div>
                    <p class="text-sm text-slate-500 mt-3">
                        Bu kategoride <strong class="text-purple-700"><?php echo $category['count']; ?></strong> itiraf bulundu.
                    </p>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
        
    </div>
</main>
<!-- === ANA İÇERİK BİTİŞİ === -->

<?php 
include 'templates/footer.php'; // Sitenin footer'ı
?>