<?php
// reports.php - Yöneticinin onay bekleyen ve bildirilmiş içerikleri yönettiği sayfa.
// GÜNCELLENDİ: Moderasyon paneli yapısı eklendi.
require_once 'includes/init.php';
require_once 'includes/functions.php';

// Eğer kullanıcı giriş yapmamışsa veya admin değilse, bu sayfayı göremez.
if (!$user_is_logged_in || !$is_admin) {
    header('Location: index.php');
    exit;
}

include 'templates/header.php';
?>

<div id="mainContent" data-page="reports">
    <?php include 'templates/main_header.php'; ?>
    <main class="container mx-auto px-4 lg:px-6 py-8">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-bold text-slate-800 mb-6">Yönetim Paneli</h1>

            <!-- Sekmeler -->
            <div class="border-b border-gray-200 mb-6">
                <nav class="-mb-px flex space-x-4 sm:space-x-8" aria-label="Tabs">
                    <button id="tab-pending" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-[#34D399] border-[#34D399]">
                        Onay Bekleyenler (<span id="pending-count">0</span>)
                    </button>
                    <button id="tab-reported" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300 border-transparent">
                        Bildirilenler (<span id="reported-count">0</span>)
                    </button>
                </nav>
            </div>

            <!-- Moderasyon Listesi -->
            <div id="moderation-list" class="space-y-4">
                <!-- İçerik buraya JavaScript ile yüklenecek -->
                <p class="text-center text-slate-500 py-8">İçerikler yükleniyor...</p>
            </div>

             <!-- Boş Durum Mesajları (Başlangıçta gizli) -->
            <div id="empty-pending" class="text-center py-12 hidden">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">Temiz!</h3>
                <p class="mt-1 text-sm text-gray-500">Onay bekleyen yeni içerik bulunmuyor.</p>
            </div>
             <div id="empty-reported" class="text-center py-12 hidden">
                 <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                 <h3 class="mt-2 text-sm font-medium text-gray-900">Temiz!</h3>
                 <p class="mt-1 text-sm text-gray-500">İncelenecek yeni bildirim bulunmuyor.</p>
            </div>

        </div>
    </main>
    <footer class="bg-white mt-12 py-6 border-t border-slate-200">
        <div class="container mx-auto text-center text-slate-500">
            &copy; 2025 aynenn.com - Tüm Hakları Saklıdır.
        </div>
    </footer>
</div>

<?php include 'templates/footer.php'; ?>
