<?php
// blog_post.php - Tek bir AI Röportajını gösterir
require_once 'includes/init.php';
require_once 'includes/functions.php';

$post_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$post = null;

if ($post_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Hata
    }
}

// --- Sayfa Yüklemesi ---
if ($post) {
    $page_title = htmlspecialchars($post['title']) . " - Aynenn.com Blog";
    // Meta açıklamasını içeriğin başından al
    $meta_description = htmlspecialchars(mb_substr(strip_tags($post['content_html']), 0, 155)) . "...";
    $canonical_url = ($base_url ?? '') . '/blog_post.php?id=' . $post_id;
} else {
    http_response_code(404);
    $page_title = "Yazı Bulunamadı - Aynenn.com Blog";
    $meta_description = "Aradığınız blog yazısı bulunamadı veya kaldırılmış olabilir.";
    $meta_robots = "noindex";
}

include 'templates/header.php';
include 'templates/main_header.php';
?>

<!-- === ANA İÇERİK BAŞLANGICI === -->
<main class="container mx-auto px-4 py-8 max-w-4xl">
    
    <div class="bg-white rounded-lg shadow-xl border border-slate-200 p-6 sm:p-10">

        <?php if ($post): ?>
            <!-- 
            Tailwind 'prose' sınıfı, Gemini'den gelen
            <h3> ve <p> etiketlerini otomatik olarak çok şık bir blog formatına sokar.
            (Başlığı biz <h1> olarak basıyoruz)
            -->
            <h1 class="text-3xl md:text-4xl font-bold text-slate-800 mb-4"><?php echo htmlspecialchars($post['title']); ?></h1>
            <p class="text-sm text-slate-400 mb-6 border-b border-slate-200 pb-4">
                Yayınlanma Tarihi: <?php echo date('d F Y', strtotime($post['created_at'])); ?>
            </p>
            
            <article class="prose prose-lg max-w-none prose-emerald">
                <?php echo $post['content_html']; // Gemini'den gelen HTML içeriği buraya basılır ?>
            </article>
            
            <hr classs="my-8">
            
            <a href="blog.php" class="inline-block mt-8 text-emerald-600 hover:text-emerald-800 font-medium hover:underline">
                &larr; Tüm Röportajlara Geri Dön
            </a>

        <?php else: ?>
            <h1 class="text-3xl font-bold text-slate-800 mb-4">Yazı Bulunamadı</h1>
            <p class="text-lg text-slate-600 mb-8">Aradığınız röportaj bulunamadı veya kaldırılmış olabilir.</p>
            <a href="blog.php" class="inline-block mt-8 text-emerald-600 hover:text-emerald-800 font-medium hover:underline">
                &larr; Tüm Röportajlara Geri Dön
            </a>
        <?php endif; ?>

    </div>
</main>
<!-- === ANA İÇERİK BİTİŞİ === -->

<?php 
include 'templates/footer.php'; // Sitenin footer'ı
?>