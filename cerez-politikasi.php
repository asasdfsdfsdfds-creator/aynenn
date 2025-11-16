<?php
require_once __DIR__ . '/includes/init.php';
$SITE_NAME     = 'aynenn.com';
$PLATFORM_NAME = 'Aynenn';
$COMPANY_NAME  = getenv('COMPANY_NAME') ?: 'Aynenn (Platform)';
$DATA_CONTACT  = getenv('DATA_CONTACT_EMAIL') ?: 'kvkk@aynenn.com';
$LEGAL_CONTACT = getenv('LEGAL_CONTACT_EMAIL') ?: 'legal@aynenn.com';
$ADDRESS       = getenv('COMPANY_ADDRESS') ?: 'Türkiye';
include __DIR__ . '/templates/header.php';
?>
<main class="container mx-auto px-4 py-6 prose max-w-none"><div class="bg-slate-50 py-8"><div class="max-w-5xl mx-auto px-4"><div class="bg-white rounded-2xl shadow p-6 md:p-8">
<div class="flex items-center justify-between py-4">
  <a href="/index.php" class="font-semibold text-slate-800 hover:text-slate-900">Aynenn</a>
  <a href="/index.php" class="text-sm text-slate-600 hover:text-slate-800 underline">Akışa dön</a>
</div>
<h1 class="text-2xl font-semibold text-slate-900 mb-4">Çerez (Cookie) Politikası</h1>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">1. Çerez Nedir?</h2>
<p class="text-slate-700">Tarayıcına kaydedilen küçük metin dosyalarıdır. Oturumun korunması, tercihler ve performans ölçümü için kullanılır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">2. Kullandığımız Kategoriler</h2>
<ul class="list-disc pl-5 text-slate-700">
  <li>Zorunlu: oturum, güvenlik, yük dengeleme</li>
  <li>İşlevsel: dil/tema tercihleri</li>
  <li>Performans/Analitik: sayfa görüntüleme, hata ölçümü (anonim/toplu)</li>
  <li>Reklam/Hedefleme: kullanmıyoruz</li>
</ul>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">3. Hukuki Dayanak</h2>
<p class="text-slate-700">Zorunlu çerezler meşru menfaat; diğer kategoriler için açık rıza aranır.</p>
<h2 class="text-xl font-semibold text-slate-900 mt-6 mb-2">4. Yönetim</h2>
<p class="text-slate-700">Tarayıcından çerezleri silebilir/engelleyebilirsin; zorunlu çerezlerin kapatılması hizmeti etkileyebilir.</p>
</div></div></div></main>
<?php include __DIR__ . '/templates/footer.php'; ?>
